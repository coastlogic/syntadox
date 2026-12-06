@extends('syntadox::auth.layout', [
    'brandBadge' => __('syntadox::ui.password.reset_title'),
])

@section('title', __('syntadox::ui.password.reset_title'))

@section('content')
    <form
        method="post"
        action="{{ route('syntadox.password.update') }}"
        class="docs-login-card"
    >
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <h1>{{ __('syntadox::ui.password.reset_title') }}</h1>
        <p>{{ __('syntadox::ui.password.reset_intro') }}</p>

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
                value="{{ old('email', $email) }}"
                required
                autocomplete="username"
            >
        </label>

        <label class="docs-login-field">
            <span>{{ __('syntadox::ui.password.new') }}</span>
            <input
                id="password"
                type="password"
                name="password"
                required
                autofocus
                autocomplete="new-password"
            >
        </label>

        <label class="docs-login-field">
            <span>{{ __('syntadox::ui.password.confirm') }}</span>
            <input
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                required
                autocomplete="new-password"
            >
        </label>

        <button
            class="docs-header-action docs-header-action-primary docs-login-submit"
            type="submit"
        >
            {{ __('syntadox::ui.password.reset_submit') }}
        </button>
    </form>
@endsection
