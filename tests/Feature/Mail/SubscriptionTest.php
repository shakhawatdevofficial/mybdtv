<?php

namespace Tests\Feature\Mail;

use App\Enums\SubscriberStatus;
use App\Enums\UserRole;
use App\Mail\ConfirmSubscriptionMail;
use App\Models\Subscriber;
use App\Models\User;
use App\Support\SubscriptionLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_is_subscribed_only_after_confirming_by_email(): void
    {
        Mail::fake();

        $this->post('/subscribe', ['email' => 'Viewer@Example.com'])->assertSessionHas('success');

        $subscriber = Subscriber::query()->sole();
        $this->assertSame('viewer@example.com', $subscriber->email);
        $this->assertSame(SubscriberStatus::Pending, $subscriber->status);
        Mail::assertQueued(ConfirmSubscriptionMail::class, 'viewer@example.com');

        $link = SubscriptionLink::confirm('viewer@example.com');
        $this->get($link)->assertInertia(fn (AssertableInertia $page) => $page->component('subscription')->where('isDone', false));
        $this->assertFalse($subscriber->fresh()->isActive());

        $this->post($link)->assertRedirect();
        $this->assertTrue($subscriber->fresh()->isActive());
    }

    public function test_active_subscriber_gets_the_same_answer_but_no_second_email(): void
    {
        Mail::fake();
        Subscriber::factory()->create(['email' => 'viewer@example.com']);

        $this->post('/subscribe', ['email' => 'viewer@example.com'])->assertSessionHas('success');

        Mail::assertNothingQueued();
        $this->assertTrue(Subscriber::query()->sole()->isActive());
    }

    public function test_one_address_cannot_be_flooded_with_confirmation_emails(): void
    {
        Mail::fake();

        foreach (range(1, 4) as $attempt) {
            $this->post('/subscribe', ['email' => 'viewer@example.com']);
        }

        Mail::assertQueuedCount(3);
    }

    public function test_unsubscribe_link_works_without_signing_in(): void
    {
        $subscriber = Subscriber::factory()->create();
        $link = SubscriptionLink::unsubscribe($subscriber->email);

        $this->get($link)->assertOk();
        $this->assertTrue($subscriber->fresh()->isActive());

        $this->post($link)->assertRedirect();
        $this->assertSame(SubscriberStatus::Unsubscribed, $subscriber->fresh()->status);
    }

    public function test_unsubscribe_button_of_mail_apps_works(): void
    {
        $subscriber = Subscriber::factory()->create();

        $this->post(SubscriptionLink::unsubscribe($subscriber->email), ['List-Unsubscribe' => 'One-Click'])->assertNoContent();

        $this->assertSame(SubscriberStatus::Unsubscribed, $subscriber->fresh()->status);
    }

    public function test_link_cannot_be_changed_to_another_address(): void
    {
        $victim = Subscriber::factory()->create(['email' => 'victim@example.com']);
        $forged = str_replace('attacker', 'victim', SubscriptionLink::unsubscribe('attacker@example.com'));

        $this->get($forged)->assertForbidden();
        $this->post($forged)->assertForbidden();
        $this->post(str_replace('unsubscribe', 'subscribe/confirm', SubscriptionLink::unsubscribe('victim@example.com')))->assertForbidden();

        $this->assertTrue($victim->fresh()->isActive());
    }

    public function test_other_roles_cannot_see_or_delete_subscribers(): void
    {
        $subscriber = Subscriber::factory()->create();
        $this->actingAs(User::factory()->role(UserRole::Reseller)->create());

        $this->get('/admin/subscribers')->assertForbidden();
        $this->delete("/admin/subscribers/{$subscriber->id}")->assertForbidden();
    }

    public function test_admin_can_filter_and_delete_subscribers(): void
    {
        $subscriber = Subscriber::factory()->create(['email' => 'rahim@example.com']);
        Subscriber::factory()->status(SubscriberStatus::Unsubscribed)->create(['email' => 'karim@example.com']);
        $this->actingAs(User::factory()->role(UserRole::Admin)->create());

        $this->get('/admin/subscribers?status=active&search=rah')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('subscribers.data', 1)
            ->where('subscribers.data.0.email', 'rahim@example.com')
            ->where('subscribers.meta.total', 1));
        $this->delete("/admin/subscribers/{$subscriber->id}");

        $this->assertModelMissing($subscriber);
    }
}
