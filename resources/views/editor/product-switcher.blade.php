<details class="docs-header-menu">
    <summary class="docs-header-menu-trigger">
        <span>{{ $product->name }}</span>
        <span class="docs-header-menu-chevron" aria-hidden="true">⌄</span>
    </summary>

    @if(!empty($canEdit))
        <div class="docs-header-menu-panel" role="menu">
            <button
                class="docs-header-menu-item"
                type="button"
                role="menuitem"
                data-docs-open-dialog="docs-structure-settings-dialog"
            >
                {{ __('syntadox::ui.rename_product') }}
            </button>

            <form
                method="post"
                action="{{ route('syntadox.editor.project.destroy', [$area->slug, $locale]) }}"
                class="docs-header-form-block"
                data-confirm-message="{{ __('syntadox::ui.delete_project_confirm', ['name' => $product->name]) }}"
            >
                @csrf
                @method('DELETE')

                <button class="docs-header-menu-item is-danger" type="submit" role="menuitem">
                    {{ __('syntadox::ui.delete_project') }}
                </button>
            </form>
        </div>
    @endif
</details>
