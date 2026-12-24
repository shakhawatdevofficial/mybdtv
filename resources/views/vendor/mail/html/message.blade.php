<x-mail::layout>
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="config('app.url')" />
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
**{{ config('app.name') }}** - Live TV, sports and entertainment

Wakil Tower (8th Floor), Ta-131, Gulshan-Badda Link Road, Gulshan-1, Dhaka-1212

© {{ date('Y') }} {{ config('app.name') }}. All rights reserved.

<a href="unsubscribe-url-placeholder" class="unsubscribe">Unsubscribe</a> from news and offers
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
