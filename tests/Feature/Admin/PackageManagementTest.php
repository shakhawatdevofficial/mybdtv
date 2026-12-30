<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class PackageManagementTest extends TestCase
{
    use RefreshDatabase;

    private const array DETAILS = [
        'name' => 'Premium', 'description' => 'Everything.', 'price' => '500', 'months' => '6',
        'channel_count' => '300', 'device_count' => '4', 'is_active' => true, 'is_featured' => false, 'sort_order' => '',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->role(UserRole::Admin)->create());
    }

    public function test_admin_adds_changes_and_deletes_a_package(): void
    {
        $this->post('/admin/packages', self::DETAILS)->assertSessionHasNoErrors()->assertRedirect('/admin/packages');
        $package = Package::sole();
        $this->assertSame([500, 6, 1], [$package->price, $package->months, $package->sort_order]);

        $this->put("/admin/packages/{$package->id}", [...self::DETAILS, 'price' => '450'])->assertSessionHasNoErrors();
        $this->assertSame(450, $package->fresh()->price);

        $this->patch("/admin/packages/{$package->id}/flags", ['is_featured' => true])->assertSessionHasNoErrors();
        $this->assertTrue($package->fresh()->is_featured);
        $this->get('/admin/packages')->assertInertia(fn (AssertableInertia $page) => $page->has('packages', 1));

        $this->delete("/admin/packages/{$package->id}");
        $this->assertSame(0, Package::count());
    }

    public function test_features_are_shown_to_customers_in_their_order(): void
    {
        $this->post('/admin/packages', [...self::DETAILS, 'features' => ['HD quality', '', ' No ads ', null]])->assertSessionHasNoErrors();
        $package = Package::sole();
        $this->assertSame(['HD quality', 'No ads'], $package->features);

        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('packages.0.features', ['HD quality', 'No ads']));
        $this->put("/admin/packages/{$package->id}", [...self::DETAILS, 'features' => ['4K']]);
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('packages.0.features', ['4K']));
        $this->actingAs(User::factory()->create())->get('/checkout/premium')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('package.features', ['4K']));
    }

    public function test_repeated_long_and_too_many_features_are_refused(): void
    {
        foreach ([['No ads', 'no ads'], [str_repeat('a', 81)], [['nested']]] as $features) {
            $this->post('/admin/packages', [...self::DETAILS, 'features' => $features])->assertSessionHasErrors('features.0');
        }

        $this->post('/admin/packages', [...self::DETAILS, 'features' => range('a', 'p')])->assertSessionHasErrors('features');
        $this->assertSame(0, Package::count());
    }

    public function test_wrong_numbers_and_a_used_name_are_refused(): void
    {
        Package::factory()->create(['name' => 'Premium']);

        $this->post('/admin/packages', [...self::DETAILS, 'price' => '-1', 'months' => '0', 'device_count' => 'many'])
            ->assertSessionHasErrors(['name', 'price', 'months', 'device_count']);
    }

    public function test_others_cannot_manage_packages(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Reseller)->create());

        $this->get('/admin/packages')->assertForbidden();
        $this->post('/admin/packages', self::DETAILS)->assertForbidden();
    }
}
