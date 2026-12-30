<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\MoneybagSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class MoneybagSettingTest extends TestCase
{
    use RefreshDatabase;

    private const array DETAILS = ['base_url' => 'https://api-test.moneybag.com.bd/api/v2/', 'api_key' => 'secret-key.1', 'is_active' => true];

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.ssr.enabled' => false]);
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->role(UserRole::Admin)->create());
    }

    public function test_key_is_stored_encrypted_and_never_shown(): void
    {
        $this->put('/admin/payment-gateway/moneybag', self::DETAILS)->assertSessionHasNoErrors();

        $setting = MoneybagSetting::sole();
        $this->assertSame(['https://api-test.moneybag.com.bd/api/v2', 'secret-key.1', true], [$setting->base_url, $setting->api_key, $setting->is_active]);
        $this->assertStringNotContainsString('secret-key.1', DB::table('moneybag_settings')->value('api_key'));
        $this->get('/admin/payment-gateway')->assertDontSee('secret-key.1')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('moneybag', ['base_url' => 'https://api-test.moneybag.com.bd/api/v2', 'is_active' => true]));

        $this->put('/admin/payment-gateway/moneybag', [...self::DETAILS, 'api_key' => '', 'is_active' => false])->assertSessionHasNoErrors();
        $this->assertSame(['secret-key.1', false], [$setting->fresh()->api_key, $setting->fresh()->is_active]);
    }

    public function test_key_can_only_go_to_moneybag(): void
    {
        MoneybagSetting::factory()->create();

        foreach (['https://moneybag.com.bd.evil.test/api', 'http://api.moneybag.com.bd/api/v2', 'https://evilmoneybag.com.bd/api'] as $url) {
            $this->put('/admin/payment-gateway/moneybag', [...self::DETAILS, 'base_url' => $url])->assertSessionHasErrors('base_url');
        }

        $this->put('/admin/payment-gateway/moneybag', [...self::DETAILS, 'base_url' => 'https://api.moneybag.com.bd/api/v2', 'api_key' => ''])->assertSessionHasErrors('api_key');
    }

    public function test_connection_test_tells_what_is_wrong(): void
    {
        $test = fn () => $this->post('/admin/payment-gateway/moneybag/test');
        $test()->assertSessionHas('error', 'The Moneybag settings are not saved.');

        MoneybagSetting::factory()->create(['is_active' => false]);
        Http::fakeSequence()
            ->push(['success' => false, 'message' => 'Invalid API key'], 401)
            ->push('error code: 522', 522)
            ->pushFailedConnection()
            ->push(['success' => false, 'message' => 'Transaction not found'], 404);

        $test()->assertSessionHas('error', 'Moneybag refused the request (HTTP 401): Invalid API key');
        $test()->assertSessionHas('error', 'The Moneybag server has a problem (HTTP 522). Try again later.');
        $test()->assertSessionHas('error', fn (string $error): bool => str_contains($error, 'did not answer'));
        $test()->assertSessionHas('success');
    }

    public function test_other_roles_cannot_change_the_settings(): void
    {
        foreach ([UserRole::Reseller, UserRole::Isp, UserRole::User] as $role) {
            $this->actingAs(User::factory()->role($role)->create());

            $this->put('/admin/payment-gateway/moneybag', self::DETAILS)->assertForbidden();
            $this->post('/admin/payment-gateway/moneybag/test')->assertForbidden();
        }

        $this->assertSame(0, MoneybagSetting::count());
    }
}
