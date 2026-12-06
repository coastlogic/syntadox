@extends('syntadox::auth.layout', [
    'brandBadge' => __('syntadox::ui.password.forgot_title'),
])

@section('title', __('syntadox::ui.password.forgot_title'))

@section('content')
    <form
        method="post"
        action="{{ route('syntadox.password.email') }}"
        class="docs-login-card"
    >
        @csrf

        <h1>{{ __('syntadox::ui.password.forgot_title') }}</h1>
        <p>{{ __('syntadox::ui.password.forgot_intro') }}</p>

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

        <button
            class="docs-header-action docs-header-action-primary docs-login-submit"
            type="submit"
        >
            {{ __('syntadox::ui.password.send_link') }}
        </button>

        <p class="docs-login-nav">
            <a class="docs-login-link" href="{{ route('syntadox.login') }}">
                {{ __('syntadox::ui.password.back_to_login') }}
            </a>
        </p>
    </form>
@endsection
