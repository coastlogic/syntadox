@php
    $docsAuth = app(\Syntadox\Docs\Services\DocumentationAuth::class);
@endphp

@if($docsAuth->enabled() && auth()->check())
    @if($docsAuth->allowsPasswordSelfService())
        <a
            class="docs-header-action docs-header-action-secondary"
            href="{{ route('syntadox.account.password.edit') }}"
        >
            {{ __('syntadox::ui.password.change') }}
        </a>
    @endif

    <form
        method="post"
        action="{{ route('syntadox.logout') }}"
        class="docs-header-form"
    >
        @csrf
        <button
            class="docs-header-action docs-header-action-secondary"
            type="submit"
        >
            {{ __('syntadox::ui.log_out') }}
        </button>
    </form>
@endif
