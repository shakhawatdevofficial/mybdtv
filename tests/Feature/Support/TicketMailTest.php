<?php

namespace Tests\Feature\Support;

use App\Mail\SupportTicketMail;
use App\Models\SupportTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_has_a_table_and_escapes_what_a_user_wrote(): void
    {
        config(['mail.default' => 'array']);
        $ticket = SupportTicket::factory()->create(['subject' => '<b>Bold</b> [click](https://evil.test)']);

        $mail = new SupportTicketMail(ticket: $ticket, heading: 'New ticket', from: 'Rahim (User)', url: 'https://mybdtv.test/admin/support-tickets/1', message: '<script>alert(1)</script> [win](https://evil.test)');

        $mail->assertSeeInHtml('<table', false);
        $mail->assertSeeInHtml('View ticket');
        $mail->assertSeeInHtml('Rahim (User)');
        $mail->assertDontSeeInHtml('<script>', false);
        $mail->assertDontSeeInHtml('<b>Bold</b>', false);
        $mail->assertDontSeeInHtml('href="https://evil.test"', false);
        $mail->assertSeeInText('https://mybdtv.test/admin/support-tickets/1');
    }
}
