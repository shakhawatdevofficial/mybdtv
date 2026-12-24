<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return iterable<string, array{UserRole, UserRole}>
     */
    public static function rolesAndPanels(): iterable
    {
        foreach (UserRole::cases() as $role) {
            foreach (UserRole::cases() as $panel) {
                yield "{$role->value} opens {$panel->value} panel" => [$role, $panel];
            }
        }
    }

    #[DataProvider('rolesAndPanels')]
    public function test_each_role_opens_only_its_own_panel(UserRole $role, UserRole $panel): void
    {
        $response = $this->actingAs(User::factory()->role($role)->create())->get("/{$panel->value}/dashboard");

        if ($role === $panel) {
            $response->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component("{$panel->value}/dashboard"));
        } else {
            $response->assertForbidden()->assertInertia(fn (AssertableInertia $page) => $page->component('error')->where('status', 403));
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function privatePages(): array
    {
        return [
            'admin dashboard' => ['/admin/dashboard'],
            'admin users' => ['/admin/users'],
            'reseller dashboard' => ['/reseller/dashboard'],
            'isp dashboard' => ['/isp/dashboard'],
            'user dashboard' => ['/user/dashboard'],
            'profile' => ['/account/profile'],
            'password' => ['/account/password'],
        ];
    }

    #[DataProvider('privatePages')]
    public function test_guest_is_sent_to_the_login_page(string $url): void
    {
        $this->get($url)->assertRedirect('/login');
    }
}
