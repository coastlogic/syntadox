@php
    $isOpen = old('_access_dialog') === 'docs-new-project-dialog';
    $defaultPageTitle = __('syntadox::ui.default_page_title');
@endphp

<dialog id="docs-new-project-dialog" class="docs-dialog">
    <form
        method="post"
        action="{{ route('syntadox.editor.project.store') }}"
        class="docs-dialog-form"
    >
        @csrf
        <input type="hidden" name="_access_dialog" value="docs-new-project-dialog">
        <input type="hidden" name="locale" value="{{ $locale ?? config('syntadox.default_locale', 'en') }}">

        <div class="docs-dialog-head">
            <div>
                <h2>{{ __('syntadox::ui.new_project_title') }}</h2>
                <p>{{ __('syntadox::ui.new_project_hint') }}</p>
            </div>
            <button type="button" class="docs-dialog-close" onclick="this.closest('dialog').close()">×</button>
        </div>

        <div class="docs-dialog-body">
            <label>
                {{ __('syntadox::ui.project_name') }}
                <input
                    name="product_name"
                    value="{{ $isOpen ? old('product_name') : '' }}"
                    required
                    maxlength="255"
                    placeholder="{{ __('syntadox::ui.placeholder_project_example') }}"
                >
            </label>

            <label>
                {{ __('syntadox::ui.project_slug') }}
                <input
                    name="product_slug"
                    value="{{ $isOpen ? old('product_slug') : '' }}"
                    maxlength="255"
                    placeholder="{{ __('syntadox::ui.placeholder_generated_name') }}"
                >
            </label>

            <label>
                {{ __('syntadox::ui.initial_version') }}
                <input
                    name="version_name"
                    value="{{ $isOpen ? old('version_name', '1.0') : '1.0' }}"
                    required
                    maxlength="255"
                >
            </label>

            <label>
                {{ __('syntadox::ui.version_slug') }}
                <input
                    name="version_slug"
                    value="{{ $isOpen ? old('version_slug') : '' }}"
                    maxlength="255"
                    placeholder="{{ __('syntadox::ui.placeholder_generated_version') }}"
                >
            </label>

            <label>
                {{ __('syntadox::ui.first_page_title') }}
                <input
                    name="page_title"
                    value="{{ $isOpen ? old('page_title', $defaultPageTitle) : $defaultPageTitle }}"
                    required
                    maxlength="255"
                >
            </label>
        </div>

        <div class="docs-dialog-actions">
            <button type="button" class="docs-button" onclick="this.closest('dialog').close()">{{ __('syntadox::ui.cancel') }}</button>
            <button class="primary" type="submit">{{ __('syntadox::ui.create_project') }}</button>
        </div>
    </form>
</dialog>

@if($isOpen)
    <script>
        document.getElementById('docs-new-project-dialog')?.showModal();
    </script>
@endif
