@extends('syntadox::auth.layout')

@section('title', __('syntadox::ui.login.title'))

@section('content')
    <form
        method="post"
        action="{{ route('syntadox.login.submit') }}"
        class="docs-login-card"
    >
        @csrf

        <h1>{{ __('syntadox::ui.login.title') }}</h1>
        <p>{{ __('syntadox::ui.login.intro') }}</p>

        @if(session('status'))
            <div class="docs-login-success" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="docs-login-error" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <label class="docs-login-field">
            <span>{{ __('syntadox::ui.login.email') }}</span>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="username"
            >
        </label>

        <label class="docs-login-field">
            <span>{{ __('syntadox::ui.login.password') }}</span>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="current-password"
            >
        </label>

        <div class="docs-login-row">
            <label class="docs-login-remember">
                <input type="checkbox" name="remember" value="1">
                <span>{{ __('syntadox::ui.login.remember') }}</span>
            </label>

            @if(app(\Syntadox\Docs\Services\DocumentationAuth::class)->sendsPasswordResetEmail())
                <a class="docs-login-link" href="{{ route('syntadox.password.request') }}">
                    {{ __('syntadox::ui.password.forgot') }}
                </a>
            @endif
        </div>

        <button
            class="docs-header-action docs-header-action-primary docs-login-submit"
            type="submit"
        >
            {{ __('syntadox::ui.login.submit') }}
        </button>
    </form>
@endsection
