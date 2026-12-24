{!! $title !!}

@foreach ($lines as $line)
{!! $line !!}

@endforeach
@if ($buttonUrl)
{!! $buttonText !!}: {!! $buttonUrl !!}

@endif
@if ($code)
Code: {!! $code !!}

@endif
@if ($foot)
{!! $foot !!}

@endif
{!! setting('site_name') !!}
