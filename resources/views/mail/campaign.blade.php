<x-mail::message>
# {{ $heading }}

@foreach ($paragraphs as $paragraph)
{!! nl2br(e($paragraph)) !!}

@endforeach
@if ($buttonUrl)
<x-mail::button :url="$buttonUrl">
{{ $buttonLabel }}
</x-mail::button>
@endif
</x-mail::message>
