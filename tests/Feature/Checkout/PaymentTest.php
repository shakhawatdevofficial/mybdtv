<?php

namespace Tests\Feature\Checkout;

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Mail\OrderPaidMail;
use App\Models\DgepaySetting;
use App\Models\MailSetting;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private const string SECRET = 'test-client-secret';

    private User $customer;

    /** @var array<string, mixed> what Dgepay says about the payment */
    private array $answer = ['status_code' => '1'];

    private string $page = 'https://checkout-test.dgepay.net/pay?data=1';

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.ssr.enabled' => false]);
        Mail::fake();
        Http::preventStrayRequests();
        Http::fake([
            '*/authenticate' => Http::response(['data' => ['access_token' => 'token-1']]),
            '*/initiate_payment' => fn () => Http::response(['data' => ['webview_url' => $this->page]]),
            '*/check_transaction_status' => fn () => Http::response(['data' => $this->answer]),
        ]);

        DgepaySetting::factory()->create();
        Package::factory()->create(['name' => 'Basic', 'price' => 200, 'months' => 3]);
        $this->customer = User::factory()->create();
        $this->actingAs($this->customer);
    }

    /**
     * Start a payment and let Dgepay answer with these details for it.
     *
     * @param  array<string, mixed>  $answer
     */
    private function pay(array $answer = []): Payment
    {
        $this->post('/checkout/basic', ['total' => 200, 'gateway' => 'dgepay'])->assertRedirect($this->page);
        $payment = Payment::query()->latest('id')->firstOrFail();
        $this->answer = [
            'status_code' => '3', 'unique_txn_id' => $payment->transaction_id, 'amount' => 200.0,
            'txn_number' => 'GW-1', 'payment_method' => 'bKash', ...$answer,
        ];

        return $payment;
    }

    public function test_request_to_dgepay_is_signed_and_encrypted(): void
    {
        $payment = $this->pay();

        Http::assertSent(function (Request $request) use ($payment): bool {
            if (! str_ends_with($request->url(), '/initiate_payment')) {
                return false;
            }

            $payload = json_decode(openssl_decrypt($request->body(), 'AES-128-ECB', self::SECRET), true);
            $order = $payment->order;
            $signed = 'amount200.0customer_tokennullmeta_datacustom_field_1'.$order->number."noteOrder{$order->number}payee_informationnullpayment_methodnull"
                .'redirect_url'.str_replace(':', '', route('payments.return', $order))
                ."unique_txn_id{$payment->transaction_id}unique_user_reference{$this->customer->phone}";

            return $payload['amount'] == 200
                && $payload['redirect_url'] === route('payments.return', $order)
                && $request->hasHeader('Authorization', 'Bearer token-1')
                && $request->hasHeader('Signature', base64_encode(hash_hmac('sha256', $signed, 'test-api-key', true)));
        });
    }

    public function test_paid_order_starts_the_subscription_once_and_tells_everyone(): void
    {
        MailSetting::factory()->create();
        $admin = User::factory()->role(UserRole::Admin)->create();
        $order = $this->pay()->order;
        $this->assertSame(PaymentStatus::Pending, $order->status);

        $this->get("/payments/return/{$order->number}?data=anything")->assertRedirect("/user/orders/{$order->number}");
        $this->get("/payments/return/{$order->number}");
        $this->artisan('app:check-payments');

        $order->refresh();
        $this->assertSame([PaymentStatus::Paid, 'GW-1', 'bKash'], [$order->status, $order->payment->gateway_number, $order->payment->method]);
        $this->assertSame(1, Subscription::count());
        $this->assertSame([1, 1], [$this->customer->notifications()->count(), $admin->notifications()->count()]);
        Mail::assertQueued(OrderPaidMail::class, 2);
        $this->get("/user/orders/{$order->number}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('order.status', 'paid')->where('order.subscription.status', 'active'));
    }

    public function test_encrypted_answer_is_understood(): void
    {
        $payment = $this->pay();
        $answer = $this->answer;
        $encrypted = openssl_encrypt(json_encode($answer), 'AES-128-ECB', self::SECRET);
        Http::swap(new Factory);
        Http::fake([
            '*/authenticate' => Http::response(['data' => ['access_token' => 'token-1']]),
            '*/check_transaction_status' => Http::response(['data' => $encrypted]),
        ]);

        $this->get("/payments/return/{$payment->order->number}");

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    /**
     * @return array<string, array{array<string, mixed>, PaymentStatus}>
     */
    public static function answersWithoutAPayment(): array
    {
        return [
            'cancelled' => [['status_code' => '8'], PaymentStatus::Cancelled],
            'failed' => [['status_code' => '4'], PaymentStatus::Failed],
            'not finished' => [['status_code' => '1'], PaymentStatus::Pending],
            'unknown' => [['status_code' => null], PaymentStatus::Pending],
            'paid less' => [['amount' => 1], PaymentStatus::Pending],
            'no amount' => [['amount' => null], PaymentStatus::Pending],
            'another payment' => [['unique_txn_id' => 'MB999'], PaymentStatus::Pending],
        ];
    }

    /**
     * @param  array<string, mixed>  $answer
     */
    #[DataProvider('answersWithoutAPayment')]
    public function test_only_a_matching_paid_answer_starts_a_subscription(array $answer, PaymentStatus $status): void
    {
        $order = $this->pay($answer)->order;

        $this->get("/payments/return/{$order->number}?data=".urlencode((string) openssl_encrypt('{"status_code":"3"}', 'AES-128-ECB', self::SECRET)));

        $this->assertSame($status, $order->fresh()->status);
        $this->assertSame(0, Subscription::count());
    }

    /**
     * What the customer brings back from Dgepay, which cannot confirm it itself.
     *
     * @param  array<string, mixed>  $details
     */
    private function comeBack(Order $order, array $details): void
    {
        $this->answer = ['error' => ['Merchant development details not found']];
        $data = openssl_encrypt((string) json_encode(['unique_txn_id' => $order->payment->transaction_id, ...$details]), 'AES-128-ECB', self::SECRET);
        $this->get("/payments/return/{$order->number}?data={$data}")->assertRedirect("/user/orders/{$order->number}");
    }

    public function test_returning_customer_can_end_a_payment_but_not_confirm_one(): void
    {
        $failed = $this->pay()->order;
        $this->comeBack($failed, ['status_code' => 4]);
        $this->assertSame(PaymentStatus::Failed, $failed->fresh()->status);

        $other = $this->pay()->order;
        $this->comeBack($other, ['status_code' => 8, 'unique_txn_id' => 'MB999']);
        $this->assertSame(PaymentStatus::Pending, $other->fresh()->status);

        $this->comeBack($other, ['status_code' => 3, 'amount' => 200]);
        $this->travel(25)->hours();
        $this->artisan('app:check-payments');
        $this->assertSame(PaymentStatus::Pending, $other->fresh()->status);
        $this->assertStringContainsString('did not confirm', $other->payment->fresh()->note);
        $this->assertSame(0, Subscription::count());
    }

    public function test_admin_can_approve_a_payment_once_with_its_own_number(): void
    {
        $order = $this->pay(['status_code' => '1'])->order;
        Payment::factory()->create(['gateway_number' => 'USED-1']);
        $this->post("/admin/orders/{$order->number}/approve", ['number' => 'GW-9'])->assertForbidden();
        $this->actingAs(User::factory()->role(UserRole::Admin)->create(['name' => 'Boss']));

        $this->post("/admin/orders/{$order->number}/approve", ['number' => ''])->assertSessionHasErrors('number');
        $this->post("/admin/orders/{$order->number}/approve", ['number' => 'USED-1'])->assertSessionHasErrors('number');
        $this->post("/admin/orders/{$order->number}/approve", ['number' => 'GW-9'])->assertSessionHas('success');
        $this->post("/admin/orders/{$order->number}/approve", ['number' => 'GW-9'])->assertNotFound();

        $payment = $order->payment->fresh();
        $this->assertSame([PaymentStatus::Paid, 'GW-9', 'Approved by Boss.'], [$payment->status, $payment->gateway_number, $payment->note]);
        $this->assertSame(1, Subscription::count());
    }

    public function test_payment_is_found_when_the_customer_never_comes_back(): void
    {
        $order = $this->pay()->order;

        $this->artisan('app:check-payments');
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->status);

        $this->travel(4)->minutes();
        $this->artisan('app:check-payments');
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->status);
    }

    public function test_unpaid_order_fails_after_a_day_and_an_admin_can_still_check_it(): void
    {
        $payment = $this->pay(['status_code' => '1']);
        $this->travel(25)->hours();
        $this->artisan('app:check-payments');
        $this->assertSame([PaymentStatus::Failed, PaymentStatus::Failed], [$payment->fresh()->status, $payment->order->fresh()->status]);

        $this->answer['status_code'] = '3';
        $this->actingAs(User::factory()->role(UserRole::Admin)->create())
            ->post("/admin/orders/{$payment->order->number}/check")->assertSessionHas('success');

        $this->assertSame(PaymentStatus::Paid, $payment->order->fresh()->status);
        $this->assertSame(1, Subscription::count());
    }

    public function test_new_order_replaces_an_unfinished_one_but_a_late_payment_still_counts(): void
    {
        $first = $this->pay()->order;
        $late = $this->answer;
        $second = $this->pay()->order;
        $this->assertSame([PaymentStatus::Cancelled, PaymentStatus::Pending], [$first->fresh()->status, $second->status]);

        $this->answer = $late;
        $this->get("/payments/return/{$first->number}");

        $this->assertSame(PaymentStatus::Paid, $first->fresh()->status);
    }

    public function test_dgepay_problem_fails_the_order_with_a_clear_message(): void
    {
        $this->page = 'https://evil.example.com/pay';

        $this->from('/checkout/basic')->post('/checkout/basic', ['total' => 200, 'gateway' => 'dgepay'])->assertRedirect('/checkout/basic')->assertSessionHas('error');

        $this->assertSame(PaymentStatus::Failed, Order::sole()->status);
    }

    public function test_nothing_is_sold_while_the_gateway_is_off(): void
    {
        DgepaySetting::query()->update(['is_active' => false]);

        $this->post('/checkout/basic', ['total' => 200, 'gateway' => 'dgepay'])->assertSessionHasErrors('gateway');
        $this->get('/checkout/basic')->assertInertia(fn (AssertableInertia $page) => $page->where('gateways', []));

        $this->assertSame(0, Order::count());
        Http::assertNothingSent();
    }

    public function test_orders_of_others_do_not_exist_for_a_customer(): void
    {
        $order = $this->pay()->order;
        $this->actingAs(User::factory()->create());

        $this->get("/user/orders/{$order->number}")->assertNotFound();
        $this->post("/user/orders/{$order->number}/check")->assertNotFound();
        $this->get('/user/orders')->assertInertia(fn (AssertableInertia $page) => $page->has('orders.data', 0));
        $this->get("/admin/orders/{$order->number}")->assertForbidden();
        $this->get('/admin/subscriptions')->assertForbidden();
        $this->get('/admin/coupons')->assertForbidden();
    }
}
