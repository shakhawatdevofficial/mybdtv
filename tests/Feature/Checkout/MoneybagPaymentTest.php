<?php

namespace Tests\Feature\Checkout;

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\DgepaySetting;
use App\Models\MoneybagSetting;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MoneybagPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    /** @var array<string, array<string, mixed>> the payments that Moneybag knows, by their number */
    private array $known = [];

    private bool $isDown = false;

    private string $page = 'https://pay.moneybag.com.bd/session/1';

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.ssr.enabled' => false]);
        Http::preventStrayRequests();
        Http::fake([
            '*/payments/checkout' => fn () => Http::response(['success' => true, 'data' => ['checkout_url' => $this->page, 'session_id' => 's', 'expires_at' => 'x']]),
            '*/payments/verify/*' => function (Request $request) {
                $data = $this->known[basename($request->url())] ?? null;

                return match (true) {
                    $this->isDown => Http::response('error code: 522', 522),
                    $data === null => Http::response(['success' => false, 'message' => 'Not found'], 404),
                    default => Http::response(['success' => true, 'data' => $data]),
                };
            },
        ]);

        MoneybagSetting::factory()->create();
        Package::factory()->create(['name' => 'Basic', 'price' => 200, 'months' => 3]);
        $this->customer = User::factory()->create();
        $this->actingAs($this->customer);
    }

    /**
     * Start a payment and let Moneybag know it as txn_1 with these details.
     *
     * @param  array<string, mixed>  $details
     */
    private function pay(array $details = []): Order
    {
        $this->post('/checkout/basic', ['total' => 200, 'gateway' => 'moneybag'])->assertRedirect($this->page);
        $payment = Payment::query()->latest('id')->firstOrFail();
        $this->known['txn_1'] = [
            'transaction_id' => 'txn_1', 'order_id' => $payment->transaction_id, 'verified' => true, 'status' => 'SUCCESS',
            'amount' => '200.00', 'currency' => 'BDT', 'payment_method' => 'bkash', ...$details,
        ];

        return $payment->order;
    }

    public function test_checkout_offers_only_the_active_gateways(): void
    {
        DgepaySetting::factory()->create();
        $offers = fn (array $names) => $this->get('/checkout/basic')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('gateways', fn ($gateways) => collect($gateways)->pluck('label')->all() === $names));

        $offers(['Moneybag', 'Dgepay']);
        MoneybagSetting::query()->update(['is_active' => false]);
        $offers(['Dgepay']);

        $this->post('/checkout/basic', ['total' => 200, 'gateway' => 'moneybag'])->assertSessionHasErrors('gateway');
        $this->post('/checkout/basic', ['total' => 200])->assertSessionHasErrors('gateway');
        $this->assertSame(0, Order::count());
    }

    public function test_moneybag_gets_the_order_with_the_amount_in_taka(): void
    {
        $order = $this->pay();

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api-test.moneybag.com.bd/api/v2/payments/checkout'
            && $request->hasHeader('X-Merchant-API-Key', 'test-moneybag-key')
            && $request['order_id'] === $order->payment->transaction_id
            && $request['order_amount'] === '200.00'
            && $request['currency'] === 'BDT'
            && $request['success_url'] === route('payments.return', $order)
            && $request['cancel_url'] === route('payments.return', $order).'/cancelled'
            && $request['ipn_url'] === route('payments.notify', $order)
            && $request['customer'] === ['name' => $this->customer->name, 'email' => $this->customer->email, 'phone' => $this->customer->phone]);
    }

    public function test_paid_customer_comes_back_to_an_active_subscription(): void
    {
        $order = $this->pay();

        $this->get("/payments/return/{$order->number}?transaction_id=txn_1&status=SUCCESS")->assertRedirect("/user/orders/{$order->number}");
        $this->get("/payments/return/{$order->number}?transaction_id=txn_1&status=SUCCESS");

        $this->assertSame(1, Subscription::count());
        $this->get("/user/orders/{$order->number}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('order.status', 'paid')
            ->where('order.payment.gateway', 'Moneybag')->where('order.payment.gateway_number', 'txn_1')->where('order.payment.method', 'bkash'));
    }

    public function test_notification_finishes_the_payment_of_a_closed_browser(): void
    {
        $order = $this->pay();
        $this->post('/logout');

        $this->postJson("/payments/notify/{$order->number}", ['transaction_id' => 'txn_1', 'status' => 'SUCCESS'])->assertOk();
        $this->postJson("/payments/notify/{$order->number}", ['transaction_id' => 'txn_1'])->assertOk();

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->status);
        $this->assertSame(1, Subscription::count());
    }

    /**
     * @return array<string, array{array<string, mixed>, PaymentStatus}>
     */
    public static function answersWithoutAPayment(): array
    {
        return [
            'not verified' => [['verified' => false], PaymentStatus::Pending],
            'paid less' => [['amount' => '2.00'], PaymentStatus::Pending],
            'another currency' => [['currency' => 'USD'], PaymentStatus::Pending],
            'payment of another order' => [['order_id' => 'MB00000000000000000'], PaymentStatus::Pending],
            'not finished' => [['status' => 'PROCESSING'], PaymentStatus::Pending],
            'failed' => [['status' => 'FAILED', 'verified' => false], PaymentStatus::Failed],
            'cancelled' => [['status' => 'CANCELLED', 'verified' => false], PaymentStatus::Cancelled],
        ];
    }

    /**
     * @param  array<string, mixed>  $details
     */
    #[DataProvider('answersWithoutAPayment')]
    public function test_only_a_matching_paid_answer_starts_a_subscription(array $details, PaymentStatus $status): void
    {
        $order = $this->pay($details);

        $this->get("/payments/return/{$order->number}?transaction_id=txn_1&status=SUCCESS");

        $this->assertSame($status, $order->fresh()->status);
        $this->assertSame(0, Subscription::count());
    }

    public function test_faked_numbers_change_nothing(): void
    {
        $order = $this->pay(['status' => 'PROCESSING']);
        $this->postJson("/payments/notify/{$order->number}", ['transaction_id' => 'txn_1'])->assertOk();

        foreach (['unknown', '../../secrets', ['txn_1'], null] as $number) {
            $this->postJson("/payments/notify/{$order->number}", ['transaction_id' => $number])->assertOk();
        }

        $this->isDown = true;
        $this->postJson("/payments/notify/{$order->number}", ['transaction_id' => 'other'])->assertStatus(503);
        $this->assertSame('txn_1', $order->payment->fresh()->gateway_number);
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'secrets'));
    }

    public function test_payment_is_checked_again_after_moneybag_was_down(): void
    {
        $order = $this->pay();
        $this->isDown = true;
        $this->get("/payments/return/{$order->number}?transaction_id=txn_1");
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->status);

        $this->isDown = false;
        $this->travel(4)->minutes();
        $this->artisan('app:check-payments');

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->status);
    }

    public function test_cancelled_payment_closes_the_order_but_a_late_payment_still_counts(): void
    {
        $order = $this->pay();

        $this->get("/payments/return/{$order->number}/cancelled")->assertRedirect("/user/orders/{$order->number}");
        $this->assertSame(PaymentStatus::Cancelled, $order->fresh()->status);

        $this->postJson("/payments/notify/{$order->number}", ['transaction_id' => 'txn_1']);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->status);
    }

    public function test_admin_can_finish_a_payment_with_its_number(): void
    {
        $order = $this->pay();
        $this->actingAs(User::factory()->role(UserRole::Admin)->create());

        $this->post("/admin/orders/{$order->number}/check")->assertSessionHas('success', 'Moneybag does not report a completed payment for this order.');
        $this->post("/admin/orders/{$order->number}/check", ['gateway_number' => 'txn_1']);

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->status);
    }

    public function test_payment_page_must_be_on_the_moneybag_domain(): void
    {
        $this->page = 'https://moneybag.com.bd.evil.example/pay';

        $this->post('/checkout/basic', ['total' => 200, 'gateway' => 'moneybag'])
            ->assertSessionHas('error', 'Moneybag could not open its payment page. You have not been charged. Please try again in a few minutes.');
        $this->assertSame(PaymentStatus::Failed, Order::sole()->status);

        DgepaySetting::factory()->create();
        $this->post('/checkout/basic', ['total' => 200, 'gateway' => 'moneybag'])
            ->assertSessionHas('error', 'Moneybag could not open its payment page. You have not been charged. Please choose another way to pay.');
    }
}
