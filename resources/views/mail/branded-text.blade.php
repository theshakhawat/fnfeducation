{{-- Plain text, never shown as HTML, so nothing is escaped. --}}
@if ($greeting)
{!! $greeting !!}

@endif
@foreach ($introLines as $line)
{!! $line !!}

@endforeach
@foreach ($tables as $table)
{!! $table['title'] !!}
@foreach ($table['rows'] as $label => $value)
- {!! $label !!}: {!! $value['text'] !!}
@endforeach

@endforeach
@if ($quote)
{!! $quote['title'] !!}
{!! $quote['text'] !!}

@endif
@isset($actionText)
{!! $actionText !!}: {!! $actionUrl !!}

@endisset
@foreach ($outroLines as $line)
{!! $line !!}

@endforeach
@if ($salutation)
{!! $salutation !!}

@endif
--
{!! $siteName !!}
{!! $contact['address'] !!}
{!! $contact['phone'] !!} | {!! $contact['email'] !!}
