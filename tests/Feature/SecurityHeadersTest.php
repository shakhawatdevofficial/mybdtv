<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_has_the_basic_headers(): void
    {
        $this->get('/')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeaderMissing('Content-Security-Policy');
    }

    public function test_production_adds_a_content_security_policy_and_hsts(): void
    {
        $this->app['env'] = 'production';

        $response = $this->get('https://localhost/')->assertOk()->assertHeader('Strict-Transport-Security');

        $this->assertStringContainsString("media-src 'self' blob:;", $response->headers->get('Content-Security-Policy'));
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-\w+';/", $response->headers->get('Content-Security-Policy'));
    }

    public function test_pages_of_signed_in_users_are_not_stored_by_the_browser(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/user/dashboard');

        $this->assertTrue($response->baseResponse->headers->hasCacheControlDirective('no-store'));
    }

    public function test_unknown_address_shows_the_error_page(): void
    {
        $this->get('/nothing-here')->assertNotFound()->assertInertia(fn ($page) => $page->component('error')->where('status', 404));
    }
}
