{!! $heading !!}

Ticket: {!! $number !!}
Subject: {!! $ticketSubject !!}
Status: {!! $statusLabel !!}
From: {!! $sender !!}
Date: {!! $sentAt !!}
@if ($body !== null)

{!! $body !!}
@endif

View ticket: {!! $url !!}

{!! config('app.name') !!}
Unsubscribe from news and offers: unsubscribe-url-placeholder
