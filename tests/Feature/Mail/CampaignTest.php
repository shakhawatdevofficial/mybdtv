<?php

namespace Tests\Feature\Mail;

use App\Enums\SubscriberStatus;
use App\Enums\UserRole;
use App\Jobs\QueueCampaign;
use App\Jobs\SendCampaignMail;
use App\Mail\CampaignMail;
use App\Models\Campaign;
use App\Models\MailSetting;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CampaignTest extends TestCase
{
    use RefreshDatabase;

    private const array DETAILS = ['subject' => 'Eid offer', 'body' => 'Half price.', 'button_label' => '', 'button_url' => ''];

    private function signInAs(UserRole $role): User
    {
        $user = User::factory()->role($role)->create();
        $this->actingAs($user);

        return $user;
    }

    public function test_campaign_reaches_only_active_subscribers(): void
    {
        Mail::fake();
        MailSetting::factory()->create();
        $active = Subscriber::factory()->count(2)->create();
        $pending = Subscriber::factory()->status(SubscriberStatus::Pending)->create();
        $left = Subscriber::factory()->status(SubscriberStatus::Unsubscribed)->create();
        $this->signInAs(UserRole::Admin);

        $this->post('/admin/campaigns', self::DETAILS)->assertSessionHas('success');

        foreach ($active as $subscriber) {
            Mail::assertSent(CampaignMail::class, $subscriber->email);
        }
        Mail::assertNotSent(CampaignMail::class, $pending->email);
        Mail::assertNotSent(CampaignMail::class, $left->email);
        $campaign = Campaign::query()->sole();
        $this->assertSame([2, 2, 0], [$campaign->recipients_count, $campaign->sent_count, $campaign->failed_count]);
    }

    public function test_request_only_queues_the_campaign(): void
    {
        Queue::fake();
        MailSetting::factory()->create();
        Subscriber::factory()->create();
        $this->signInAs(UserRole::Admin);

        $this->post('/admin/campaigns', self::DETAILS);

        Queue::assertPushed(QueueCampaign::class, 1);
        Queue::assertNotPushed(SendCampaignMail::class);
    }

    public function test_emails_are_spread_out_over_time(): void
    {
        Queue::fake();
        config(['mail.campaign_emails_per_minute' => 30]);
        Subscriber::factory()->count(3)->create();

        (new QueueCampaign(Campaign::factory()->create()))->handle();

        $this->assertSame([0, 2, 4], Queue::pushed(SendCampaignMail::class)->pluck('delay')->all());
    }

    public function test_subscriber_who_leaves_while_the_email_waits_does_not_get_it(): void
    {
        Mail::fake();
        $campaign = Campaign::factory()->create(['recipients_count' => 1]);
        $subscriber = Subscriber::factory()->create();
        $job = new SendCampaignMail($campaign, $subscriber);
        $subscriber->update(['status' => SubscriberStatus::Unsubscribed]);

        $job->handle();

        Mail::assertNothingSent();
        $this->assertSame(0, $campaign->fresh()->recipients_count);
    }

    public function test_campaign_needs_subscribers_and_valid_details(): void
    {
        MailSetting::factory()->create();
        $this->signInAs(UserRole::Admin);

        $this->post('/admin/campaigns', self::DETAILS)->assertSessionHas('error');
        $this->post('/admin/campaigns', [...self::DETAILS, 'button_label' => 'Go', 'button_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('button_url');

        $this->assertDatabaseCount('campaigns', 0);
    }

    public function test_preview_goes_only_to_the_admin(): void
    {
        Mail::fake();
        Subscriber::factory()->create();
        $admin = $this->signInAs(UserRole::Admin);

        $this->post('/admin/campaigns/preview', self::DETAILS)->assertSessionHas('success');

        Mail::assertQueuedCount(1);
        Mail::assertQueued(CampaignMail::class, $admin->email);
    }

    public function test_other_roles_cannot_use_email_marketing(): void
    {
        $subscriber = Subscriber::factory()->create();
        $this->signInAs(UserRole::Reseller);

        $this->get('/admin/campaigns')->assertForbidden();
        $this->post('/admin/campaigns', self::DETAILS)->assertForbidden();
        $this->get('/admin/subscribers')->assertForbidden();
        $this->delete("/admin/subscribers/{$subscriber->id}")->assertForbidden();
    }

    public function test_admin_can_filter_and_delete_subscribers(): void
    {
        $subscriber = Subscriber::factory()->create(['email' => 'rahim@example.com']);
        Subscriber::factory()->status(SubscriberStatus::Unsubscribed)->create(['email' => 'karim@example.com']);
        $this->signInAs(UserRole::Admin);

        $this->get('/admin/subscribers?status=active&search=rah')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('subscribers.data', 1)
            ->where('subscribers.data.0.email', 'rahim@example.com')
            ->where('subscribers.meta.total', 1));
        $this->delete("/admin/subscribers/{$subscriber->id}");

        $this->assertModelMissing($subscriber);
    }
}
