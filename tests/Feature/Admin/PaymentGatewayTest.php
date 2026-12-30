<?php

namespace Tests\Feature\Admin;

use App\Enums\PaymentGateway;
use App\Enums\UserRole;
use App\Models\DgepaySetting;
use App\Models\MoneybagSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaymentGatewayTest extends TestCase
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
            'base_url' => 'https://api-test.dgepay.net/dipon/v3',
            'client_id' => 'test-client',
            'client_secret' => 'test-client-secret',
            'api_key' => 'test-api-key',
            'is_active' => true,
            ...$overrides,
        ];
    }

    public function test_admin_can_save_settings_with_encrypted_keys(): void
    {
        $this->put('/admin/payment-gateway', $this->details(['base_url' => 'https://api-test.dgepay.net/dipon/v3/']))->assertSessionHasNoErrors();

        $setting = DgepaySetting::sole();
        $stored = (array) DB::table('dgepay_settings')->first();

        $this->assertSame('https://api-test.dgepay.net/dipon/v3', $setting->base_url);
        $this->assertSame(['test-client-secret', 'test-api-key', true], [$setting->client_secret, $setting->api_key, $setting->is_active]);
        $this->assertStringNotContainsString('test-client-secret', $stored['client_secret']);
        $this->assertStringNotContainsString('test-api-key', $stored['api_key']);
    }

    public function test_keys_are_never_sent_to_the_browser(): void
    {
        DgepaySetting::factory()->create();

        $this->get('/admin/payment-gateway')
            ->assertDontSee('test-client-secret')
            ->assertDontSee('test-api-key')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('admin/payment-gateway')
                ->where('dgepay.client_id', 'test-client'));
    }

    public function test_empty_keys_keep_the_saved_ones(): void
    {
        DgepaySetting::factory()->create();

        $this->put('/admin/payment-gateway', $this->details(['client_secret' => '', 'api_key' => '', 'is_active' => false]))->assertSessionHasNoErrors();

        $setting = DgepaySetting::sole();
        $this->assertSame(['test-client-secret', 'test-api-key', false], [$setting->client_secret, $setting->api_key, $setting->is_active]);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refusedDetails(): array
    {
        return [
            'another domain' => [['base_url' => 'https://evil.example.com/dipon/v3'], 'base_url'],
            'look-alike domain' => [['base_url' => 'https://evildgepay.net/dipon/v3'], 'base_url'],
            'domain hidden in a sign-in' => [['base_url' => 'https://dgepay.net@evil.example.com'], 'base_url'],
            'no encryption' => [['base_url' => 'http://api-test.dgepay.net/dipon/v3'], 'base_url'],
            'new address without the secret' => [['base_url' => 'https://api.dgepay.net/v3', 'client_secret' => ''], 'client_secret'],
            'new client without the API key' => [['client_id' => 'other', 'api_key' => ''], 'api_key'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('refusedDetails')]
    public function test_unsuitable_details_are_refused(array $overrides, string $field): void
    {
        $setting = DgepaySetting::factory()->create();

        $this->put('/admin/payment-gateway', $this->details($overrides))->assertSessionHasErrors($field);

        $this->assertSame($setting->getAttributes()['base_url'], DgepaySetting::sole()->base_url);
        $this->assertSame('test-client', DgepaySetting::sole()->client_id);
    }

    public function test_connection_test_signs_in_with_the_saved_account(): void
    {
        DgepaySetting::factory()->create(['is_active' => false]);
        Http::fake(['api-test.dgepay.net/*' => Http::response(['data' => ['access_token' => 'token-1']])]);

        $this->post('/admin/payment-gateway/test')->assertSessionHas('success');

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api-test.dgepay.net/dipon/v3/payment_gateway/authenticate'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('test-client:test-client-secret'))
            && $request->data() === ['client_id' => 'test-client', 'client_secret' => 'test-client-secret']);
    }

    public function test_failed_connection_shows_the_reason(): void
    {
        $this->post('/admin/payment-gateway/test')->assertSessionHas('error');

        DgepaySetting::factory()->create();
        Http::fakeSequence()->push(['message' => 'Invalid client'], 401)->push(['data' => null])->push(['success' => 0, 'error' => ['Credentials are not valid']])->pushFailedConnection();

        $this->post('/admin/payment-gateway/test')->assertSessionHas('error', 'Dgepay refused the sign-in (HTTP 401): Invalid client');
        $this->post('/admin/payment-gateway/test')->assertSessionHas('error', 'Dgepay refused the sign-in (HTTP 200).');
        $this->post('/admin/payment-gateway/test')->assertSessionHas('error', 'Dgepay refused the sign-in (HTTP 200): Credentials are not valid');
        $this->post('/admin/payment-gateway/test')->assertSessionHas('error', 'Dgepay could not be reached. Check the base URL and try again.');
    }

    public function test_account_that_cannot_take_payments_is_not_called_connected(): void
    {
        DgepaySetting::factory()->create();
        $signIn = ['data' => ['access_token' => 'token-1']];
        Http::fakeSequence()
            ->push($signIn)->push(['data' => null, 'error' => ['Merchant development details not found']])
            ->push($signIn)->push('')
            ->push($signIn)->push(['data' => null, 'error' => ['Transaction not found']]);

        $this->post('/admin/payment-gateway/test')->assertSessionHas('error', fn (string $error): bool => str_contains($error, 'Merchant development details not found'));
        $this->post('/admin/payment-gateway/test')->assertSessionHas('error', fn (string $error): bool => str_contains($error, 'empty answer'));
        $this->post('/admin/payment-gateway/test')->assertSessionHas('success');
    }

    public function test_payments_are_only_possible_while_the_gateway_is_active(): void
    {
        $setting = DgepaySetting::factory()->create();
        MoneybagSetting::factory()->create();
        $this->assertSame([PaymentGateway::Moneybag, PaymentGateway::Dgepay], PaymentGateway::availableFor(10));
        $this->assertSame([PaymentGateway::Dgepay], PaymentGateway::availableFor(9));

        $setting->update(['is_active' => false]);

        $this->assertSame([PaymentGateway::Moneybag], PaymentGateway::availableFor(10));
    }

    public function test_other_roles_cannot_open_or_change_the_settings(): void
    {
        foreach ([UserRole::Reseller, UserRole::Isp, UserRole::User] as $role) {
            $this->actingAs(User::factory()->role($role)->create());

            $this->get('/admin/payment-gateway')->assertForbidden();
            $this->put('/admin/payment-gateway', $this->details())->assertForbidden();
            $this->post('/admin/payment-gateway/test')->assertForbidden();
        }

        $this->assertDatabaseCount('dgepay_settings', 0);
    }
}
