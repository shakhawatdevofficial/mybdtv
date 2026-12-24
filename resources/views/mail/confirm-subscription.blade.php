<x-mail::message>
# Confirm your subscription

You asked to get news and offers from {{ config('app.name') }}. Confirm your email address and we will keep you posted.

<x-mail::button :url="$url">
Confirm subscription
</x-mail::button>

If this was not you, ignore this email and nothing will be sent.
</x-mail::message>
