{{-- The message is written by a user. It stays on one line inside an HTML block, so Markdown never reads it. --}}
<x-mail::message>
# {{ $heading }}

<table class="details" width="100%" cellpadding="0" cellspacing="0">
<tr><th>Ticket</th><td><strong>{{ $number }}</strong></td></tr>
<tr><th>Subject</th><td>{{ Str::squish($ticketSubject) }}</td></tr>
<tr><th>Status</th><td><span class="badge badge-{{ $status }}">{{ $statusLabel }}</span></td></tr>
<tr><th>From</th><td>{{ Str::squish($sender) }}</td></tr>
<tr><th>Date</th><td>{{ $sentAt }}</td></tr>
@if ($body !== null)
<tr><td colspan="2" class="details-message"><strong>Message</strong><br>{!! preg_replace('/\R/', '<br>', e($body)) !!}</td></tr>
@endif
</table>

<x-mail::button :url="$url">
View ticket
</x-mail::button>

@if ($status === 'closed')
Do you still need help? Open a new ticket and we will look into it.
@else
Please reply on the ticket page. Replies to this email are not read.
@endif
</x-mail::message>
