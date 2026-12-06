<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('syntadox::ui.editor') }} – {{ $product->name }}</title>
    <link rel="stylesheet" href="{{ route('syntadox.assets.css', ['asset' => 'docs.css']) }}">
    <link rel="stylesheet" href="{{ route('syntadox.assets.css', ['asset' => 'admin.css']) }}">
    @include('syntadox::partials.favicon')
    @include('syntadox::partials.branding-variables')
    @if(config('syntadox.editor.driver', 'easymde') === 'easymde')
        <link rel="stylesheet" href="{{ config('syntadox.editor.easymde.css_url') }}">
    @endif
    @if(config('syntadox.code.highlight.enabled', true))
        <link rel="stylesheet" href="{{ config('syntadox.code.highlight.css_url') }}">
    @endif
</head>
<body>
@include(config(
    'syntadox.views.editor_header',
    'syntadox::editor.header'
))

@include('syntadox::partials.header-menus-script')
@include('syntadox::partials.sticky-header-script')

<div class="docs-admin-layout">
    <aside
        class="docs-admin-sidebar"
        data-docs-nav-scroll-key="syntadox-nav-scroll:{{ $area->slug }}:{{ $product->slug }}:{{ $version->slug }}:{{ $locale }}"
    >
        <div class="docs-sidebar-heading">
            <strong>{{ __('syntadox::ui.pages') }}</strong>
        </div>

        @include('syntadox::editor._navigation', ['items' => $navigation])
    </aside>

    <main class="docs-admin-main">
        @if(session('docs_saved'))
            <div class="docs-saved">{{ __('syntadox::ui.draft_saved') }}</div>
        @endif

        @if(session('docs_page_saved'))
            <div class="docs-saved">{{ session('docs_page_saved') }}</div>
        @endif

        @if(session('docs_published'))
            <div class="docs-saved">{{ __('syntadox::ui.published_successfully') }}</div>
        @endif

        @if(session('docs_draft_discarded'))
            <div class="docs-saved">{{ __('syntadox::ui.draft_discarded') }}</div>
        @endif

        @if($errors->any())
            <div class="docs-notice">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @if($translation)
            <div class="docs-editor-state">
                <div>
                    @if($editorState === 'new_draft')
                        <strong>{{ __('syntadox::ui.new_draft') }}</strong>
                        <span>{{ __('syntadox::ui.new_draft_hint') }}</span>
                    @elseif($editorState === 'continuing_draft')
                        <strong>{{ __('syntadox::ui.continuing_draft') }}</strong>
                        <span>{{ __('syntadox::ui.continuing_draft_hint') }}</span>
                    @else
                        <strong>{{ __('syntadox::ui.editing_published') }}</strong>
                        <span>{{ __('syntadox::ui.editing_published_hint') }}</span>
                    @endif
                </div>

                @if($lastEditorLog)
                    <div class="docs-editor-last-change">
                        {{ __('syntadox::ui.last_edited_by') }}
                        <strong>{{ $lastEditorLog->user_name ?? __('syntadox::ui.unknown_user') }}</strong>
                        · {{ $lastEditorLog->created_at?->diffForHumans() }}
                        · {{ str_replace('_', ' ', $lastEditorLog->action) }}
                    </div>
                @endif
            </div>

            @if(config('syntadox.logging.level', 'actions') !== 'off' && $editorHistory->isNotEmpty())
                <details class="docs-editor-history">
                    <summary>
                        {{ __('syntadox::ui.history') }}
                        <span>{{ $editorHistory->count() }}</span>
                    </summary>

                    <div class="docs-editor-history-list">
                        @foreach($editorHistory as $log)
                            <div class="docs-editor-history-item">
                                <strong>{{ ucfirst(str_replace('_', ' ', $log->action)) }}</strong>
                                <span>
                                    {{ $log->user_name ?? __('syntadox::ui.unknown_user') }}
                                    · {{ $log->created_at?->format('Y-m-d H:i') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif
        @endif

        @if(!$page->is_listed)
            <div class="docs-hidden-notice">
                {{ __('syntadox::ui.page_hidden_notice') }}
            </div>
        @endif

        @if(!$version->is_public)
            <div class="docs-hidden-notice">
                {{ __('syntadox::ui.version_private_notice') }}
            </div>
        @endif

        @if(!$translation)
            <div class="docs-notice">
                <strong>{{ __('syntadox::ui.translation_missing', ['language' => config('syntadox.locales')[$locale] ?? strtoupper($locale)]) }}</strong>
                @if($fallback)
                    {{ __('syntadox::ui.fallback_in_use', ['locale' => strtoupper($fallback->locale)]) }}
                @endif

                <form method="post" action="{{ route('syntadox.editor.translation.create', [$area->slug, $product->slug, $version->slug, $locale, $page->key]) }}" style="margin-top: 12px;">
                    @csrf
                    <button class="primary" type="submit">{{ __('syntadox::ui.create_translation') }}</button>
                </form>
            </div>
        @else
            <form
                method="post"
                action="{{ route('syntadox.editor.update', [$area->slug, $product->slug, $version->slug, $locale, $page->key]) }}"
                data-docs-editor-content-form
            >
                @csrf
                @method('PUT')

                <div class="docs-actions docs-actions-top">
                    <button class="primary" type="submit">{{ __('syntadox::ui.save_draft') }}</button>

                    @if($canEdit)
                        <button
                            class="docs-publish-button"
                            type="submit"
                            data-publish-button
                            formaction="{{ route('syntadox.editor.publish', [$area->slug, $product->slug, $version->slug, $locale, $page->key]) }}"
                        >
                            {{ __('syntadox::ui.publish') }}
                        </button>
                    @endif

                    @if($translation->draft_content !== null || $translation->draft_title !== null)
                        <button
                            class="docs-button danger"
                            type="submit"
                            form="docs-discard-draft-form"
                            formnovalidate
                        >
                            {{ __('syntadox::ui.discard_draft') }}
                        </button>
                    @endif


                    @if($translation->draft_content !== null || $translation->draft_title !== null)
                        <span class="docs-editor-status draft">{{ __('syntadox::ui.draft') }}</span>
                    @elseif($translation->content !== null)
                        <span class="docs-editor-status published">{{ __('syntadox::ui.published') }}</span>
                    @else
                        <span class="docs-editor-status draft">{{ __('syntadox::ui.not_published') }}</span>
                    @endif

                    <span class="docs-unsaved-indicator" data-unsaved-indicator hidden>
                        {{ __('syntadox::ui.unsaved_changes') }}
                    </span>

                    <span>{{ __('syntadox::ui.editing', ['locale' => strtoupper($locale)]) }}</span>
                </div>

                <div class="docs-editor-head">
                    <input name="title" value="{{ old('title', $translation->draft_title ?? $translation->title) }}" required maxlength="255" data-preview-title>
                </div>

                <div class="docs-editor-source">
                    <textarea class="docs-editor" name="content" spellcheck="false" data-preview-content>{{ old('content', $translation->draft_content ?? $translation->content) }}</textarea>
                </div>

            </form>

            @if($translation->draft_content !== null || $translation->draft_title !== null)
                <form
                    id="docs-discard-draft-form"
                    method="post"
                    action="{{ route('syntadox.editor.draft.discard', [$area->slug, $product->slug, $version->slug, $locale, $page->key]) }}"
                    hidden
                >
                    @csrf
                </form>
            @endif
        @endif
    </main>
</div>

@include('syntadox::partials.nav-scroll-script')

@if(!empty($canEdit))
<dialog id="docs-new-version-dialog" class="docs-dialog">
    <form method="post" action="{{ route('syntadox.editor.versions.store', [$area->slug, $product->slug, $locale]) }}" class="docs-dialog-form">
        @csrf

        <div class="docs-dialog-head">
            <div>
                <h2>{{ __('syntadox::ui.new_version_title') }}</h2>
                <p>{{ __('syntadox::ui.new_version_hint') }}</p>
            </div>
            <button type="button" class="docs-dialog-close" onclick="this.closest('dialog').close()">×</button>
        </div>

        <div class="docs-dialog-body">
            <input type="hidden" name="open_page_key" value="{{ $page->key }}">

            <label>
                {{ __('syntadox::ui.version_name') }}
                <input name="name" required maxlength="255" placeholder="{{ __('syntadox::ui.placeholder_version_example') }}">
            </label>

            <label>
                {{ __('syntadox::ui.version_slug') }}
                <input name="slug" maxlength="255" placeholder="{{ __('syntadox::ui.placeholder_generated_name') }}">
            </label>

            <label>
                {{ __('syntadox::ui.copy_pages_from') }}
                <select name="copy_from_version_id" data-copy-from-version>
                    @foreach($versions as $item)
                        <option value="{{ $item->id }}" @selected($item->id === $version->id)>
                            {{ $item->name }}{{ $item->id === $version->id ? ' ('.__('syntadox::ui.current').')' : '' }}
                        </option>
                    @endforeach
                    <option value="">{{ __('syntadox::ui.start_empty') }}</option>
                </select>
            </label>

            <p class="docs-dialog-hint" data-copy-from-hint>
                {{ __('syntadox::ui.copy_hint') }}
            </p>

            <div data-empty-version-fields hidden>
                <label>
                    {{ __('syntadox::ui.first_page_title') }}
                    <input name="page_title" value="{{ __('syntadox::ui.default_page_title') }}" maxlength="255">
                </label>
            </div>

            <label class="docs-dialog-check">
                <input type="checkbox" name="is_current" value="1">
                {{ __('syntadox::ui.make_current_version') }}
            </label>

            <label class="docs-dialog-check">
                <input type="checkbox" name="is_public" value="1">
                {{ __('syntadox::ui.public_version') }}
            </label>
        </div>

        <div class="docs-dialog-actions">
            <button type="button" class="docs-button" onclick="this.closest('dialog').close()">{{ __('syntadox::ui.cancel') }}</button>
            <button class="primary" type="submit">{{ __('syntadox::ui.create_version') }}</button>
        </div>
    </form>
</dialog>
@endif

<dialog id="docs-move-page-dialog" class="docs-dialog">
    <form method="post" action="{{ route('syntadox.editor.pages.structure.update', [$area->slug, $product->slug, $version->slug, $locale, $page->key]) }}" class="docs-dialog-form">
        @csrf
        @method('PUT')

        <div class="docs-dialog-head">
            <div>
                <h2>{{ __('syntadox::ui.move_page_title') }}</h2>
                <p>{{ __('syntadox::ui.move_page_hint', ['title' => $translation?->title ?? $fallback?->title ?? $page->key]) }}</p>
            </div>
            <button type="button" class="docs-dialog-close" onclick="this.closest('dialog').close()">×</button>
        </div>

        <div class="docs-dialog-body">
            <label>
                {{ __('syntadox::ui.parent') }}
                <select name="parent_id" data-page-parent-select data-current-page="{{ $page->id }}">
                    <option value="">{{ __('syntadox::ui.top_level') }}</option>
                    @foreach($pageOptions as $option)
                        @if($option['page']->id !== $page->id)
                            <option
                                value="{{ $option['page']->id }}"
                                @selected($page->parent_id === $option['page']->id)
                            >
                                {{ str_repeat('— ', $option['depth']) }}{{ $option['title'] }}
                            </option>
                        @endif
                    @endforeach
                </select>
            </label>

            <label>
                {{ __('syntadox::ui.position') }}
                <select
                    name="position"
                    data-page-position-select
                    data-current-position="{{ max(1, $page->sort_order) }}"
                    required
                ></select>
            </label>
        </div>

        <div class="docs-dialog-actions">
            <button type="button" class="docs-button" onclick="this.closest('dialog').close()">{{ __('syntadox::ui.cancel') }}</button>
            <button class="primary" type="submit">{{ __('syntadox::ui.move_page') }}</button>
        </div>
    </form>
</dialog>

<dialog id="docs-page-key-dialog" class="docs-dialog">
    <form
        method="post"
        action="{{ route('syntadox.editor.pages.key.update', [$area->slug, $product->slug, $version->slug, $locale, $page->key]) }}"
        class="docs-dialog-form"
        data-confirm-message="{{ __('syntadox::ui.page_key_confirm') }}"
    >
        @csrf
        @method('PUT')

        <div class="docs-dialog-head">
            <div>
                <h2>{{ __('syntadox::ui.page_url_title') }}</h2>
                <p>{{ __('syntadox::ui.page_url_hint') }}</p>
            </div>
            <button type="button" class="docs-dialog-close" onclick="this.closest('dialog').close()">×</button>
        </div>

        <div class="docs-dialog-body">
            <label>
                {{ __('syntadox::ui.page_key') }}
                <input
                    name="key"
                    value="{{ $page->key }}"
                    required
                    maxlength="255"
                    pattern="[A-Za-z0-9_-]+"
                >
            </label>

            <div class="docs-url-warning">
                {{ __('syntadox::ui.page_key_warning') }}
            </div>
        </div>

        <div class="docs-dialog-actions">
            <button type="button" class="docs-button" onclick="this.closest('dialog').close()">{{ __('syntadox::ui.cancel') }}</button>
            <button class="primary" type="submit">{{ __('syntadox::ui.change_url_key_submit') }}</button>
        </div>
    </form>
</dialog>

@if(!empty($canEdit))
<dialog id="docs-structure-settings-dialog" class="docs-dialog docs-dialog-wide">
    <div class="docs-dialog-form">
        <div class="docs-dialog-head">
            <div>
                <h2>{{ __('syntadox::ui.rename_structure_title') }}</h2>
                <p>{{ __('syntadox::ui.rename_structure_hint') }}</p>
            </div>
            <button type="button" class="docs-dialog-close" onclick="this.closest('dialog').close()">×</button>
        </div>

        <div class="docs-dialog-body docs-structure-settings-grid">
            <form
                method="post"
                action="{{ route('syntadox.editor.products.update', [$area->slug, $product->slug, $locale]) }}"
                class="docs-settings-panel"
        data-confirm-message="{{ __('syntadox::ui.product_slug_confirm') }}"
            >
                @csrf
                @method('PUT')

                <h3>{{ __('syntadox::ui.product') }}</h3>

                <label>
                    {{ __('syntadox::ui.product_name') }}
                    <input name="name" value="{{ $product->name }}" required maxlength="255">
                </label>

                <label>
                    {{ __('syntadox::ui.product_slug') }}
                    <input
                        name="slug"
                        value="{{ $product->slug }}"
                        required
                        maxlength="255"
                        pattern="[A-Za-z0-9_-]+"
                    >
                </label>

                <div class="docs-url-warning">
                    {{ __('syntadox::ui.product_slug_warning') }}
                </div>

                <button class="primary" type="submit">{{ __('syntadox::ui.save_product') }}</button>
            </form>

            <form
                method="post"
                action="{{ route('syntadox.editor.versions.update', [$area->slug, $product->slug, $version->slug, $locale]) }}"
                class="docs-settings-panel"
        data-confirm-message="{{ __('syntadox::ui.version_slug_confirm') }}"
            >
                @csrf
                @method('PUT')

                <h3>{{ __('syntadox::ui.version') }}</h3>

                <label>
                    {{ __('syntadox::ui.version_name') }}
                    <input name="name" value="{{ $version->name }}" required maxlength="255">
                </label>

                <label>
                    {{ __('syntadox::ui.version_slug') }}
                    <input
                        name="slug"
                        value="{{ $version->slug }}"
                        required
                        maxlength="255"
                        pattern="[A-Za-z0-9._-]+"
                    >
                </label>

                <label class="docs-dialog-check">
                    <input type="checkbox" name="is_current" value="1" @checked($version->is_current)>
                    {{ __('syntadox::ui.current_version') }}
                </label>

                <label class="docs-dialog-check">
                    <input type="checkbox" name="is_public" value="1" @checked($version->is_public)>
                    {{ __('syntadox::ui.public_version') }}
                </label>

                <div class="docs-url-warning">
                    {{ __('syntadox::ui.version_slug_warning') }}
                </div>

                <button class="primary" type="submit">{{ __('syntadox::ui.save_version') }}</button>
            </form>
        </div>

        <div class="docs-dialog-actions">
            <button type="button" class="docs-button" onclick="this.closest('dialog').close()">{{ __('syntadox::ui.close') }}</button>
        </div>
    </div>
</dialog>
@endif

<dialog id="docs-new-page-dialog" class="docs-dialog">
    <form method="post" action="{{ route('syntadox.editor.pages.store', [$area->slug, $product->slug, $version->slug, $locale]) }}" class="docs-dialog-form">
        @csrf

        <div class="docs-dialog-head">
            <div>
                <h2>{{ __('syntadox::ui.new_page_title') }}</h2>
                <p>{{ __('syntadox::ui.new_page_hint', ['context' => $area->name.' / '.$product->name.' / '.$version->name]) }}</p>
            </div>

            <button
                type="button"
                class="docs-dialog-close"
                aria-label="{{ __('syntadox::ui.close') }}"
                onclick="document.getElementById('docs-new-page-dialog').close()"
            >
                ×
            </button>
        </div>

        <div class="docs-dialog-body">
            <label>
                {{ __('syntadox::ui.title') }}
                <input name="title" required maxlength="255" autofocus>
            </label>

            <label>
                {{ __('syntadox::ui.parent') }}
                <select name="parent_id" data-page-parent-select data-current-page="">
                    <option value="">{{ __('syntadox::ui.top_level') }}</option>
                    @foreach($pageOptions as $option)
                        <option value="{{ $option['page']->id }}">
                            {{ str_repeat('— ', $option['depth']) }}{{ $option['title'] }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label>
                {{ __('syntadox::ui.position') }}
                <select name="position" data-page-position-select>
                    <option value="">{{ __('syntadox::ui.at_the_end') }}</option>
                </select>
            </label>
        </div>

        <div class="docs-dialog-actions">
            <button
                type="button"
                class="docs-button"
                onclick="document.getElementById('docs-new-page-dialog').close()"
            >
                {{ __('syntadox::ui.cancel') }}
            </button>

            <button class="primary" type="submit">{{ __('syntadox::ui.create_page') }}</button>
        </div>
    </form>
</dialog>


<script type="application/json" id="docs-page-structure-data">
{!! json_encode(
    collect($pageOptions)->map(fn ($option) => [
        'id' => $option['page']->id,
        'parent_id' => $option['page']->parent_id,
        'sort_order' => $option['page']->sort_order,
        'title' => $option['title'],
    ])->values(),
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
) !!}
</script>

@php
    $previewRenderUrl = route('syntadox.editor.preview.render', [
        $area->slug,
        $product->slug,
        $version->slug,
        $locale,
        $page->key,
    ]);


    $viewModeUrl = route('syntadox.editor.view-mode.update');

    $imageUploadUrl = route('syntadox.editor.images.store', [
        $area->slug,
        $product->slug,
        $version->slug,
        $locale,
        $page->key,
    ]);

    $imageDiscardUrl = route('syntadox.editor.images.discard', [
        $area->slug,
        $product->slug,
        $version->slug,
        $locale,
        $page->key,
    ]);
@endphp

@if(config('syntadox.code.highlight.enabled', true))
<script src="{{ config('syntadox.code.highlight.js_url') }}"></script>
@endif

@if(config('syntadox.editor.driver', 'easymde') === 'easymde')

@php
    $internalLinkOptions = collect($pageOptions)
        ->map(function ($option) {
            return [
                'title' => $option['title'],
                'key' => $option['page']->key,
                'depth' => $option['depth'],
                'url' => './'.$option['page']->key,
            ];
        })
        ->values();
@endphp
<script id="docs-internal-links-data" type="application/json">
@php
    echo json_encode(
        $internalLinkOptions,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
    );
@endphp
</script>

<dialog id="docs-internal-link-dialog" class="docs-dialog docs-tool-dialog">
    <div class="docs-dialog-head">
        <div>
            <h2>{{ __('syntadox::ui.link_docs_page') }}</h2>
            <p>{{ __('syntadox::ui.link_docs_page_hint') }}</p>
        </div>
        <button type="button" data-close-dialog>×</button>
    </div>
    <div class="docs-dialog-body">
        <label>
            {{ __('syntadox::ui.search') }}
            <input type="search" data-internal-link-search autocomplete="off">
        </label>
        <div class="docs-internal-link-results" data-internal-link-results></div>
    </div>
</dialog>

<dialog id="docs-find-replace-dialog" class="docs-dialog docs-tool-dialog">
    <div class="docs-dialog-head">
        <div>
            <h2>{{ __('syntadox::ui.find_replace') }}</h2>
            <p>{{ __('syntadox::ui.find_replace_hint') }}</p>
        </div>
        <button type="button" data-close-dialog>×</button>
    </div>
    <div class="docs-dialog-body docs-find-replace-body">
        <label>
            {{ __('syntadox::ui.find') }}
            <input type="text" data-find-text autocomplete="off">
        </label>
        <label>
            {{ __('syntadox::ui.replace_with') }}
            <input type="text" data-replace-text autocomplete="off">
        </label>
        <div class="docs-dialog-actions">
            <button class="docs-button" type="button" data-find-next>{{ __('syntadox::ui.find_next') }}</button>
            <button class="docs-button" type="button" data-replace-one>{{ __('syntadox::ui.replace') }}</button>
            <button class="docs-button" type="button" data-replace-all>{{ __('syntadox::ui.replace_all') }}</button>
        </div>
    </div>
</dialog>

<dialog id="docs-confirm-dialog" class="docs-dialog docs-tool-dialog">
    <div class="docs-dialog-head">
        <div>
            <h2>{{ __('syntadox::ui.confirm_action') }}</h2>
            <p data-confirm-text></p>
        </div>
        <button type="button" data-confirm-cancel>×</button>
    </div>
    <div class="docs-dialog-actions docs-confirm-actions">
        <button class="docs-button" type="button" data-confirm-cancel>{{ __('syntadox::ui.cancel') }}</button>
        <button class="docs-button docs-danger-button" type="button" data-confirm-ok>{{ __('syntadox::ui.continue') }}</button>
    </div>
</dialog>

<div class="docs-page-notice" data-page-notice hidden></div>

<script src="{{ config('syntadox.editor.easymde.js_url') }}"></script>
@endif

<script>
    (() => {
        const previewMode = @json($previewMode);
        const previewTitle = document.querySelector('[data-preview-title]');
        const previewContent = document.querySelector('[data-preview-content]');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

        const renderUrl = @json($previewRenderUrl);

        const viewModeUrl = @json($viewModeUrl);
        const imageUploadUrl = @json($imageUploadUrl);
        const imageDiscardUrl = @json($imageDiscardUrl);
        const imagesEnabled = @json((bool) config('syntadox.images.enabled', true));
        const ui = @json(trans('syntadox::ui'));

        const t = (path, replacements = {}) => {
            const message = String(path).split('.').reduce(
                (value, part) => (
                    value && typeof value === 'object' ? value[part] : undefined
                ),
                ui
            );

            if (typeof message !== 'string') {
                return path;
            }

            return Object.entries(replacements).reduce(
                (text, [name, value]) => text.replaceAll(`:${name}`, String(value)),
                message
            );
        };

        let markdownEditor = null;
        let temporaryImageUploads = 0;
        let editorFormSubmitting = false;
        let currentViewMode = @json($editorViewMode);

        const editorDriver = @json(config('syntadox.editor.driver', 'easymde'));
        const previewUpdateMode = @json(config('syntadox.preview.split.update', 'blur'));

        const getEditorContent = () => {
            if (markdownEditor) {
                return markdownEditor.value();
            }

            return previewContent?.value ?? '';
        };

        const wrapSelection = (editor, before, after = before, placeholder = 'text') => {
            const cm = editor.codemirror;
            const selected = cm.getSelection();
            const value = selected || placeholder;

            cm.replaceSelection(`${before}${value}${after}`, 'around');
            cm.focus();
        };

        const prefixSelectedLines = (editor, prefixFactory, stripPattern = null) => {
            const cm = editor.codemirror;
            const from = cm.getCursor('from');
            const to = cm.getCursor('to');

            cm.operation(() => {
                for (let line = from.line; line <= to.line; line += 1) {
                    let content = cm.getLine(line);

                    if (stripPattern) {
                        content = content.replace(stripPattern, '');
                    }

                    const prefix = typeof prefixFactory === 'function'
                        ? prefixFactory(line - from.line)
                        : prefixFactory;

                    cm.replaceRange(
                        `${prefix}${content}`,
                        { line, ch: 0 },
                        { line, ch: cm.getLine(line).length }
                    );
                }
            });

            cm.focus();
        };

        const persistViewMode = async (mode) => {
            const body = new URLSearchParams();
            body.set('_token', csrfToken || '');
            body.set('mode', mode);

            try {
                await fetch(viewModeUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                    },
                    body: body.toString(),
                    keepalive: true,
                });
            } catch (error) {
                console.error('Syntadox could not store editor view mode.', error);
            }
        };

        const updateViewButtons = (editor) => {
            if (!editor) {
                return;
            }

            const container = editor.codemirror
                .getWrapperElement()
                .closest('.EasyMDEContainer');

            if (!container) {
                return;
            }

            const editorButton = container.querySelector('.docs-md-editor');
            const splitButton = container.querySelector('.docs-md-side-by-side');
            const previewButton = container.querySelector('.docs-md-preview');

            const editorActive = currentViewMode === 'editor';
            const splitActive = currentViewMode === 'split';
            const previewActive = currentViewMode === 'preview';

            editorButton?.classList.toggle('active', editorActive);
            splitButton?.classList.toggle('active', splitActive);
            previewButton?.classList.toggle('active', previewActive);

            editorButton?.setAttribute('aria-pressed', editorActive ? 'true' : 'false');
            splitButton?.setAttribute('aria-pressed', splitActive ? 'true' : 'false');
            previewButton?.setAttribute('aria-pressed', previewActive ? 'true' : 'false');

            if (editorButton) {
                editorButton.title = editorActive
                    ? t('js.editor_view_active')
                    : t('toolbar.show_editor');
            }

            if (splitButton) {
                splitButton.title = splitActive
                    ? t('js.split_view_active')
                    : t('toolbar.show_split');
            }

            if (previewButton) {
                previewButton.title = previewActive
                    ? t('js.preview_active')
                    : t('toolbar.show_preview');
            }
        };

        const setEditorView = (editor, persist = true) => {
            currentViewMode = 'editor';

            if (persist) {
                persistViewMode(currentViewMode);
            }

            const container = editor.codemirror
                .getWrapperElement()
                .closest('.EasyMDEContainer');

            if (!container) {
                return;
            }

            container.classList.remove('docs-preview-maximized');

            if (editor.isSideBySideActive()) {
                window.EasyMDE.toggleSideBySide(editor);
            }

            window.setTimeout(() => {
                updateViewButtons(editor);
                editor.codemirror.refresh();
            }, 0);
        };

        const setSplitView = (editor, persist = true) => {
            currentViewMode = 'split';

            if (persist) {
                persistViewMode(currentViewMode);
            }

            const container = editor.codemirror
                .getWrapperElement()
                .closest('.EasyMDEContainer');

            if (!container) {
                return;
            }

            container.classList.remove('docs-preview-maximized');

            if (!editor.isSideBySideActive()) {
                window.EasyMDE.toggleSideBySide(editor);
            }

            window.setTimeout(() => {
                updateViewButtons(editor);
                refreshVisibleEasyMdePreviews();
                editor.codemirror.refresh();
            }, 0);
        };

        const setPreviewView = (editor, persist = true) => {
            currentViewMode = 'preview';

            if (persist) {
                persistViewMode(currentViewMode);
            }

            const container = editor.codemirror
                .getWrapperElement()
                .closest('.EasyMDEContainer');

            if (!container) {
                return;
            }

            if (!editor.isSideBySideActive()) {
                window.EasyMDE.toggleSideBySide(editor);
            }

            container.classList.add('docs-preview-maximized');

            window.setTimeout(() => {
                updateViewButtons(editor);
                refreshVisibleEasyMdePreviews();
                editor.codemirror.refresh();
            }, 0);
        };

        const escapeMarkdownAlt = (value) => String(value || '')
            .replaceAll('[', '\\[')
            .replaceAll(']', '\\]');

        const filenameWithoutExtension = (filename) => String(filename || '')
            .replace(/\.[^.]+$/, '')
            .replace(/[-_]+/g, ' ')
            .trim();

        const showEditorNotice = (
            editor,
            message,
            type = 'error',
        ) => {
            const container = editor.codemirror
                .getWrapperElement()
                .closest('.EasyMDEContainer');

            if (!container) {
                return;
            }

            let notice = container.querySelector('.docs-editor-notice');

            if (!notice) {
                notice = document.createElement('div');
                notice.className = 'docs-editor-notice';
                container.appendChild(notice);
            }

            notice.className = `docs-editor-notice is-${type}`;
            notice.textContent = message;
            notice.hidden = false;

            window.clearTimeout(notice._hideTimer);
            notice._hideTimer = window.setTimeout(() => {
                notice.hidden = true;
            }, 3500);
        };

        const uploadDocumentationImage = async (file) => {
            if (
                !imagesEnabled
                || !file
                || !file.type.startsWith('image/')
                || Number(file.size || 0) <= 0
            ) {
                throw new Error(t('js.clipboard_no_image'));
            }

            const body = new FormData();
            body.append('_token', csrfToken || '');
            body.append('image', file);

            const response = await fetch(imageUploadUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                },
                body,
            });

            if (!response.ok) {
                let message = t('js.image_upload_failed');

                try {
                    const payload = await response.json();
                    message = payload.message || message;
                } catch (error) {
                    // Keep the generic error.
                }

                throw new Error(message);
            }

            const payload = await response.json();

            if (
                !payload
                || typeof payload.url !== 'string'
                || payload.url.trim() === ''
            ) {
                throw new Error(t('js.image_missing_url'));
            }

            temporaryImageUploads++;

            return payload;
        };

        const refreshPreviewAfterImageChange = async () => {
            if (previewMode !== 'split') {
                return;
            }

            /*
             * Image insertion/resizing is visual editing. It must refresh the
             * preview immediately even when normal text preview mode is "blur".
             */
            await refreshPreviewNow();
        };

        const insertImageMarkdown = (
            editor,
            url,
            alt = '',
            width = null,
        ) => {
            const cm = editor.codemirror;
            const suffix = width ? `{width=${width}}` : '';
            const markdown = `![${escapeMarkdownAlt(alt)}](${url})${suffix}`;

            cm.replaceSelection(markdown, 'around');
            cm.save();

            /*
             * Keep the source editor as Markdown only. The visual image lives
             * exclusively in the preview and is refreshed immediately.
             */
            void refreshPreviewAfterImageChange();

            cm.focus();
        };

        const chooseAndUploadImage = (editor) => {
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/jpeg,image/png,image/webp,image/gif';
            input.hidden = true;

            input.addEventListener('change', async () => {
                const file = input.files?.[0];

                if (!file) {
                    input.remove();
                    editor.codemirror.focus();
                    return;
                }

                try {
                    const uploaded = await uploadDocumentationImage(file);
                    const alt = filenameWithoutExtension(
                        uploaded.filename || file.name || 'image'
                    ) || 'image';

                    insertImageMarkdown(
                        editor,
                        uploaded.url,
                        alt
                    );

                    showEditorNotice(
                        editor,
                        t('js.image_inserted'),
                        'success'
                    );
                } catch (error) {
                    showEditorNotice(
                        editor,
                        error.message || t('js.image_upload_failed')
                    );
                } finally {
                    input.remove();
                }
            }, { once: true });

            document.body.appendChild(input);
            input.click();
        };

        const findMarkdownImages = (markdown) => {
            const images = [];
            const pattern =
                /!\[([^\]]*)\]\(([^)]+)\)(?:\{width=(\d+)(%|px)\})?/g;
            let match = null;

            while ((match = pattern.exec(markdown)) !== null) {
                images.push({
                    index: images.length,
                    start: match.index,
                    end: match.index + match[0].length,
                    markdown: match[0],
                    alt: match[1] || '',
                    url: match[2] || '',
                    width: match[3]
                        ? `${match[3]}${match[4]}`
                        : null,
                });
            }

            return images;
        };

        const updateMarkdownImageAttributes = (
            editor,
            imageIndex,
            attributes,
        ) => {
            const cm = editor.codemirror;
            const markdown = cm.getValue();
            const images = findMarkdownImages(markdown);
            const image = images[Number(imageIndex)];

            if (!image) {
                return;
            }

            const alt = attributes.alt ?? image.alt;
            const url = attributes.url ?? image.url;
            const width = attributes.width === undefined
                ? image.width
                : attributes.width;

            const suffix = width ? `{width=${width}}` : '';
            const replacement =
                `![${escapeMarkdownAlt(alt)}](${url})${suffix}`;

            const before = markdown.slice(0, image.start);
            const after = markdown.slice(image.end);
            const cursor = cm.getCursor();

            cm.setValue(before + replacement + after);
            cm.setCursor(cursor);
            cm.save();

            void refreshPreviewAfterImageChange();
        };

        const updateMarkdownImageWidth = (
            editor,
            imageIndex,
            widthPercent,
        ) => {
            const minPercent = Number(
                @json((int) config('syntadox.images.resize.min_percent', 10))
            );
            const maxPercent = Number(
                @json((int) config('syntadox.images.resize.max_percent', 100))
            );

            const width = Math.max(
                minPercent,
                Math.min(maxPercent, Math.round(widthPercent))
            );

            updateMarkdownImageAttributes(
                editor,
                imageIndex,
                {
                    width: width >= 100
                        ? null
                        : `${width}%`,
                }
            );
        };

        const enableDirectPreviewImageResize = (
            editor,
            previewNode,
        ) => {
            if (!previewNode) {
                return;
            }

            previewNode
                .querySelectorAll('.docs-image-editor-frame')
                .forEach((frame) => {
                    const image = frame.querySelector('img.docs-image');

                    if (image) {
                        frame.replaceWith(image);
                    }
                });

            previewNode
                .querySelectorAll('img.docs-image[data-docs-image-index]')
                .forEach((image) => {
                    const frame = document.createElement('span');
                    frame.className = 'docs-image-editor-frame';

                    const width = image.style.width || '';

                    if (width) {
                        frame.style.width = width;
                    } else {
                        /*
                         * No explicit Markdown width means normal responsive
                         * image size. The editor frame starts at full available
                         * document width; the image itself keeps its aspect
                         * ratio inside that frame.
                         */
                        frame.style.width = '100%';
                    }

                    image.style.width = '100%';
                    image.style.maxWidth = '100%';

                    const handle = document.createElement('button');
                    handle.type = 'button';
                    handle.className = 'docs-image-resize-handle';
                    handle.title = t('js.drag_resize_image');
                    handle.setAttribute('aria-label', t('js.resize_image'));

                    const controls = document.createElement('span');
                    controls.className = 'docs-image-editor-controls';

                    const altInput = document.createElement('input');
                    altInput.type = 'text';
                    altInput.className = 'docs-image-alt-input';
                    altInput.placeholder = t('js.alternative_text');

                    const sourceImage = findMarkdownImages(
                        editor.codemirror.getValue()
                    )[Number(image.dataset.docsImageIndex)];

                    altInput.value = sourceImage?.alt || '';

                    const saveAlt = document.createElement('button');
                    saveAlt.type = 'button';
                    saveAlt.textContent = t('js.apply_alt_text');

                    const replaceImage = document.createElement('button');
                    replaceImage.type = 'button';
                    replaceImage.textContent = t('js.replace_image');

                    const replacementInput = document.createElement('input');
                    replacementInput.type = 'file';
                    replacementInput.accept =
                        'image/jpeg,image/png,image/webp,image/gif';
                    replacementInput.hidden = true;

                    saveAlt.addEventListener('click', (event) => {
                        event.preventDefault();
                        event.stopPropagation();

                        updateMarkdownImageAttributes(
                            editor,
                            image.dataset.docsImageIndex,
                            { alt: altInput.value }
                        );
                    });

                    replaceImage.addEventListener('click', (event) => {
                        event.preventDefault();
                        event.stopPropagation();
                        replacementInput.click();
                    });

                    replacementInput.addEventListener(
                        'change',
                        async () => {
                            const file = replacementInput.files?.[0];

                            if (!file) {
                                return;
                            }

                            try {
                                const uploaded =
                                    await uploadDocumentationImage(file);

                                updateMarkdownImageAttributes(
                                    editor,
                                    image.dataset.docsImageIndex,
                                    {
                                        url: uploaded.url,
                                        alt: altInput.value,
                                    }
                                );

                                showEditorNotice(
                                    editor,
                                    t('js.image_replaced'),
                                    'success'
                                );
                            } catch (error) {
                                showEditorNotice(
                                    editor,
                                    error.message
                                        || t('js.image_replacement_failed')
                                );
                            } finally {
                                replacementInput.value = '';
                            }
                        }
                    );

                    controls.appendChild(altInput);
                    controls.appendChild(saveAlt);
                    controls.appendChild(replaceImage);
                    controls.appendChild(replacementInput);

                    image.parentNode?.insertBefore(frame, image);
                    frame.appendChild(image);
                    frame.appendChild(handle);
                    frame.appendChild(controls);

                    controls.addEventListener('click', (event) => {
                        event.stopPropagation();
                    });

                    image.addEventListener('click', (event) => {
                        event.preventDefault();

                        previewNode
                            .querySelectorAll('.docs-image-editor-frame.is-selected')
                            .forEach((selected) => {
                                if (selected !== frame) {
                                    selected.classList.remove('is-selected');
                                }
                            });

                        frame.classList.toggle('is-selected');
                    });

                    handle.addEventListener('pointerdown', (event) => {
                        event.preventDefault();
                        event.stopPropagation();

                        frame.classList.add('is-selected');
                        handle.setPointerCapture?.(event.pointerId);

                        const resizeContainer =
                            frame.closest('.docs-article')
                            || previewNode;

                        const containerRect =
                            resizeContainer.getBoundingClientRect();

                        const onMove = (moveEvent) => {
                            const left = frame.getBoundingClientRect().left;
                            const widthPx = Math.max(
                                40,
                                moveEvent.clientX - left
                            );
                            const percent = Math.max(
                                10,
                                Math.min(
                                    100,
                                    (widthPx
                                        / Math.max(1, containerRect.width)
                                    ) * 100
                                )
                            );

                            frame.style.width = `${percent}%`;
                        };

                        const onUp = (upEvent) => {
                            handle.releasePointerCapture?.(upEvent.pointerId);
                            handle.removeEventListener(
                                'pointermove',
                                onMove
                            );
                            handle.removeEventListener(
                                'pointerup',
                                onUp
                            );
                            handle.removeEventListener(
                                'pointercancel',
                                onUp
                            );

                            const percent =
                                parseFloat(frame.style.width) || 100;

                            updateMarkdownImageWidth(
                                editor,
                                image.dataset.docsImageIndex,
                                percent
                            );
                        };

                        handle.addEventListener(
                            'pointermove',
                            onMove
                        );
                        handle.addEventListener(
                            'pointerup',
                            onUp
                        );
                        handle.addEventListener(
                            'pointercancel',
                            onUp
                        );
                    });
                });
        };

        const attachImageDropAndPaste = (editor) => {
            if (!imagesEnabled) {
                return;
            }

            const cm = editor.codemirror;
            const wrapper = cm.getWrapperElement();

            wrapper.addEventListener('dragover', (event) => {
                const hasImages = Array.from(event.dataTransfer?.items || [])
                    .some((item) => item.kind === 'file' && item.type.startsWith('image/'));

                if (!hasImages) {
                    return;
                }

                event.preventDefault();
                wrapper.classList.add('docs-image-drop-active');
            });

            wrapper.addEventListener('dragleave', (event) => {
                if (!wrapper.contains(event.relatedTarget)) {
                    wrapper.classList.remove('docs-image-drop-active');
                }
            });

            wrapper.addEventListener('drop', async (event) => {
                const files = Array.from(event.dataTransfer?.files || [])
                    .filter((file) =>
                        file.type.startsWith('image/')
                        && Number(file.size || 0) > 0
                    );

                if (files.length === 0) {
                    return;
                }

                event.preventDefault();
                wrapper.classList.remove('docs-image-drop-active');

                const position = cm.coordsChar({
                    left: event.clientX,
                    top: event.clientY,
                });
                cm.setCursor(position);

                for (const file of files) {
                    try {
                        const uploaded = await uploadDocumentationImage(file);
                        insertImageMarkdown(
                            editor,
                            uploaded.url,
                            filenameWithoutExtension(uploaded.filename || file.name)
                        );
                        cm.replaceSelection('\n');
                    } catch (error) {
                        showEditorNotice(
                            editor,
                            error.message || t('js.image_upload_failed')
                        );
                        break;
                    }
                }
            });

            wrapper.addEventListener('paste', (event) => {
                const clipboardItems = Array.from(
                    event.clipboardData?.items || []
                );

                const imageItems = clipboardItems.filter((item) =>
                    item.kind === 'file'
                    && item.type.startsWith('image/')
                );

                const directImages = Array.from(
                    event.clipboardData?.files || []
                ).filter((file) =>
                    file.type.startsWith('image/')
                    && Number(file.size || 0) > 0
                );

                /*
                 * Windows Snipping Tool normally exposes the screenshot as a
                 * ClipboardItem, not as a normal file list. Intercept it in
                 * capture phase before CodeMirror can process the paste.
                 */
                if (imageItems.length === 0 && directImages.length === 0) {
                    return;
                }

                event.preventDefault();
                event.stopPropagation();
                event.stopImmediatePropagation();

                const clipboardImages = imageItems
                    .map((item) => item.getAsFile())
                    .filter((file) =>
                        file
                        && file.type.startsWith('image/')
                        && Number(file.size || 0) > 0
                    );

                const files = clipboardImages.length > 0
                    ? clipboardImages
                    : directImages;

                if (files.length === 0) {
                    showEditorNotice(
                        editor,
                        t('js.clipboard_unreadable')
                    );
                    return;
                }

                void (async () => {
                    for (const file of files) {
                        try {
                            const uploaded =
                                await uploadDocumentationImage(file);

                            const alt = filenameWithoutExtension(
                                uploaded.filename
                                    || file.name
                                    || 'screenshot'
                            ) || 'screenshot';

                            insertImageMarkdown(
                                editor,
                                uploaded.url,
                                alt
                            );

                            if (files.length > 1) {
                                cm.replaceSelection('\n');
                            }

                            showEditorNotice(
                                editor,
                                t('js.screenshot_inserted'),
                                'success'
                            );
                        } catch (error) {
                            showEditorNotice(
                                editor,
                                error.message
                                    || t('js.image_upload_failed')
                            );
                            break;
                        }
                    }
                })();
            }, true);
        };

        let internalLinkEditor = null;
        let findReplaceEditor = null;

        const internalLinkDialog =
            document.getElementById('docs-internal-link-dialog');
        const findReplaceDialog =
            document.getElementById('docs-find-replace-dialog');

        const internalLinkOptions = (() => {
            const element =
                document.getElementById('docs-internal-links-data');

            try {
                return JSON.parse(element?.textContent || '[]');
            } catch (error) {
                return [];
            }
        })();

        const renderInternalLinks = (query = '') => {
            const container = internalLinkDialog?.querySelector(
                '[data-internal-link-results]'
            );

            if (!container) {
                return;
            }

            const normalized = query.trim().toLowerCase();
            const filtered = internalLinkOptions.filter((item) =>
                normalized === ''
                || String(item.title).toLowerCase().includes(normalized)
                || String(item.key).toLowerCase().includes(normalized)
            );

            container.innerHTML = '';

            filtered.forEach((item) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'docs-internal-link-item';
                button.style.paddingLeft =
                    `${0.7 + Number(item.depth || 0) * 0.8}rem`;
                button.textContent = item.title;
                button.dataset.url = item.url;
                button.dataset.title = item.title;
                container.appendChild(button);
            });
        };

        const openInternalLinkDialog = (editor) => {
            internalLinkEditor = editor;
            const search = internalLinkDialog?.querySelector(
                '[data-internal-link-search]'
            );

            if (search) {
                search.value = '';
            }

            renderInternalLinks('');
            internalLinkDialog?.showModal();
            window.setTimeout(() => search?.focus(), 0);
        };

        internalLinkDialog
            ?.querySelector('[data-internal-link-search]')
            ?.addEventListener('input', (event) => {
                renderInternalLinks(event.target.value);
            });

        internalLinkDialog
            ?.querySelector('[data-internal-link-results]')
            ?.addEventListener('click', (event) => {
                const button = event.target.closest(
                    '.docs-internal-link-item'
                );

                if (!button || !internalLinkEditor) {
                    return;
                }

                const cm = internalLinkEditor.codemirror;
                const selected = cm.getSelection()
                    || button.dataset.title
                    || 'documentation';

                cm.replaceSelection(
                    `[${selected}](${button.dataset.url})`,
                    'around'
                );
                cm.focus();
                cm.save();
                internalLinkDialog.close();
            });

        const openFindReplaceDialog = (editor) => {
            findReplaceEditor = editor;
            findReplaceDialog?.showModal();

            window.setTimeout(() => {
                findReplaceDialog
                    ?.querySelector('[data-find-text]')
                    ?.focus();
            }, 0);
        };

        const findNext = () => {
            if (!findReplaceEditor) {
                return false;
            }

            const find = findReplaceDialog
                ?.querySelector('[data-find-text]')
                ?.value || '';

            if (find === '') {
                return false;
            }

            const cm = findReplaceEditor.codemirror;
            const text = cm.getValue();
            const cursor = cm.indexFromPos(cm.getCursor('to'));

            let index = text.indexOf(find, cursor);

            if (index < 0) {
                index = text.indexOf(find);
            }

            if (index < 0) {
                showEditorNotice(
                    findReplaceEditor,
                    t('js.text_not_found')
                );
                return false;
            }

            cm.setSelection(
                cm.posFromIndex(index),
                cm.posFromIndex(index + find.length)
            );
            cm.focus();

            return true;
        };

        findReplaceDialog
            ?.querySelector('[data-find-next]')
            ?.addEventListener('click', findNext);

        findReplaceDialog
            ?.querySelector('[data-replace-one]')
            ?.addEventListener('click', () => {
                if (!findReplaceEditor) {
                    return;
                }

                const cm = findReplaceEditor.codemirror;
                const find = findReplaceDialog
                    ?.querySelector('[data-find-text]')
                    ?.value || '';
                const replacement = findReplaceDialog
                    ?.querySelector('[data-replace-text]')
                    ?.value || '';

                if (find === '') {
                    return;
                }

                if (cm.getSelection() !== find && !findNext()) {
                    return;
                }

                cm.replaceSelection(replacement);
                cm.save();
                findNext();
            });

        findReplaceDialog
            ?.querySelector('[data-replace-all]')
            ?.addEventListener('click', () => {
                if (!findReplaceEditor) {
                    return;
                }

                const cm = findReplaceEditor.codemirror;
                const find = findReplaceDialog
                    ?.querySelector('[data-find-text]')
                    ?.value || '';
                const replacement = findReplaceDialog
                    ?.querySelector('[data-replace-text]')
                    ?.value || '';

                if (find === '') {
                    return;
                }

                const original = cm.getValue();
                const matches = original.split(find).length - 1;

                if (matches === 0) {
                    showEditorNotice(
                        findReplaceEditor,
                        t('js.text_not_found')
                    );
                    return;
                }

                cm.setValue(original.split(find).join(replacement));
                cm.save();

                showEditorNotice(
                    findReplaceEditor,
                    t('js.occurrences_replaced', { count: matches }),
                    'success'
                );
            });

        const insertMarkdownTable = (editor) => {
            const cm = editor.codemirror;
            const selected = cm.getSelection().trim();
            const column = t('js.column');
            const value = t('js.value');

            if (selected !== '') {
                const rows = selected
                    .split(/\r?\n/)
                    .map((row) => row.trim())
                    .filter(Boolean);

                const table = [
                    `| ${column} 1 | ${column} 2 |`,
                    '| --- | --- |',
                    ...rows.map((row) => `| ${row} |  |`),
                ].join('\n');

                cm.replaceSelection(table, 'around');
            } else {
                cm.replaceSelection([
                    `| ${column} 1 | ${column} 2 | ${column} 3 |`,
                    '| --- | --- | --- |',
                    `| ${value} 1 | ${value} 2 | ${value} 3 |`,
                    `| ${value} 4 | ${value} 5 | ${value} 6 |`,
                ].join('\n'));
            }

            cm.focus();
            cm.save();
        };

        const editorToolbar = [
            {
                name: 'undo',
                action: (editor) => editor.codemirror.undo(),
                className: 'docs-md-toolbar-button docs-md-undo',
                title: t('toolbar.undo'),
            },
            {
                name: 'redo',
                action: (editor) => editor.codemirror.redo(),
                className: 'docs-md-toolbar-button docs-md-redo',
                title: t('toolbar.redo'),
            },
            '|',
            {
                name: 'bold',
                action: (editor) => wrapSelection(editor, '**', '**', t('js.bold_placeholder')),
                className: 'docs-md-toolbar-button docs-md-bold',
                title: t('toolbar.bold'),
            },
            {
                name: 'italic',
                action: (editor) => wrapSelection(editor, '*', '*', t('js.italic_placeholder')),
                className: 'docs-md-toolbar-button docs-md-italic',
                title: t('toolbar.italic'),
            },
            {
                name: 'heading-2',
                action: (editor) => prefixSelectedLines(editor, '## ', /^#{1,6}\s*/),
                className: 'docs-md-toolbar-button docs-md-h2',
                title: t('toolbar.heading_2'),
            },
            {
                name: 'heading-3',
                action: (editor) => prefixSelectedLines(editor, '### ', /^#{1,6}\s*/),
                className: 'docs-md-toolbar-button docs-md-h3',
                title: t('toolbar.heading_3'),
            },
            '|',
            {
                name: 'unordered-list',
                action: (editor) => prefixSelectedLines(editor, '- ', /^\s*[-*+]\s+/),
                className: 'docs-md-toolbar-button docs-md-list',
                title: t('toolbar.bullet_list'),
            },
            {
                name: 'ordered-list',
                action: (editor) => prefixSelectedLines(
                    editor,
                    (index) => `${index + 1}. `,
                    /^\s*\d+\.\s+/
                ),
                className: 'docs-md-toolbar-button docs-md-ordered-list',
                title: t('toolbar.numbered_list'),
            },
            {
                name: 'quote',
                action: (editor) => prefixSelectedLines(editor, '> ', /^\s*>\s?/),
                className: 'docs-md-toolbar-button docs-md-quote',
                title: t('toolbar.quote'),
            },
            {
                name: 'code',
                action: (editor) => wrapSelection(editor, '`', '`', t('js.code_placeholder')),
                className: 'docs-md-toolbar-button docs-md-code',
                title: t('toolbar.inline_code'),
            },
            {
                name: 'table',
                action: insertMarkdownTable,
                className: 'docs-md-toolbar-button docs-md-table',
                title: t('toolbar.insert_table'),
            },
            '|',
            {
                name: 'link',
                action: (editor) => {
                    const cm = editor.codemirror;
                    const selected = cm.getSelection() || t('js.link_placeholder');
                    cm.replaceSelection(`[${selected}](https://)`, 'around');
                    cm.focus();
                },
                className: 'docs-md-toolbar-button docs-md-link',
                title: t('toolbar.insert_external_link'),
            },
            {
                name: 'doc-link',
                action: openInternalLinkDialog,
                className: 'docs-md-toolbar-button docs-md-doc-link',
                title: t('toolbar.link_docs_page'),
            },
            {
                name: 'find-replace',
                action: openFindReplaceDialog,
                className: 'docs-md-toolbar-button docs-md-find-replace',
                title: t('toolbar.find_replace'),
            },
            {
                name: 'image',
                action: chooseAndUploadImage,
                className: 'docs-md-toolbar-button docs-md-image',
                title: t('toolbar.upload_image'),
            },
        ];

        if (previewMode === 'split') {
            editorToolbar.push(
                '|',
                {
                    name: 'editor',
                    action: setEditorView,
                    className: 'docs-md-toolbar-button docs-md-editor',
                    title: t('toolbar.show_editor'),
                },
                {
                    name: 'side-by-side',
                    action: setSplitView,
                    className: 'docs-md-toolbar-button docs-md-side-by-side',
                    title: t('toolbar.show_split'),
                },
                {
                    name: 'preview',
                    action: setPreviewView,
                    className: 'docs-md-toolbar-button docs-md-preview',
                    title: t('toolbar.show_preview'),
                },
                ...(previewUpdateMode === 'manual'
                    ? [
                        '|',
                        {
                            name: 'refresh-preview',
                            action: () => refreshPreviewNow(),
                            className: 'docs-md-toolbar-button docs-md-refresh-preview',
                            title: t('toolbar.refresh_preview'),
                        },
                    ]
                    : [])
            );
        }

        const previewStates = new WeakMap();

        const getPreviewState = (previewNode) => {
            let state = previewStates.get(previewNode);

            if (!state) {
                state = {
                    timer: null,
                    controller: null,
                    html: '',
                    hasRendered: false,
                };

                previewStates.set(previewNode, state);
            }

            return state;
        };

        const renderServerPreview = (markdown, previewNode) => {
            if (!previewNode) {
                return Promise.resolve();
            }

            const state = getPreviewState(previewNode);

            if (state.timer) {
                window.clearTimeout(state.timer);
                state.timer = null;
            }

            state.controller?.abort();

            const delay = previewUpdateMode === 'live'
                ? Math.max(
                    0,
                    Number(@json(config('syntadox.preview.split.debounce_ms', 250)))
                )
                : 0;

            return new Promise((resolve) => {
                state.timer = window.setTimeout(async () => {
                    const controller = new AbortController();
                    state.controller = controller;

                const body = new URLSearchParams();
                body.set('_token', csrfToken || '');
                body.set('title', previewTitle?.value || '');
                body.set('content', markdown);

                try {
                    const response = await fetch(renderUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                        },
                        body: body.toString(),
                        signal: controller.signal,
                    });

                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}`);
                    }

                    const rendered = await response.json();

                    const title = document.createElement('h1');
                    title.className = 'docs-easymde-preview-title';
                    title.textContent = rendered.title;

                    const content = document.createElement('div');
                    content.className = 'docs-easymde-preview-content docs-article';
                    content.innerHTML = rendered.html;

                    const wrapper = document.createElement('div');
                    wrapper.append(title, content);

                    state.html = wrapper.innerHTML;
                    state.hasRendered = true;

                    previewNode.innerHTML = state.html;

                    previewNode
                        .querySelectorAll('.docs-code-block code')
                        .forEach((block) => {
                            window.hljs?.highlightElement(block);
                        });

                    window.requestAnimationFrame(() => {
                        window.requestAnimationFrame(() => {
                            enableDirectPreviewImageResize(
                                markdownEditor,
                                previewNode
                            );
                        });
                    });
                } catch (error) {
                    if (error.name === 'AbortError') {
                        return;
                    }

                    const message = document.createElement('div');
                    message.className = 'docs-easymde-preview-error';
                    message.textContent = t('js.preview_update_failed');

                    state.html = message.outerHTML;
                    state.hasRendered = true;
                    previewNode.innerHTML = state.html;

                    previewNode
                        .querySelectorAll('.docs-code-block code')
                        .forEach((block) => {
                            window.hljs?.highlightElement(block);
                        });

                    window.requestAnimationFrame(() => {
                        window.requestAnimationFrame(() => {
                            enableDirectPreviewImageResize(
                                markdownEditor,
                                previewNode
                            );
                        });
                    });
                    } finally {
                        state.timer = null;
                        state.controller = null;
                        resolve();
                    }
                }, delay);
            });
        };

        const refreshVisibleEasyMdePreviews = () => {
            if (!markdownEditor) {
                return Promise.resolve();
            }

            const container = previewContent
                ?.closest('.docs-editor-source')
                ?.querySelector('.EasyMDEContainer');

            if (!container) {
                return Promise.resolve();
            }

            const promises = [];

            container
                .querySelectorAll('.editor-preview, .editor-preview-side')
                .forEach((previewNode) => {
                    const style = window.getComputedStyle(previewNode);

                    if (style.display !== 'none' && style.visibility !== 'hidden') {
                        promises.push(
                            renderServerPreview(markdownEditor.value(), previewNode)
                        );
                    }
                });

            return Promise.all(promises);
        };

        const refreshPreviewNow = () => {
            if (previewMode === 'split') {
                return refreshVisibleEasyMdePreviews();
            }

            return Promise.resolve();
        };

        if (
            editorDriver === 'easymde'
            && previewContent
            && typeof window.EasyMDE !== 'undefined'
        ) {
            markdownEditor = new window.EasyMDE({
                element: previewContent,
                autoDownloadFontAwesome: false,
                autofocus: false,
                forceSync: true,
                indentWithTabs: false,
                lineNumbers: true,
                minHeight: '500px',
                nativeSpellcheck: true,
                spellChecker: false,
                status: false,
                sideBySideFullscreen: @json(
                    (bool) config('syntadox.preview.split.side_by_side_fullscreen', false)
                ),
                syncSideBySidePreviewScroll: @json(
                    (bool) config('syntadox.preview.split.sync_scroll', true)
                ),
                toolbar: editorToolbar,
                previewRender: previewMode === 'split'
                    ? (plainText, previewNode) => {
                        if (!previewNode) {
                            return '';
                        }

                        const state = getPreviewState(previewNode);

                        /*
                         * EasyMDE calls previewRender on every keystroke while
                         * Side-by-Side is active. Only "live" is allowed to
                         * trigger a server render here. For "blur" and
                         * "manual", return the last completed preview unchanged.
                         */
                        if (previewUpdateMode === 'live') {
                            renderServerPreview(plainText, previewNode);
                        }

                        if (state.hasRendered) {
                            return state.html;
                        }

                        return `<div class="docs-easymde-preview-loading">${t('js.loading_preview')}</div>`;
                    }
                    : undefined,
            });

            attachImageDropAndPaste(markdownEditor);

            markdownEditor.codemirror.on('change', () => {
                markdownEditor.codemirror.save();
            });

            if (previewMode === 'split' && previewUpdateMode === 'blur') {
                markdownEditor.codemirror.on('blur', () => {
                    refreshPreviewNow();
                });
            }

            previewContent.closest('form')?.addEventListener('submit', () => {
                markdownEditor.codemirror.save();
            });

            window.setTimeout(() => {
                updateViewButtons(markdownEditor);
            }, 0);

            if (previewMode === 'split') {
                updateViewButtons(markdownEditor);

                window.setTimeout(async () => {
                    if (currentViewMode === 'split') {
                        /*
                         * Restore the user's session view without writing the
                         * same value back to the session on every page load.
                         */
                        setSplitView(markdownEditor, false);

                        await new Promise((resolve) => {
                            window.requestAnimationFrame(() => {
                                window.requestAnimationFrame(resolve);
                            });
                        });

                        await refreshPreviewNow();
                    } else if (currentViewMode === 'preview') {
                        setPreviewView(markdownEditor, false);

                        await new Promise((resolve) => {
                            window.requestAnimationFrame(() => {
                                window.requestAnimationFrame(resolve);
                            });
                        });

                        await refreshPreviewNow();
                    } else {
                        setEditorView(markdownEditor, false);
                    }
                }, 0);
            }
        }

        previewTitle?.addEventListener('input', () => {
            if (previewMode === 'split' && previewUpdateMode === 'live') {
                refreshPreviewNow();
            }
        });

        previewTitle?.addEventListener('blur', () => {
            if (previewMode === 'split' && previewUpdateMode === 'blur') {
                refreshPreviewNow();
            }
        });


        const editorContentForm = document.querySelector(
            '[data-docs-editor-content-form]'
        );
        const unsavedIndicator = document.querySelector(
            '[data-unsaved-indicator]'
        );
        const publishButton = document.querySelector(
            '[data-publish-button]'
        );

        let savedEditorTitle = previewTitle?.value || '';
        let savedEditorContent = getEditorContent();
        let editorDirty = false;

        const updateDirtyState = () => {
            editorDirty = (
                (previewTitle?.value || '') !== savedEditorTitle
                || getEditorContent() !== savedEditorContent
            );

            if (unsavedIndicator) {
                unsavedIndicator.hidden = !editorDirty;
            }
        };

        previewTitle?.addEventListener('input', updateDirtyState);
        markdownEditor?.codemirror.on('change', updateDirtyState);

        if (@json((bool) config('syntadox.editor.warn_unsaved_changes', true))) {
            window.addEventListener('beforeunload', (event) => {
                if (!editorDirty || editorFormSubmitting) {
                    return;
                }

                event.preventDefault();
                event.returnValue = '';
            });
        }

        document.addEventListener('keydown', (event) => {
            if (!(event.ctrlKey || event.metaKey)) {
                return;
            }

            if (
                event.key.toLowerCase() === 's'
                && @json((bool) config('syntadox.editor.shortcuts.save_draft', true))
            ) {
                event.preventDefault();
                editorContentForm?.requestSubmit();
                return;
            }

            if (
                event.shiftKey
                && event.key === 'Enter'
                && @json((bool) config('syntadox.editor.shortcuts.publish', true))
                && publishButton
            ) {
                event.preventDefault();
                editorContentForm?.requestSubmit(publishButton);
            }
        });

        editorContentForm?.addEventListener('submit', () => {
            editorFormSubmitting = true;
            editorDirty = false;
        });

        window.addEventListener('pagehide', () => {
            if (
                temporaryImageUploads <= 0
                || editorFormSubmitting
            ) {
                return;
            }

            const body = new FormData();
            body.append('_token', csrfToken || '');

            /*
             * Best-effort immediate cleanup when the editor is abandoned.
             * Server-side cleanup on Save remains authoritative.
             */
            navigator.sendBeacon?.(imageDiscardUrl, body);
        });

        const pageNotice = document.querySelector(
            '[data-page-notice]'
        );

        const showPageNotice = (message, type = 'error') => {
            if (!pageNotice) {
                return;
            }

            pageNotice.textContent = message;
            pageNotice.className =
                `docs-page-notice is-${type}`;
            pageNotice.hidden = false;

            window.clearTimeout(pageNotice._hideTimer);
            pageNotice._hideTimer = window.setTimeout(() => {
                pageNotice.hidden = true;
            }, 3500);
        };

        document.querySelectorAll('[data-close-dialog]').forEach((button) => {
            button.addEventListener('click', () => {
                button.closest('dialog')?.close();
            });
        });

        const confirmDialog =
            document.getElementById('docs-confirm-dialog');
        const confirmText = confirmDialog?.querySelector(
            '[data-confirm-text]'
        );
        let pendingConfirmForm = null;

        document.querySelectorAll('form[data-confirm-message]')
            .forEach((form) => {
                form.addEventListener('submit', (event) => {
                    if (form.dataset.confirmed === '1') {
                        form.dataset.confirmed = '';
                        return;
                    }

                    const watch = form.dataset.confirmWhenChanged;

                    if (watch) {
                        const field = form.elements.namedItem(watch);

                        if (!field || field.value === field.defaultValue) {
                            return;
                        }
                    }

                    event.preventDefault();
                    pendingConfirmForm = form;

                    if (confirmText) {
                        confirmText.textContent =
                            form.dataset.confirmMessage || '';
                    }

                    confirmDialog?.showModal();
                });
            });

        confirmDialog
            ?.querySelector('[data-confirm-ok]')
            ?.addEventListener('click', () => {
                if (!pendingConfirmForm) {
                    confirmDialog.close();
                    return;
                }

                const form = pendingConfirmForm;
                pendingConfirmForm = null;
                form.dataset.confirmed = '1';
                editorFormSubmitting = true;
                confirmDialog.close();
                form.requestSubmit();
            });

        confirmDialog
            ?.querySelectorAll('[data-confirm-cancel]')
            .forEach((button) => {
                button.addEventListener('click', () => {
                    pendingConfirmForm = null;
                    confirmDialog.close();
                });
            });

        document.querySelectorAll('[data-copy-from-version]')
            .forEach((select) => {
                const form = select.closest('form');
                const emptyFields = form?.querySelector(
                    '[data-empty-version-fields]'
                );
                const hint = form?.querySelector('[data-copy-from-hint]');
                const titleInput = emptyFields?.querySelector(
                    'input[name="page_title"]'
                );

                const sync = () => {
                    const copying = select.value !== '';

                    if (emptyFields) {
                        emptyFields.hidden = copying;
                    }

                    if (hint) {
                        hint.hidden = !copying;
                    }

                    if (titleInput) {
                        titleInput.required = !copying;
                        titleInput.disabled = copying;
                    }
                };

                select.addEventListener('change', sync);
                sync();
            });

        document.querySelectorAll('.docs-dialog').forEach((dialog) => {
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) {
                    dialog.close();
                }
            });
        });

        const pageStructureElement = document.getElementById('docs-page-structure-data');
        const pageStructure = pageStructureElement
            ? JSON.parse(pageStructureElement.textContent || '[]')
            : [];

        const isDescendant = (candidateId, ancestorId) => {
            let current = pageStructure.find((item) => String(item.id) === String(candidateId));

            while (current && current.parent_id !== null) {
                if (String(current.parent_id) === String(ancestorId)) {
                    return true;
                }

                current = pageStructure.find(
                    (item) => String(item.id) === String(current.parent_id)
                );
            }

            return false;
        };

        const rebuildPositionSelect = (parentSelect, positionSelect) => {
            const parentId = parentSelect.value || '';
            const currentPageId = parentSelect.dataset.currentPage || '';
            const currentPosition = Number(positionSelect.dataset.currentPosition || 0);

            const siblings = pageStructure
                .filter((item) => {
                    const sameParent = parentId === ''
                        ? item.parent_id === null
                        : String(item.parent_id) === String(parentId);

                    return sameParent && String(item.id) !== String(currentPageId);
                })
                .sort((a, b) => (a.sort_order - b.sort_order) || (a.id - b.id));

            positionSelect.innerHTML = '';

            const beginning = document.createElement('option');
            beginning.value = '1';
            beginning.textContent = t('at_the_beginning');
            positionSelect.appendChild(beginning);

            siblings.forEach((sibling, index) => {
                const option = document.createElement('option');
                option.value = String(index + 2);
                option.textContent = t('after_page', { title: sibling.title });
                positionSelect.appendChild(option);
            });

            const end = document.createElement('option');
            end.value = String(siblings.length + 1);
            end.textContent = t('at_the_end');
            positionSelect.appendChild(end);

            if (currentPosition > 0) {
                const wanted = String(Math.min(currentPosition, siblings.length + 1));
                const matching = Array.from(positionSelect.options)
                    .find((option) => option.value === wanted);

                if (matching) {
                    positionSelect.value = wanted;
                }
            } else {
                positionSelect.value = String(siblings.length + 1);
            }
        };

        document.querySelectorAll('[data-page-parent-select]').forEach((parentSelect) => {
            const positionSelect = parentSelect
                .closest('form')
                ?.querySelector('[data-page-position-select]');

            if (!positionSelect) {
                return;
            }

            const currentPageId = parentSelect.dataset.currentPage || '';

            if (currentPageId !== '') {
                Array.from(parentSelect.options).forEach((option) => {
                    if (
                        option.value !== ''
                        && (
                            String(option.value) === String(currentPageId)
                            || isDescendant(option.value, currentPageId)
                        )
                    ) {
                        option.disabled = true;
                    }
                });
            }

            rebuildPositionSelect(parentSelect, positionSelect);

            parentSelect.addEventListener('change', () => {
                positionSelect.dataset.currentPosition = '';
                rebuildPositionSelect(parentSelect, positionSelect);
            });
        });

        let draggedItem = null;

        document.querySelectorAll('.docs-tree-item').forEach((item) => {
            item.addEventListener('dragstart', (event) => {
                draggedItem = item;
                item.classList.add('dragging');
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', item.dataset.pageId);
            });

            item.addEventListener('dragend', () => {
                item.classList.remove('dragging');
                document.querySelectorAll('.docs-tree-item').forEach((element) => {
                    element.classList.remove('drop-before', 'drop-inside', 'drop-after');
                });
                draggedItem = null;
            });

            item.addEventListener('dragover', (event) => {
                if (!draggedItem || draggedItem === item) {
                    return;
                }

                event.preventDefault();
                event.stopPropagation();
                event.dataTransfer.dropEffect = 'move';

                document.querySelectorAll('.docs-tree-item').forEach((element) => {
                    element.classList.remove('drop-before', 'drop-inside', 'drop-after');
                });

                const row = item.querySelector(':scope > a');
                const rect = row.getBoundingClientRect();
                const relativeY = event.clientY - rect.top;
                const zone = relativeY < rect.height * 0.25
                    ? 'before'
                    : (relativeY > rect.height * 0.75 ? 'after' : 'inside');

                item.classList.add(`drop-${zone}`);
            });

            item.addEventListener('drop', async (event) => {
                if (!draggedItem || draggedItem === item) {
                    return;
                }

                event.preventDefault();

                const row = item.querySelector(':scope > a');
                const rect = row.getBoundingClientRect();
                const relativeY = event.clientY - rect.top;
                const zone = relativeY < rect.height * 0.25
                    ? 'before'
                    : (relativeY > rect.height * 0.75 ? 'after' : 'inside');

                let parentId = item.dataset.parentId || '';
                let position = Number(item.dataset.position || 1);

                if (zone === 'inside') {
                    parentId = item.dataset.pageId;
                    position = 999999;
                } else if (zone === 'after') {
                    position += 1;
                }

                const body = new URLSearchParams();
                body.set('_method', 'PUT');
                body.set('_token', csrfToken || '');
                body.set('parent_id', parentId);
                body.set('position', String(position));

                try {
                    const response = await fetch(draggedItem.dataset.moveUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'text/html',
                            'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                        },
                        body: body.toString(),
                    });

                    if (!response.ok) {
                        const message = response.status === 422
                            ? t('js.page_cannot_move_there')
                            : t('js.page_could_not_be_moved');
                        showPageNotice(message);
                        return;
                    }

                    window.location.reload();
                } catch (error) {
                    showPageNotice(t('js.page_could_not_be_moved'));
                }
            });
        });
    })();
</script>


<script>
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('.docs-code-copy');

        if (!button) {
            return;
        }

        const code = button
            .closest('.docs-code-block')
            ?.querySelector('pre code');

        if (!code) {
            return;
        }

        const originalLabel = button.textContent;

        try {
            await navigator.clipboard.writeText(code.textContent ?? '');
            button.textContent = button.dataset.copiedLabel || 'Copied!';

            window.setTimeout(() => {
                button.textContent = originalLabel;
            }, 1400);
        } catch (error) {
            console.error('Syntadox could not copy the code block.', error);
        }
    });
</script>

</body>
</html>
