<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-24 10:00:00');
        $this->actingAs(User::factory()->role(UserRole::Admin)->create(['name' => 'Boss']));
    }

    /**
     * @param  list<string>  $names
     */
    #[DataProvider('filters')]
    public function test_only_users_matching_the_filters_are_exported(string $query, string $file, array $names): void
    {
        User::factory()->role(UserRole::Reseller)->create(['name' => 'Rahim']);
        User::factory()->role(UserRole::Reseller)->create(['name' => 'Karim', 'is_active' => false]);
        User::factory()->create(['name' => 'Salma', 'is_active' => false]);

        $csv = $this->get('/admin/users/export'.$query)->assertOk()->assertDownload($file)->streamedContent();

        $rows = array_map(fn (string $line): string => str_getcsv($line, escape: '')[0], explode("\n", trim($csv)));
        $this->assertSame($names, array_slice($rows, 1));
    }

    /**
     * @return array<string, array{string, string, list<string>}>
     */
    public static function filters(): array
    {
        return [
            'everyone' => ['?role=&active=', 'users-2026-12-24.csv', ['Salma', 'Karim', 'Rahim', 'Boss']],
            'one role' => ['?role=reseller&active=', 'users-reseller-2026-12-24.csv', ['Karim', 'Rahim']],
            'one status' => ['?role=&active=0', 'users-inactive-2026-12-24.csv', ['Salma', 'Karim']],
            'role and status' => ['?role=reseller&active=1', 'users-reseller-active-2026-12-24.csv', ['Rahim']],
        ];
    }

    public function test_file_has_contact_details_that_are_safe_to_open_in_excel(): void
    {
        $user = User::factory()->role(UserRole::Isp)->create(['name' => '=HYPERLINK("x")', 'email' => 'net@example.com', 'phone' => '01712345678']);

        $csv = $this->get('/admin/users/export?role=isp')->streamedContent();

        $lines = explode("\n", trim($csv));
        $this->assertSame("\u{FEFF}name,email,phone,role,status,joined", $lines[0]);
        $this->assertSame(["'=HYPERLINK(\"x\")", 'net@example.com', '01712-345678', 'ISP', 'Active', '2026-12-24'], str_getcsv($lines[1], escape: ''));
        $this->assertStringNotContainsString($user->password, $csv);
    }

    public function test_unknown_filters_are_refused(): void
    {
        $this->get('/admin/users/export?role=owner&active=maybe')->assertSessionHasErrors(['role', 'active']);
    }

    public function test_other_roles_cannot_export_users(): void
    {
        foreach ([UserRole::Reseller, UserRole::Isp, UserRole::User] as $role) {
            $this->actingAs(User::factory()->role($role)->create())->get('/admin/users/export')->assertForbidden();
        }
    }
}
