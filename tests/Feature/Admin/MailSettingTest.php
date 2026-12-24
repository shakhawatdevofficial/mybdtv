<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Jobs\SendTestMail;
use App\Mail\TestMail;
use App\Models\MailSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Tests\TestCase;

class MailSettingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function details(array $overrides = []): array
    {
        return [
            'host' => 'smtp.example.com',
            'port' => 465,
            'encryption' => 'ssl',
            'username' => 'info@example.com',
            'password' => 'smtp-secret',
            'from_address' => 'info@example.com',
            'from_name' => 'MyBDTV',
            ...$overrides,
        ];
    }

    private function signInAsAdmin(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Admin)->create());
    }

    public function test_admin_can_save_settings_with_an_encrypted_password(): void
    {
        $this->signInAsAdmin();

        $this->put('/admin/mail-settings', $this->details())->assertSessionHasNoErrors();
        $this->put('/admin/mail-settings', $this->details(['port' => 587, 'encryption' => 'starttls']))->assertSessionHasNoErrors();

        $setting = MailSetting::query()->sole();
        $this->assertSame(587, $setting->port);
        $this->assertSame('smtp-secret', $setting->password);
        $this->assertStringNotContainsString('smtp-secret', DB::table('mail_settings')->value('password'));
    }

    public function test_password_is_never_sent_to_the_browser(): void
    {
        MailSetting::factory()->create();
        $this->signInAsAdmin();

        $this->get('/admin/mail-settings')
            ->assertDontSee('smtp-secret')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('admin/mail-settings')
                ->where('setting.host', 'smtp.example.com')
                ->missing('setting.password'));
    }

    public function test_empty_password_keeps_the_saved_one(): void
    {
        MailSetting::factory()->create();
        $this->signInAsAdmin();

        $this->put('/admin/mail-settings', $this->details(['password' => '', 'from_name' => 'Support']))->assertSessionHasNoErrors();

        $setting = MailSetting::query()->sole();
        $this->assertSame('Support', $setting->from_name);
        $this->assertSame('smtp-secret', $setting->password);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidDetails(): array
    {
        return [
            'new host without the password' => [['host' => 'evil.example.com', 'password' => ''], 'password'],
            'new username without the password' => [['username' => 'other', 'password' => ''], 'password'],
            'host with a path' => [['host' => 'https://smtp.example.com/'], 'host'],
            'port out of range' => [['port' => 70000], 'port'],
            'no encryption' => [['encryption' => 'none'], 'encryption'],
            'invalid sender' => [['from_address' => 'info'], 'from_address'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidDetails')]
    public function test_invalid_details_are_refused(array $overrides, string $field): void
    {
        $setting = MailSetting::factory()->create();
        $this->signInAsAdmin();

        $this->put('/admin/mail-settings', $this->details($overrides))->assertSessionHasErrors($field);

        $this->assertEquals($setting->fresh()->getAttributes(), MailSetting::query()->sole()->getAttributes());
        $this->assertSame('smtp.example.com', $setting->fresh()->host);
    }

    public function test_other_roles_cannot_open_or_change_the_settings(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Reseller)->create());

        $this->get('/admin/mail-settings')->assertForbidden();
        $this->put('/admin/mail-settings', $this->details())->assertForbidden();
        $this->post('/admin/mail-settings/test', ['recipient' => 'a@example.com'])->assertForbidden();

        $this->assertDatabaseCount('mail_settings', 0);
    }

    public function test_email_uses_the_saved_account(): void
    {
        MailSetting::factory()->create(['host' => 'saved.example.com', 'from_address' => 'saved@example.com']);

        $transport = Mail::mailer()->getSymfonyTransport();

        $this->assertInstanceOf(EsmtpTransport::class, $transport);
        $this->assertSame('smtps://saved.example.com', (string) $transport);
        $this->assertSame('info@example.com', $transport->getUsername());
        $this->assertSame('smtp-secret', $transport->getPassword());
        $this->assertTrue($transport->isTlsRequired());
        $this->assertSame('saved@example.com', config('mail.from.address'));
    }

    public function test_admin_can_send_a_test_email(): void
    {
        Mail::fake();
        MailSetting::factory()->create();
        $this->signInAsAdmin();

        $this->post('/admin/mail-settings/test', ['recipient' => 'me@example.com'])->assertSessionHasNoErrors();

        Mail::assertSent(TestMail::class, 'me@example.com');
        $this->get('/admin/mail-settings')->assertInertia(fn (AssertableInertia $page) => $page->where('lastTest.status', 'sent'));
    }

    public function test_failed_test_email_shows_the_reason(): void
    {
        MailSetting::factory()->create(['host' => '127.0.0.1', 'port' => 1]);
        $this->signInAsAdmin();

        // The sync queue used in tests throws again after the job has recorded its failure.
        $this->withoutExceptionHandling();
        rescue(fn () => $this->post('/admin/mail-settings/test', ['recipient' => 'me@example.com']), report: false);
        $this->withExceptionHandling();

        $this->get('/admin/mail-settings')
            ->assertDontSee('smtp-secret')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('lastTest.status', 'failed')
                ->where('lastTest.reason', fn (string $reason): bool => str_contains($reason, '127.0.0.1')));
    }

    public function test_test_email_is_sent_in_the_background(): void
    {
        Queue::fake();
        MailSetting::factory()->create();
        $this->signInAsAdmin();

        $this->post('/admin/mail-settings/test', ['recipient' => 'me@example.com']);

        Queue::assertPushed(SendTestMail::class, 1);
        $this->get('/admin/mail-settings')->assertInertia(fn (AssertableInertia $page) => $page->where('lastTest.status', 'queued'));
    }

    public function test_test_email_needs_saved_settings(): void
    {
        $this->signInAsAdmin();

        $this->post('/admin/mail-settings/test', ['recipient' => 'me@example.com'])->assertSessionHas('error');
    }
}
