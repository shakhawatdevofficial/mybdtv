{{-- Names are written by users. They stay on one line inside an HTML block, so Markdown never reads them. --}}
<x-mail::message>
# {{ $heading }}

{{ $intro }}

<table class="details" width="100%" cellpadding="0" cellspacing="0">
@foreach ($rows as $label => $value)
<tr><th>{{ $label }}</th><td>@if ($label === 'Total paid')<strong>{{ $value }}</strong>@else{{ Str::squish($value) }}@endif</td></tr>
@endforeach
</table>

<x-mail::button :url="$url">
View order
</x-mail::button>

</x-mail::message>
