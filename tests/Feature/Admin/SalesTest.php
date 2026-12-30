<?php

namespace Tests\Feature\Admin;

use App\Enums\CouponType;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SalesTest extends TestCase
{
    use RefreshDatabase;

    private const array COUPON = [
        'code' => 'eid-2027', 'type' => 'percent', 'value' => '20', 'max_discount' => '100', 'min_amount' => '', 'usage_limit' => '500',
        'per_user_limit' => '1', 'starts_at' => '2027-01-01T00:00', 'ends_at' => '2027-01-31T23:59', 'is_active' => true, 'packages' => [],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->role(UserRole::Admin)->create());
    }

    public function test_admin_adds_changes_and_deletes_a_coupon(): void
    {
        $package = Package::factory()->create();

        $this->post('/admin/coupons', [...self::COUPON, 'packages' => [$package->id]])->assertSessionHasNoErrors()->assertRedirect('/admin/coupons');
        $coupon = Coupon::sole();
        $this->assertSame(['EID-2027', CouponType::Percent, 100, null], [$coupon->code, $coupon->type, $coupon->max_discount, $coupon->min_amount]);
        $this->assertSame([$package->id], $coupon->packages->modelKeys());

        $this->put("/admin/coupons/{$coupon->id}", [...self::COUPON, 'type' => 'fixed', 'value' => '150'])->assertSessionHasNoErrors();
        $this->assertSame([150, null, 0], [$coupon->fresh()->value, $coupon->fresh()->max_discount, $coupon->packages()->count()]);

        $this->patch("/admin/coupons/{$coupon->id}/flags", ['is_active' => false])->assertSessionHasNoErrors();
        $this->assertFalse($coupon->fresh()->is_active);

        $order = Order::factory()->create(['coupon_id' => $coupon->id, 'coupon_code' => 'EID-2027', 'status' => PaymentStatus::Paid]);
        $this->get('/admin/coupons')->assertInertia(fn (AssertableInertia $page) => $page->where('coupons.data.0.used_count', 1));
        $this->delete("/admin/coupons/{$coupon->id}");
        $this->assertSame([null, 'EID-2027'], [$order->fresh()->coupon_id, $order->fresh()->coupon_code]);
    }

    public function test_impossible_coupons_are_refused(): void
    {
        Coupon::factory()->create(['code' => 'TAKEN']);

        $this->post('/admin/coupons', [...self::COUPON, 'code' => 'taken', 'value' => '101', 'ends_at' => '2026-12-31T00:00', 'packages' => [999]])
            ->assertSessionHasErrors(['code', 'value', 'ends_at', 'packages.0']);
        $this->post('/admin/coupons', [...self::COUPON, 'code' => 'two words'])->assertSessionHasErrors('code');
    }

    public function test_orders_can_be_found_and_only_paid_ones_count_as_sales(): void
    {
        $paid = Order::factory()->create(['customer_name' => 'Rahim', 'customer_phone' => '01711111111', 'status' => PaymentStatus::Paid, 'paid_at' => now(), 'total' => 300]);
        $old = Order::factory()->create(['status' => PaymentStatus::Paid, 'paid_at' => now()->subMonths(2), 'total' => 100]);
        $pending = Order::factory()->create(['total' => 900]);
        Payment::factory()->for($pending)->create(['transaction_id' => 'MB777']);

        $this->get('/admin/orders')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('orders.data', 3)->where('sales', ['total' => 400, 'this_month' => 300, 'today' => 300, 'orders' => 2]));

        foreach (['search=Rahim' => $paid, 'search=01711111111' => $paid, "search={$old->number}" => $old, 'search=MB777' => $pending, 'status=pending' => $pending] as $query => $order) {
            $this->get("/admin/orders?{$query}")->assertInertia(fn (AssertableInertia $page) => $page
                ->has('orders.data', 1)->where('orders.data.0.number', $order->number));
        }
    }

    public function test_subscriptions_can_be_filtered(): void
    {
        $active = Subscription::factory()->create();
        $replaced = Subscription::factory()->create(['replaced_at' => now()]);
        $upcoming = Subscription::factory()->create(['starts_at' => now()->addDay()]);

        foreach (['active' => $active, 'ended' => $replaced, 'upcoming' => $upcoming] as $status => $subscription) {
            $this->get("/admin/subscriptions?status={$status}")->assertInertia(fn (AssertableInertia $page) => $page
                ->has('subscriptions.data', 1)->where('subscriptions.data.0.id', $subscription->id));
        }
    }
}
