<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\SmsSetting;
use App\Models\User;
use App\Support\SmsClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class SmsSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.ssr.enabled' => false]);
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->role(UserRole::Admin)->create());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function details(array $overrides = []): array
    {
        return [
            'base_url' => 'https://sms.example.com',
            'sid' => 'MyBDTV',
            'api_token' => 'test-sms-token',
            'is_active' => true,
            ...$overrides,
        ];
    }

    public function test_admin_can_save_settings_with_an_encrypted_token(): void
    {
        $this->put('/admin/sms-settings', $this->details(['base_url' => 'https://sms.example.com/api/v3/send-sms']))->assertSessionHasNoErrors();

        $setting = SmsSetting::sole();
        $this->assertSame(['https://sms.example.com', 'MyBDTV', 'test-sms-token', true], [
            $setting->base_url, $setting->sid, $setting->api_token, $setting->is_active,
        ]);
        $this->assertStringNotContainsString('test-sms-token', DB::table('sms_settings')->value('api_token'));

        $this->get('/admin/sms-settings')
            ->assertDontSee('test-sms-token')
            ->assertInertia(fn (AssertableInertia $page) => $page->component('admin/sms-settings')->where('setting.sid', 'MyBDTV'));
    }

    public function test_empty_token_keeps_the_saved_one(): void
    {
        SmsSetting::factory()->create();

        $this->put('/admin/sms-settings', $this->details(['api_token' => '', 'sid' => 'NewName']))->assertSessionHasNoErrors();

        $this->assertSame(['NewName', 'test-sms-token'], [SmsSetting::sole()->sid, SmsSetting::sole()->api_token]);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refusedDetails(): array
    {
        return [
            'new server without the token' => [['base_url' => 'https://evil.example.com', 'api_token' => ''], 'api_token'],
            'no encryption' => [['base_url' => 'http://sms.example.com'], 'base_url'],
            'this server' => [['base_url' => 'https://localhost'], 'base_url'],
            'IP address' => [['base_url' => 'https://127.0.0.1'], 'base_url'],
            'server hidden behind a sign-in' => [['base_url' => 'https://sms.example.com@evil.example.com'], 'base_url'],
            'long sender ID' => [['sid' => str_repeat('a', 21)], 'sid'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('refusedDetails')]
    public function test_unsuitable_details_are_refused(array $overrides, string $field): void
    {
        SmsSetting::factory()->create();

        $this->put('/admin/sms-settings', $this->details($overrides))->assertSessionHasErrors($field);

        $this->assertSame(['https://sms.example.com', 'MyBDTV'], [SmsSetting::sole()->base_url, SmsSetting::sole()->sid]);
    }

    public function test_admin_can_send_a_test_sms_while_sms_is_not_active(): void
    {
        SmsSetting::factory()->create(['is_active' => false]);
        Http::fake(['sms.example.com/*' => Http::response([
            'status' => 'SUCCESS', 'status_code' => 200, 'error_message' => '',
            'smsinfo' => [['sms_status' => 'SUCCESS', 'reference_id' => 'ref-1']],
        ])]);

        $this->post('/admin/sms-settings/test', ['phone' => '+880 1712-345678', 'message' => 'হ্যালো'])
            ->assertSessionHasNoErrors()->assertSessionHas('success');

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://sms.example.com/api/v3/send-sms'
            && $request->isJson()
            && $request['api_token'] === 'test-sms-token'
            && $request['sid'] === 'MyBDTV'
            && $request['msisdn'] === '8801712345678'
            && $request['sms'] === 'হ্যালো'
            && preg_match('/\A[A-Z0-9]{20}\z/', $request['csms_id']) === 1);
    }

    public function test_only_bangladeshi_mobile_numbers_get_a_test_sms(): void
    {
        SmsSetting::factory()->create();

        $this->post('/admin/sms-settings/test', ['phone' => '0171234567', 'message' => 'Hi'])->assertSessionHasErrors('phone');
        $this->post('/admin/sms-settings/test', ['phone' => '01712345678', 'message' => ''])->assertSessionHasErrors('message');
    }

    public function test_failed_sms_shows_the_reason(): void
    {
        $test = fn () => $this->post('/admin/sms-settings/test', ['phone' => '01712345678', 'message' => 'Hi']);
        $test()->assertSessionHas('error', 'Save the SMS settings first.');

        SmsSetting::factory()->create();
        Http::fakeSequence()
            ->push(['status' => 'FAILED', 'status_code' => 4001, 'error_message' => 'Unauthorized'], 401)
            ->push(['status' => 'SUCCESS', 'status_code' => 200, 'smsinfo' => [['sms_status' => 'INVALID', 'status_message' => 'Invalid MSISDN']]])
            ->push('<html></html>', 404)
            ->pushFailedConnection();

        $test()->assertSessionHas('error', 'GenNet refused the request (code 4001): Unauthorized');
        $test()->assertSessionHas('error', 'GenNet refused the request: Invalid MSISDN');
        $test()->assertSessionHas('error', fn (string $error): bool => str_contains($error, 'HTTP 404'));
        $test()->assertSessionHas('error', fn (string $error): bool => str_contains($error, 'did not answer'));
    }

    public function test_balance_of_the_saved_sender_is_shown_and_the_token_stays_out_of_the_address(): void
    {
        $setting = SmsSetting::factory()->create();
        Http::fake(['sms.example.com/*' => Http::response([
            'status' => 'SUCCESS', 'status_code' => 200, 'error_message' => 'Success',
            'smsinfo' => ['balance_info' => [['sender_id' => 'Other', 'sms_balance' => 1], ['sender_id' => 'MyBDTV', 'sms_balance' => 9404.52]]],
        ])]);

        $this->post('/admin/sms-settings/balance')->assertSessionHas('success', 'Connected. 9,404.52 SMS left.');
        Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
            && $request->url() === 'https://sms.example.com/api/v3/balance'
            && $request['api_token'] === 'test-sms-token');

        $setting->update(['sid' => 'Unknown']);
        $this->post('/admin/sms-settings/balance')->assertSessionHas('error', fn (string $error): bool => str_contains($error, '"Unknown"') && str_contains($error, 'Use this instead: Other, MyBDTV.'));
    }

    public function test_customers_only_get_sms_while_it_is_active(): void
    {
        $setting = SmsSetting::factory()->create();
        $this->assertInstanceOf(SmsClient::class, SmsClient::forCustomers());

        $setting->update(['is_active' => false]);

        $this->expectException(RuntimeException::class);
        SmsClient::forCustomers();
    }

    public function test_other_roles_cannot_open_or_change_the_settings(): void
    {
        foreach ([UserRole::Reseller, UserRole::Isp, UserRole::User] as $role) {
            $this->actingAs(User::factory()->role($role)->create());

            $this->get('/admin/sms-settings')->assertForbidden();
            $this->put('/admin/sms-settings', $this->details())->assertForbidden();
            $this->post('/admin/sms-settings/balance')->assertForbidden();
            $this->post('/admin/sms-settings/test', ['phone' => '01712345678', 'message' => 'Hi'])->assertForbidden();
        }

        $this->assertDatabaseCount('sms_settings', 0);
    }
}
