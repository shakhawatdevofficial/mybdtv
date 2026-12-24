<?php

namespace Tests\Feature\Mail;

use App\Mail\CampaignMail;
use App\Mail\ConfirmSubscriptionMail;
use App\Mail\TestMail;
use App\Models\Campaign;
use App\Models\MailSetting;
use App\Models\User;
use App\Notifications\ResetPasswordLink;
use App\Support\DatabaseMailTransport;
use App\Support\SubscriptionLink;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class OutgoingMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.default' => 'array', 'mail.from' => ['address' => 'info@example.com', 'name' => 'MyBDTV']]);
    }

    private function lastSentEmail(): Email
    {
        return Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
    }

    private function assertBranded(Email $email, string $recipient): void
    {
        $link = SubscriptionLink::unsubscribe($recipient);
        $this->assertStringContainsString('cid:mybdtv-logo', $email->getHtmlBody());
        $this->assertCount(1, $email->getAttachments());
        $this->assertStringContainsString('href="'.e($link).'"', $email->getHtmlBody());
        $this->assertStringContainsString($link, $email->getTextBody());
        $this->assertStringNotContainsString('unsubscribe-url-placeholder', $email->getHtmlBody().$email->getTextBody());
    }

    public function test_every_mail_class_is_sent_through_the_queue(): void
    {
        $files = File::files(app_path('Mail'));

        $this->assertNotEmpty($files);
        foreach ($files as $file) {
            $this->assertTrue(is_subclass_of('App\\Mail\\'.$file->getBasename('.php'), ShouldQueue::class), $file->getBasename());
        }
        $this->assertTrue(is_subclass_of(ResetPasswordLink::class, ShouldQueue::class));
        $this->assertTrue(is_subclass_of(ResetPasswordLink::class, ShouldBeEncrypted::class));
    }

    public function test_password_reset_email_is_branded_and_has_an_unsubscribe_link(): void
    {
        $user = User::factory()->create();

        $user->sendPasswordResetNotification('secret-token');

        $this->assertBranded($this->lastSentEmail(), $user->email);
        $this->assertStringContainsString('/reset-password/secret-token', $this->lastSentEmail()->getHtmlBody());
    }

    public function test_test_and_confirmation_emails_are_branded(): void
    {
        foreach ([new TestMail, new ConfirmSubscriptionMail('viewer@example.com')] as $mail) {
            Mail::to('viewer@example.com')->sendNow($mail);
            $this->assertBranded($this->lastSentEmail(), 'viewer@example.com');
        }
    }

    public function test_campaign_email_escapes_html_and_offers_one_click_unsubscribe(): void
    {
        $campaign = Campaign::factory()->make([
            'subject' => 'Eid offer',
            'body' => "Line one\nLine two\n\n<script>alert(1)</script>",
            'button_label' => 'See offer',
            'button_url' => 'https://example.com/offer?a=1&b=2',
        ]);

        Mail::to('viewer@example.com')->sendNow(new CampaignMail($campaign, 'viewer@example.com'));

        $email = $this->lastSentEmail();
        $this->assertBranded($email, 'viewer@example.com');
        $this->assertMatchesRegularExpression('/Line one<br\s*\/?>\s*Line two/', $email->getHtmlBody());
        $this->assertStringNotContainsString('<script>', $email->getHtmlBody());
        $this->assertStringContainsString('https://example.com/offer?a=1&amp;b=2', $email->getHtmlBody());
        $this->assertSame('<'.SubscriptionLink::unsubscribe('viewer@example.com').'>', $email->getHeaders()->get('List-Unsubscribe')->getBodyAsString());
        $this->assertSame('List-Unsubscribe=One-Click', $email->getHeaders()->get('List-Unsubscribe-Post')->getBodyAsString());
    }

    public function test_running_worker_uses_newly_saved_settings(): void
    {
        config(['mail.default' => 'database']);
        $setting = MailSetting::factory()->create(['host' => 'old.example.com']);
        $this->assertSame('smtps://old.example.com', (string) Mail::mailer()->getSymfonyTransport());

        $this->travel(5)->seconds();
        $setting->update(['host' => 'new.example.com']);
        DatabaseMailTransport::forgetWhenSettingsChanged();

        $this->assertSame('smtps://new.example.com', (string) Mail::mailer()->getSymfonyTransport());
    }
}
