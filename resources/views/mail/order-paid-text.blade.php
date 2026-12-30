{!! $heading !!}

{!! $intro !!}

@foreach ($rows as $label => $value)
{!! $label !!}: {!! $value !!}
@endforeach

View order: {!! $url !!}

{!! config('app.name') !!}
Unsubscribe from news and offers: unsubscribe-url-placeholder
