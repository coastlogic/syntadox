@php
    $favicon = trim((string) config('syntadox.branding.favicon', ''));
@endphp
@if($favicon !== '')
    <link rel="icon" href="{{ $favicon }}" type="image/svg+xml" sizes="any">
    <link rel="shortcut icon" href="{{ $favicon }}">
@endif
