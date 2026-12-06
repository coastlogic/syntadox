@extends('syntadox::auth.layout', [
    'brandHref' => route('syntadox.install'),
    'brandBadge' => __('syntadox::ui.install.badge'),
])

@section('title', __('syntadox::ui.install.title'))

@php
    $value = fn (string $key) => old($key, $defaults[$key] ?? '');
@endphp

@section('content')
    <form
        method="post"
        action="{{ route('syntadox.install.store') }}"
        class="docs-login-card docs-install-card docs-install-form"
    >
        @csrf

        <h1>{{ __('syntadox::ui.install.title') }}</h1>
        <p>{{ __('syntadox::ui.install.intro') }}</p>

        @if($errors->any())
            <div class="docs-login-error" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <fieldset class="docs-install-section">
            <legend>{{ __('syntadox::ui.install.database') }}</legend>
            <p class="docs-install-hint">{{ __('syntadox::ui.install.database_hint') }}</p>

            <label class="docs-login-field">
                <span>{{ __('syntadox::ui.install.database_driver') }}</span>
                <select name="database_driver" required>
                    <option value="mysql" @selected($value('database_driver') === 'mysql')>MySQL</option>
                    <option value="pgsql" @selected($value('database_driver') === 'pgsql')>PostgreSQL</option>
                    <option value="sqlite" @selected($value('database_driver') === 'sqlite')>SQLite</option>
                </select>
            </label>

            <div class="docs-install-database-server">
                <div class="docs-install-grid">
                    <label class="docs-login-field">
                        <span>{{ __('syntadox::ui.install.database_host') }}</span>
                        <input
                            type="text"
                            name="database_host"
                            value="{{ $value('database_host') }}"
                            autocomplete="off"
                        >
                    </label>

                    <label class="docs-login-field">
                        <span>{{ __('syntadox::ui.install.database_port') }}</span>
                        <input
                            type="number"
                            name="database_port"
                            value="{{ $value('database_port') }}"
                            min="1"
                            max="65535"
                            autocomplete="off"
                        >
                    </label>
                </div>

                <label class="docs-login-field">
                    <span>{{ __('syntadox::ui.install.database_username') }}</span>
                    <input
                        type="text"
                        name="database_username"
                        value="{{ $value('database_username') }}"
                        autocomplete="off"
                    >
                </label>

                <label class="docs-login-field">
                    <span>{{ __('syntadox::ui.install.database_password') }}</span>
                    <input
                        type="password"
                        name="database_password"
                        value="{{ old('database_password') }}"
                        autocomplete="new-password"
                    >
                </label>
            </div>

            <label class="docs-login-field">
                <span>{{ __('syntadox::ui.install.database_name') }}</span>
                <input
                    type="text"
                    name="database_name"
                    value="{{ $value('database_name') }}"
                    required
                    autocomplete="off"
                >
            </label>
        </fieldset>

        <fieldset class="docs-install-section">
            <legend>{{ __('syntadox::ui.install.mail') }}</legend>
            <p class="docs-install-hint">{{ __('syntadox::ui.install.mail_hint') }}</p>

            <label class="docs-login-field">
                <span>{{ __('syntadox::ui.install.mail_mailer') }}</span>
                <select name="mail_mailer" required>
                    <option value="log" @selected($value('mail_mailer') === 'log')>
                        {{ __('syntadox::ui.install.mail_log') }}
                    </option>
                    <option value="smtp" @selected($value('mail_mailer') === 'smtp')>
                        SMTP
                    </option>
                </select>
            </label>

            <div class="docs-install-smtp">
                <label class="docs-login-field">
                    <span>{{ __('syntadox::ui.install.mail_host') }}</span>
                    <input
                        type="text"
                        name="mail_host"
                        value="{{ $value('mail_host') }}"
                        autocomplete="off"
                    >
                </label>

                <div class="docs-install-grid">
                    <label class="docs-login-field">
                        <span>{{ __('syntadox::ui.install.mail_port') }}</span>
                        <input
                            type="number"
                            name="mail_port"
                            value="{{ $value('mail_port') }}"
                            min="1"
                            max="65535"
                            autocomplete="off"
                        >
                    </label>

                    <label class="docs-login-field">
                        <span>{{ __('syntadox::ui.install.mail_encryption') }}</span>
                        <select name="mail_encryption">
                            <option value="tls" @selected($value('mail_encryption') === 'tls')>TLS</option>
                            <option value="ssl" @selected($value('mail_encryption') === 'ssl')>SSL</option>
                            <option value="" @selected($value('mail_encryption') === '')>
                                {{ __('syntadox::ui.install.mail_encryption_none') }}
                            </option>
                        </select>
                    </label>
                </div>

                <label class="docs-login-field">
                    <span>{{ __('syntadox::ui.install.mail_username') }}</span>
                    <input
                        type="text"
                        name="mail_username"
                        value="{{ $value('mail_username') }}"
                        autocomplete="off"
                    >
                </label>

                <label class="docs-login-field">
                    <span>{{ __('syntadox::ui.install.mail_password') }}</span>
                    <input
                        type="password"
                        name="mail_password"
                        value="{{ old('mail_password') }}"
                        autocomplete="new-password"
                    >
                </label>

                <label class="docs-login-field">
                    <span>{{ __('syntadox::ui.install.mail_from_address') }}</span>
                    <input
                        type="email"
                        name="mail_from_address"
                        value="{{ $value('mail_from_address') }}"
                        autocomplete="off"
                    >
                </label>

                <label class="docs-login-field">
                    <span>{{ __('syntadox::ui.install.mail_from_name') }}</span>
                    <input
                        type="text"
                        name="mail_from_name"
                        value="{{ $value('mail_from_name') }}"
                        autocomplete="off"
                    >
                </label>
            </div>
        </fieldset>

        <fieldset class="docs-install-section">
            <legend>{{ __('syntadox::ui.install.auth') }}</legend>
            <p class="docs-install-hint">{{ __('syntadox::ui.install.auth_hint') }}</p>

            <input type="hidden" name="package_auth" value="0">

            <label class="docs-login-remember docs-install-check">
                <input
                    type="checkbox"
                    name="package_auth"
                    value="1"
                    @checked((string) $value('package_auth') === '1')
                >
                <span>{{ __('syntadox::ui.install.package_auth') }}</span>
            </label>
        </fieldset>

        <fieldset class="docs-install-section">
            <legend>{{ __('syntadox::ui.install.administrator') }}</legend>
            <p class="docs-install-hint">{{ __('syntadox::ui.install.administrator_hint') }}</p>

            <label class="docs-login-field">
                <span>{{ __('syntadox::ui.install.user_name') }}</span>
                <input
                    type="text"
                    name="user_name"
                    value="{{ $value('user_name') }}"
                    required
                    autocomplete="name"
                >
            </label>

            <label class="docs-login-field">
                <span>{{ __('syntadox::ui.login.email') }}</span>
                <input
                    type="email"
                    name="user_email"
                    value="{{ $value('user_email') }}"
                    required
                    autocomplete="username"
                >
            </label>

            <label class="docs-login-field">
                <span>{{ __('syntadox::ui.password.new') }}</span>
                <input
                    type="password"
                    name="user_password"
                    required
                    autocomplete="new-password"
                >
            </label>

            <label class="docs-login-field">
                <span>{{ __('syntadox::ui.password.confirm') }}</span>
                <input
                    type="password"
                    name="user_password_confirmation"
                    required
                    autocomplete="new-password"
                >
            </label>
        </fieldset>

        <fieldset class="docs-install-section">
            <legend>{{ __('syntadox::ui.install.legal') }}</legend>
            <p class="docs-install-hint">{{ __('syntadox::ui.install.legal_hint') }}</p>

            <label class="docs-login-field">
                <span>{{ __('syntadox::ui.install.imprint_url') }}</span>
                <input
                    type="url"
                    name="imprint_url"
                    value="{{ $value('imprint_url') }}"
                    maxlength="2048"
                    placeholder="https://"
                    autocomplete="url"
                >
            </label>

            <label class="docs-login-field">
                <span>{{ __('syntadox::ui.install.privacy_url') }}</span>
                <input
                    type="url"
                    name="privacy_url"
                    value="{{ $value('privacy_url') }}"
                    maxlength="2048"
                    placeholder="https://"
                    autocomplete="url"
                >
            </label>
        </fieldset>

        <button
            class="docs-header-action docs-header-action-primary docs-login-submit"
            type="submit"
        >
            {{ __('syntadox::ui.install.submit') }}
        </button>
    </form>
@endsection
