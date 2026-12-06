<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('syntadox::ui.editor') }}</title>
    <link rel="stylesheet" href="{{ route('syntadox.assets.css', ['asset' => 'docs.css']) }}">
    <link rel="stylesheet" href="{{ route('syntadox.assets.css', ['asset' => 'admin.css']) }}">
    @include('syntadox::partials.favicon')
    @include('syntadox::partials.branding-variables')
</head>
<body
    class="docs-access-body"
    @if($openDialog)
        data-docs-access-dialog="{{ $openDialog }}"
    @endif
>
<header
    class="docs-header"
    data-docs-sticky-header
    role="banner"
>
    @include('syntadox::partials.brand', [
        'brandHref' => route('syntadox.editor.index'),
        'brandBadge' => __('syntadox::ui.editor'),
    ])

    <div class="docs-header-right">
        @if($canManageUsers)
            <a
                class="docs-header-action docs-header-action-secondary"
                href="{{ route('syntadox.users.index') }}"
            >
                {{ __('syntadox::ui.users') }}
            </a>
        @endif

        @include('syntadox::partials.account-actions')
    </div>
</header>

@include('syntadox::partials.header-menus-script')
@include('syntadox::partials.sticky-header-script')

<main class="docs-access-main">
    <div class="docs-access-intro">
        <h1>{{ __('syntadox::ui.start_title') }}</h1>
        <p>{{ __('syntadox::ui.start_intro') }}</p>
    </div>

    @if(session('docs_page_saved'))
        <div class="docs-saved">{{ session('docs_page_saved') }}</div>
    @endif

    @if($errors->any())
        <div class="docs-notice">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <section class="docs-access-panel">
        <div class="docs-access-panel-head">
            <div>
                <h2>{{ __('syntadox::ui.empty_database') }}</h2>
                <p>{{ __('syntadox::ui.empty_database_hint') }}</p>
            </div>

            @if($canEdit)
                <button
                    class="docs-header-action docs-header-action-primary"
                    type="button"
                    data-docs-open-dialog="docs-new-project-dialog"
                >
                    {{ __('syntadox::ui.create_project') }}
                </button>
            @endif
        </div>

        <div class="docs-access-empty">
            {{ __('syntadox::ui.create_first_project') }}
        </div>
    </section>
</main>

@if($canEdit)
    @include('syntadox::editor.new-project-dialog')
@endif

<script>
    (() => {
        const openId = document.body.getAttribute('data-docs-access-dialog');

        if (openId) {
            document.getElementById(openId)?.showModal();
        }

        document.querySelectorAll('.docs-dialog').forEach((dialog) => {
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) {
                    dialog.close();
                }
            });
        });
    })();
</script>
</body>
</html>
