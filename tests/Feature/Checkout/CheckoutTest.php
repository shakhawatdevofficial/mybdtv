<?php

namespace Tests\Feature\Checkout;

use App\Enums\CouponType;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\DgepaySetting;
use App\Models\Order;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Free orders are used here, because they go through everything except the payment.
 */
class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Package $package;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-30 10:00:00');
        $this->package = Package::factory()->create(['name' => 'Basic', 'price' => 200, 'months' => 3]);
        $this->customer = User::factory()->create();
    }

    public function test_guest_comes_back_to_the_checkout_after_signing_in(): void
    {
        $this->get('/checkout/basic?coupon=SAVE')->assertRedirect('/login');

        $this->post('/login', ['login' => $this->customer->email, 'password' => 'password'])->assertRedirect('/checkout/basic?coupon=SAVE');
    }

    public function test_guest_comes_back_to_the_checkout_after_registering(): void
    {
        $this->get('/checkout/basic');

        $this->post('/register', [
            'name' => 'Rahim', 'email' => 'rahim@example.com', 'phone' => '01712345678',
            'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
        ])->assertRedirect('/checkout/basic');
    }

    public function test_other_pages_and_roles_still_lead_to_the_dashboard(): void
    {
        $this->get('/admin/users');
        $this->post('/login', ['login' => $this->customer->email, 'password' => 'password'])->assertRedirect('/user/live');
        $this->post('/logout');

        $reseller = User::factory()->role(UserRole::Reseller)->create();
        $this->get('/checkout/basic');
        $this->post('/login', ['login' => $reseller->email, 'password' => 'password'])->assertRedirect('/reseller/dashboard');
        $this->get('/checkout/basic')->assertRedirect('/reseller/dashboard')->assertSessionHas('error');
        $this->post('/checkout/basic', ['total' => 200])->assertRedirect('/reseller/dashboard');
        $this->assertSame(0, Order::count());
    }

    public function test_package_that_is_off_cannot_be_bought(): void
    {
        $this->package->update(['is_active' => false]);
        $this->actingAs($this->customer);

        $this->get('/checkout/basic')->assertNotFound();
        $this->post('/checkout/basic', ['total' => 200])->assertNotFound();
    }

    /**
     * @return array<string, array{array<string, mixed>, int}>
     */
    public static function discounts(): array
    {
        return [
            'percent' => [['type' => CouponType::Percent, 'value' => 25], 50],
            'percent up to a limit' => [['type' => CouponType::Percent, 'value' => 50, 'max_discount' => 30], 30],
            'percent is rounded down' => [['type' => CouponType::Percent, 'value' => 33, 'max_discount' => null], 66],
            'fixed' => [['value' => 70], 70],
            'never more than the price' => [['value' => 900], 200],
        ];
    }

    /**
     * @param  array<string, mixed>  $details
     */
    #[DataProvider('discounts')]
    public function test_coupon_lowers_the_price(array $details, int $discount): void
    {
        Coupon::factory()->create(['code' => 'SAVE', ...$details]);

        $this->actingAs($this->customer)->get('/checkout/basic?coupon=save')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('checkout')
            ->where('coupon', ['code' => 'SAVE', 'discount' => $discount])
            ->where('total', 200 - $discount));
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function unusableCoupons(): array
    {
        return [
            'switched off' => [['is_active' => false], 'not valid'],
            'not started' => [['starts_at' => '2026-12-31 00:00'], 'starts on 31 Dec 2026'],
            'expired' => [['ends_at' => '2026-12-30 09:59'], 'expired'],
            'order too small' => [['min_amount' => 201], 'at least ৳201'],
        ];
    }

    /**
     * @param  array<string, mixed>  $details
     */
    #[DataProvider('unusableCoupons')]
    public function test_unusable_coupon_is_refused_with_its_reason(array $details, string $reason): void
    {
        Coupon::factory()->create(['code' => 'SAVE', 'value' => 200, ...$details]);
        $this->actingAs($this->customer);

        $this->get('/checkout/basic?coupon=SAVE')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('coupon', null)->where('total', 200)->where('couponProblem', fn (string $problem) => str_contains($problem, $reason)));
        $this->post('/checkout/basic', ['coupon' => 'SAVE', 'total' => 0])->assertSessionHasErrors('coupon');
        $this->assertSame(0, Order::count());
    }

    public function test_coupon_can_be_limited_to_packages(): void
    {
        $premium = Package::factory()->create(['name' => 'Premium', 'price' => 200]);
        Coupon::factory()->create(['code' => 'SAVE', 'value' => 200])->packages()->attach($premium);
        $this->actingAs($this->customer);

        $this->post('/checkout/basic', ['coupon' => 'SAVE', 'total' => 0])->assertSessionHasErrors('coupon');
        $this->post('/checkout/premium', ['coupon' => 'SAVE', 'total' => 0])->assertSessionHasNoErrors();
    }

    public function test_coupon_limits_hold_per_customer_and_in_total(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'SAVE', 'value' => 200, 'per_user_limit' => 1, 'usage_limit' => 2]);
        $buy = fn (User $customer) => $this->actingAs($customer)->post('/checkout/basic', ['coupon' => 'SAVE', 'total' => 0]);

        $buy($this->customer)->assertSessionHasNoErrors();
        $buy($this->customer)->assertSessionHasErrors('coupon');

        // Somebody else is paying at this moment.
        $pending = Order::factory()->create(['coupon_id' => $coupon->id]);
        $other = User::factory()->create();
        $buy($other)->assertSessionHasErrors('coupon');

        $this->travel(31)->minutes();
        $buy($other)->assertSessionHasNoErrors();
        $this->assertSame(PaymentStatus::Pending, $pending->fresh()->status);
    }

    public function test_free_order_starts_the_subscription_without_a_payment(): void
    {
        Coupon::factory()->create(['code' => 'FREE', 'type' => CouponType::Percent, 'value' => 100]);

        $response = $this->actingAs($this->customer)->post('/checkout/basic', ['coupon' => 'free', 'total' => 0]);

        $order = Order::sole();
        $response->assertRedirect("/user/orders/{$order->number}");
        $this->assertSame([PaymentStatus::Paid, 200, 200, 0, 'FREE'], [$order->status, $order->subtotal, $order->discount, $order->total, $order->coupon_code]);
        $this->assertNull($order->payment);
        $this->assertSame('2027-03-30 10:00:00', $order->subscription->ends_at->toDateTimeString());
    }

    public function test_price_that_changed_is_shown_before_anyone_pays_it(): void
    {
        DgepaySetting::factory()->create();

        $this->actingAs($this->customer)->post('/checkout/basic', ['total' => 150, 'gateway' => 'dgepay'])->assertSessionHasErrors('total');

        $this->assertSame(0, Order::count());
    }

    public function test_same_package_is_added_after_the_current_one(): void
    {
        $this->package->update(['price' => 0]);
        $this->actingAs($this->customer);

        $this->post('/checkout/basic', ['total' => 0]);
        $this->travel(10)->days();
        $this->get('/checkout/basic')->assertInertia(fn (AssertableInertia $page) => $page->where('plan.is_renewal', true)->where('plan.lost_days', 0));
        $this->post('/checkout/basic', ['total' => 0]);

        [$first, $second] = Subscription::oldest('id')->get();
        $this->assertNull($first->replaced_at);
        $this->assertTrue($second->starts_at->equalTo($first->ends_at));
        $this->assertSame('2027-06-30 10:00:00', $second->ends_at->toDateTimeString());
        $this->get('/user/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subscription.package_name', 'Basic')->where('subscription.days_left', 172)->has('orders', 2));
    }

    public function test_another_package_replaces_the_current_one_at_once(): void
    {
        $this->package->update(['price' => 0]);
        Package::factory()->create(['name' => 'Premium', 'price' => 0, 'months' => 1]);
        $this->actingAs($this->customer);

        $this->post('/checkout/basic', ['total' => 0]);
        $this->post('/checkout/basic', ['total' => 0]);
        $this->get('/checkout/premium')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('plan.replaced_package', 'Basic')->where('plan.lost_days', 182));
        $this->post('/checkout/premium', ['total' => 0]);

        $this->assertSame(['replaced', 'replaced', 'active'], Subscription::oldest('id')->get()->map->status()->all());
        $this->get('/user/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subscription.package_name', 'Premium')->where('subscription.days_left', 31));
    }

    public function test_order_keeps_its_details_when_the_package_and_the_customer_are_gone(): void
    {
        $this->package->update(['price' => 0]);
        $this->actingAs($this->customer)->post('/checkout/basic', ['total' => 0]);
        $order = Order::sole();

        $this->actingAs(User::factory()->role(UserRole::Admin)->create());
        $this->delete("/admin/packages/{$this->package->id}");
        $this->delete("/admin/users/{$this->customer->id}");

        $this->get("/admin/orders/{$order->number}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('order.package_name', 'Basic')->where('order.customer.email', $this->customer->email)->where('userId', null));
    }
}
