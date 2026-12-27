<?php

namespace Tests\Feature\Support;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Mail\SupportTicketMail;
use App\Models\MailSetting;
use App\Models\SupportImage;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();
        MailSetting::factory()->create();
        $this->admin = User::factory()->role(UserRole::Admin)->create();
    }

    /**
     * @return array<string, array{UserRole}>
     */
    public static function customerRoles(): array
    {
        return ['reseller' => [UserRole::Reseller], 'isp' => [UserRole::Isp], 'user' => [UserRole::User]];
    }

    #[DataProvider('customerRoles')]
    public function test_customer_opens_a_ticket_with_several_images(UserRole $role): void
    {
        $customer = User::factory()->role($role)->create();

        $response = $this->actingAs($customer)->post('/support', [
            'subject' => 'No sound', 'body' => 'NTV has no sound.', 'images' => [$this->image(), $this->image()],
        ]);

        $ticket = SupportTicket::sole();
        $response->assertSessionHasNoErrors()->assertRedirect("/support/{$ticket->id}");
        $this->assertSame([$customer->id, TicketStatus::Open], [$ticket->user_id, $ticket->status]);
        $this->assertCount(2, SupportImage::all());
        Storage::disk('local')->assertExists(SupportImage::pluck('path')->all());
        $this->get("/support/{$ticket->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('support/show')->has('messages.0.images', 2)->missing('ticket.user'));
    }

    public function test_admin_cannot_open_a_ticket(): void
    {
        $this->actingAs($this->admin)->post('/support', ['subject' => 'Hello', 'body' => 'Hello'])->assertForbidden();
        $this->get('/support')->assertForbidden();
    }

    public function test_only_active_admins_hear_about_a_new_ticket_and_a_reply(): void
    {
        $inactiveAdmin = User::factory()->role(UserRole::Admin)->create(['is_active' => false]);
        $customer = User::factory()->create();

        $this->actingAs($customer)->post('/support', ['subject' => 'No sound', 'body' => 'Help']);
        $ticket = SupportTicket::sole();
        $this->post("/support/{$ticket->id}/replies", ['body' => 'Still no sound']);

        $this->assertSame([2, 0, 0], [
            $this->admin->notifications()->count(), $inactiveAdmin->notifications()->count(), $customer->notifications()->count(),
        ]);
        Mail::assertQueued(SupportTicketMail::class, 2);
        Mail::assertQueued(SupportTicketMail::class, fn (SupportTicketMail $mail) => $mail->hasTo($this->admin->email));
    }

    public function test_tickets_work_before_the_mail_settings_are_saved(): void
    {
        MailSetting::query()->delete();

        $this->actingAs(User::factory()->create())->post('/support', ['subject' => 'No sound', 'body' => 'Help'])->assertRedirect();

        $this->assertSame(1, $this->admin->notifications()->count());
        Mail::assertNothingQueued();
    }

    public function test_admin_reply_answers_the_ticket_and_reaches_its_owner(): void
    {
        $ticket = SupportTicket::factory()->create();

        $this->actingAs($this->admin)
            ->post("/admin/support-tickets/{$ticket->id}/replies", ['body' => 'Please restart the box.', 'images' => [$this->image()]])
            ->assertSessionHasNoErrors();

        $this->assertSame(TicketStatus::Answered, $ticket->fresh()->status);
        $this->assertSame(1, $ticket->user->notifications()->count());
        Mail::assertQueued(SupportTicketMail::class, fn (SupportTicketMail $mail) => $mail->hasTo($ticket->user->email));
        Mail::assertQueuedCount(1);
    }

    public function test_reply_of_the_owner_opens_an_answered_ticket_again(): void
    {
        $ticket = SupportTicket::factory()->status(TicketStatus::Answered)->create();

        $this->actingAs($ticket->user)->post("/support/{$ticket->id}/replies", ['body' => 'It did not help.']);

        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
    }

    public function test_only_closing_a_ticket_also_sends_an_email(): void
    {
        $ticket = SupportTicket::factory()->create();
        $this->actingAs($this->admin);

        $this->patch("/admin/support-tickets/{$ticket->id}/status", ['status' => 'processing'])->assertSessionHasNoErrors();
        Mail::assertNothingQueued();

        $this->patch("/admin/support-tickets/{$ticket->id}/status", ['status' => 'closed']);
        $this->patch("/admin/support-tickets/{$ticket->id}/status", ['status' => 'closed']);
        Mail::assertQueuedCount(1);
        $this->assertSame(2, $ticket->user->notifications()->count());
        $this->patch("/admin/support-tickets/{$ticket->id}/status", ['status' => 'lost'])->assertSessionHasErrors('status');
    }

    public function test_nobody_can_reply_to_a_closed_ticket(): void
    {
        $ticket = SupportTicket::factory()->status(TicketStatus::Closed)->create();

        $this->actingAs($ticket->user)->post("/support/{$ticket->id}/replies", ['body' => 'Hello?'])->assertSessionHas('error');
        $this->actingAs($this->admin)->post("/admin/support-tickets/{$ticket->id}/replies", ['body' => 'Hello'])->assertSessionHas('error');

        $this->assertSame([0, TicketStatus::Closed], [SupportMessage::count(), $ticket->fresh()->status]);
    }

    public function test_tickets_of_others_do_not_exist_for_a_customer(): void
    {
        $image = $this->ticketWithImage();
        $ticket = $image->message->ticket;

        $this->actingAs(User::factory()->create());

        $this->get("/support/{$ticket->id}")->assertNotFound();
        $this->post("/support/{$ticket->id}/replies", ['body' => 'Hi'])->assertNotFound();
        $this->get(route('support-images.show', $image))->assertNotFound();
        $this->get('/support')->assertInertia(fn (AssertableInertia $page) => $page->has('tickets.data', 0));
        $this->get("/admin/support-tickets/{$ticket->id}")->assertForbidden();
        $this->patch("/admin/support-tickets/{$ticket->id}/status", ['status' => 'closed'])->assertForbidden();
        $this->delete("/admin/support-tickets/{$ticket->id}")->assertForbidden();
    }

    public function test_only_the_owner_and_admins_see_a_screenshot(): void
    {
        $image = $this->ticketWithImage();

        $this->get(route('support-images.show', $image))->assertRedirect('/login');
        foreach ([$image->message->ticket->user, $this->admin] as $viewer) {
            $response = $this->actingAs($viewer)->get(route('support-images.show', $image))->assertOk()->assertHeader('Content-Type', 'image/webp');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
    }

    public function test_too_many_or_false_images_are_refused(): void
    {
        $this->actingAs(User::factory()->create());
        $details = ['subject' => 'No sound', 'body' => 'Help'];

        $this->post('/support', [...$details, 'images' => array_fill(0, 6, $this->image())])->assertSessionHasErrors('images');
        $this->post('/support', [...$details, 'images' => [UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo 1;')]])
            ->assertSessionHasErrors();

        $this->assertSame(0, SupportTicket::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_deleting_a_ticket_or_its_owner_removes_the_screenshots(): void
    {
        $first = $this->ticketWithImage();
        $second = $this->ticketWithImage();
        $this->actingAs($this->admin);

        $this->delete("/admin/support-tickets/{$first->message->support_ticket_id}")->assertRedirect('/admin/support-tickets');
        Storage::disk('local')->assertMissing($first->path)->assertExists($second->path);

        $this->delete("/admin/users/{$second->message->ticket->user_id}")->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($second->path);
        $this->assertSame([0, 0], [SupportTicket::count(), SupportImage::count()]);
    }

    public function test_admin_list_shows_waiting_tickets_first_and_can_be_filtered(): void
    {
        $answered = SupportTicket::factory()->status(TicketStatus::Answered)->create(['last_message_at' => now()]);
        $open = SupportTicket::factory()->for(User::factory()->role(UserRole::Isp))->create(['subject' => 'Bill 50% wrong', 'last_message_at' => now()->subDay()]);
        $this->actingAs($this->admin);

        $this->assertListed([$open->id, $answered->id], '');
        $this->assertListed([$answered->id], '?status=answered');
        $this->assertListed([$open->id], '?role=isp');
        $this->assertListed([$open->id], '?search=50%25');
        $this->assertListed([$answered->id], '?search='.urlencode($answered->user->email));
    }

    public function test_a_customer_cannot_flood_the_admins(): void
    {
        $this->actingAs(User::factory()->create());

        for ($i = 0; $i < 6; $i++) {
            $this->post('/support', ['subject' => 'Spam', 'body' => 'Spam']);
        }

        $this->assertSame(5, SupportTicket::count());
    }

    /**
     * @param  list<int>  $ids
     */
    private function assertListed(array $ids, string $query): void
    {
        $this->get("/admin/support-tickets{$query}")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('tickets.data', fn ($tickets) => $tickets->pluck('id')->all() === $ids));
    }

    private function image(): UploadedFile
    {
        return UploadedFile::fake()->image('screen.png', 60, 40);
    }

    private function ticketWithImage(): SupportImage
    {
        Storage::disk('local')->put($path = SupportImage::DIRECTORY.'/'.fake()->uuid().'.webp', 'picture');

        return SupportMessage::factory()->create()->images()->create(['path' => $path]);
    }
}
