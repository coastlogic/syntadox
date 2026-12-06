<?php

namespace Syntadox\Docs;

use Illuminate\Support\ServiceProvider;
use Syntadox\Docs\Console\CleanupTemporaryImagesCommand;
use Syntadox\Docs\Console\CreateDocumentationUserCommand;
use Syntadox\Docs\Console\SyncDocumentationSearchCommand;

class DocsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->replaceConfigRecursivelyFrom(__DIR__.'/../config/syntadox.php', 'syntadox');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                CleanupTemporaryImagesCommand::class,
                CreateDocumentationUserCommand::class,
                SyncDocumentationSearchCommand::class,
            ]);
        }

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'syntadox');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'syntadox');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        $this->publishes([
            __DIR__.'/../config/syntadox.php' => config_path('syntadox.php'),
        ], 'syntadox-config');

        $this->publishes([
            __DIR__.'/../lang' => lang_path('vendor/syntadox'),
        ], 'syntadox-lang');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/syntadox'),
        ], 'syntadox-views');

        // Selective public template publishing. This allows a project to customize
        // only the public documentation UI without publishing the editor views.
        $this->publishes([
            __DIR__.'/../resources/views/partials/header.blade.php' => resource_path('views/vendor/syntadox/partials/header.blade.php'),
        ], 'syntadox-header');

        $this->publishes([
            __DIR__.'/../resources/views/editor/header.blade.php' => resource_path('views/vendor/syntadox/editor/header.blade.php'),
        ], 'syntadox-editor-header');

        $this->publishes([
            __DIR__.'/../resources/views/partials' => resource_path('views/vendor/syntadox/partials'),
        ], 'syntadox-public-templates');

        $this->publishes([
            __DIR__.'/../resources/views/partials/legal-links.blade.php' => resource_path('views/vendor/syntadox/partials/legal-links.blade.php'),
        ], 'syntadox-legal-links');

        $this->publishes([
            __DIR__.'/../resources/views/editor/header.blade.php' => resource_path('views/vendor/syntadox/editor/header.blade.php'),
            __DIR__.'/../resources/views/editor/product-switcher.blade.php' => resource_path('views/vendor/syntadox/editor/product-switcher.blade.php'),
            __DIR__.'/../resources/views/editor/version-switcher.blade.php' => resource_path('views/vendor/syntadox/editor/version-switcher.blade.php'),
            __DIR__.'/../resources/views/editor/language-switcher.blade.php' => resource_path('views/vendor/syntadox/editor/language-switcher.blade.php'),
        ], 'syntadox-editor-templates');

        $this->publishes([
            __DIR__.'/../resources/examples/horizontal-header.blade.php' => resource_path('views/vendor/syntadox/examples/horizontal-header.blade.php'),
        ], 'syntadox-header-example');

        $this->publishes([
            __DIR__.'/../resources/css' => public_path('vendor/syntadox'),
        ], 'syntadox-assets');
    }
}
