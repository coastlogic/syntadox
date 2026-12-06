<?php

it('lets a slim host docs config override nested keys without wiping package defaults', function () {
    $package = require dirname(__DIR__, 2).'/config/syntadox.php';

    $merged = array_replace_recursive($package, [
        'header' => [
            'version_prefix' => 'Release',
            'show_version' => 'auto',
        ],
        'branding' => [
            'name' => 'Acme Docs',
        ],
    ]);

    expect($merged['header']['version_prefix'])->toBe('Release')
        ->and($merged['header']['show_version'])->toBe('auto')
        ->and($merged['header']['enabled'])->toBeTrue()
        ->and($merged['branding']['name'])->toBe('Acme Docs')
        ->and($merged['branding']['accent'])->toBe('#0078d7')
        ->and($merged['route_prefix'])->toBe('docs');
});
