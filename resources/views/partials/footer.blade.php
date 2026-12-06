<footer class="docs-footer">
    <div class="docs-footer-inner">
        <span>{{ config('syntadox.footer.text', 'Documentation') }}</span>

        @include('syntadox::partials.legal-links')

        @if(config('syntadox.footer.show_version', true) && isset($product) && isset($version))
            <span>{{ $product->name }} · {{ $version->name }}</span>
        @endif
    </div>
</footer>
