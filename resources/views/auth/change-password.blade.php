@extends('syntadox::auth.layout', [
    'brandHref' => app(\Syntadox\Docs\Services\DocumentationAuth::class)->afterLoginUrl(),
    'brandBadge' => __('syntadox::ui.password.change'),
])

@section('title', __('syntadox::ui.password.change'))

@section('content')
    <form
        method="post"
        action="{{ route('syntadox.account.password.update') }}"
        class="docs-login-card"
    >
        @csrf
        @method('PUT')

        <h1>{{ __('syntadox::ui.password.change') }}</h1>
        <p>{{ __('syntadox::ui.password.change_intro') }}</p>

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
            <span>{{ __('syntadox::ui.password.current') }}</span>
            <input
                id="current_password"
                type="password"
                name="current_password"
                required
                autofocus
                autocomplete="current-password"
            >
        </label>

        <label class="docs-login-field">
            <span>{{ __('syntadox::ui.password.new') }}</span>
            <input
                id="password"
                type="password"
                name="password"
                required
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
            {{ __('syntadox::ui.password.change_submit') }}
        </button>

        <p class="docs-login-nav">
            <a
                class="docs-login-link"
                href="{{ app(\Syntadox\Docs\Services\DocumentationAuth::class)->afterLoginUrl() }}"
            >
                {{ __('syntadox::ui.password.back_to_editor') }}
            </a>
        </p>
    </form>
@endsection
