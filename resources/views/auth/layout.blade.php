<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') – {{ config('syntadox.branding.name', 'Documentation') }}</title>
    <link rel="stylesheet" href="{{ route('syntadox.assets.css', ['asset' => 'docs.css']) }}">
    @include('syntadox::partials.favicon')
    @include('syntadox::partials.branding-variables')
</head>
<body class="docs-login-body">
<header
    class="docs-header"
    data-docs-sticky-header
    role="banner"
>
    @include('syntadox::partials.brand', [
        'brandHref' => $brandHref ?? route('syntadox.index'),
        'brandBadge' => $brandBadge ?? __('syntadox::ui.login.badge'),
    ])
</header>

<main class="docs-login-main">
    @yield('content')
</main>

<footer class="docs-login-legal">
    @include('syntadox::partials.legal-links')
</footer>
</body>
</html>
