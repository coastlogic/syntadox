<?php

use Illuminate\Support\Facades\Route;
use Syntadox\Docs\Http\Controllers\DocumentationAuthController;
use Syntadox\Docs\Http\Controllers\DocumentationController;
use Syntadox\Docs\Http\Controllers\DocumentationEditorController;
use Syntadox\Docs\Http\Controllers\DocumentationImageController;
use Syntadox\Docs\Http\Controllers\DocumentationInstallController;
use Syntadox\Docs\Http\Controllers\DocumentationPasswordController;
use Syntadox\Docs\Http\Controllers\DocumentationSearchController;
use Syntadox\Docs\Http\Controllers\DocumentationUserController;
use Syntadox\Docs\Http\Middleware\RedirectIfDocumentationNeedsInstall;
use Syntadox\Docs\Http\Middleware\SetDocumentationUiLocale;
use Syntadox\Docs\Http\Middleware\UseFileStoresUntilMigrated;

$docsMiddleware = config('syntadox.middleware', ['web']);

if (! is_array($docsMiddleware)) {
    $docsMiddleware = [$docsMiddleware];
}

Route::middleware(array_merge(
    [UseFileStoresUntilMigrated::class],
    $docsMiddleware,
    [RedirectIfDocumentationNeedsInstall::class],
))
    ->prefix(config('syntadox.route_prefix', 'docs'))
    ->name('syntadox.')
    ->group(function () {
        Route::get('/assets/{asset}', function (string $asset) {
            abort_unless(in_array($asset, ['docs.css', 'admin.css'], true), 404);

            $published = public_path(
                'vendor/syntadox/'.$asset
            );
            $package =
                dirname(__DIR__).'/resources/css/'.$asset;

            $preferPublished = (bool) config(
                'syntadox.assets.prefer_published',
                false
            );

            $path = $preferPublished
                && is_file($published)
                    ? $published
                    : $package;

            abort_unless(is_file($path), 404);

            return response()->file($path, [
                'Content-Type' => 'text/css; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            ]);
        })->name('assets.css');

        Route::get('/media/{path}', [DocumentationImageController::class, 'show'])
            ->where('path', '.*')
            ->name('images.show');

        Route::get('/install', [DocumentationInstallController::class, 'show'])
            ->middleware(SetDocumentationUiLocale::class)
            ->name('install');

        Route::post('/install', [DocumentationInstallController::class, 'store'])
            ->middleware(['throttle:10,1', SetDocumentationUiLocale::class])
            ->name('install.store');

        Route::get('/login', [DocumentationAuthController::class, 'show'])
            ->middleware(SetDocumentationUiLocale::class)
            ->name('login');

        Route::post('/login', [DocumentationAuthController::class, 'login'])
            ->middleware(['throttle:5,1', SetDocumentationUiLocale::class])
            ->name('login.submit');

        Route::post('/logout', [DocumentationAuthController::class, 'logout'])
            ->name('logout');

        Route::get('/forgot-password', [DocumentationPasswordController::class, 'request'])
            ->middleware(SetDocumentationUiLocale::class)
            ->name('password.request');

        Route::post('/forgot-password', [DocumentationPasswordController::class, 'email'])
            ->middleware(['throttle:5,1', SetDocumentationUiLocale::class])
            ->name('password.email');

        Route::get('/reset-password/{token}', [DocumentationPasswordController::class, 'resetForm'])
            ->middleware(SetDocumentationUiLocale::class)
            ->name('password.reset');

        Route::post('/reset-password', [DocumentationPasswordController::class, 'reset'])
            ->middleware(['throttle:5,1', SetDocumentationUiLocale::class])
            ->name('password.update');

        Route::get('/account/password', [DocumentationPasswordController::class, 'edit'])
            ->middleware(SetDocumentationUiLocale::class)
            ->name('account.password.edit');

        Route::put('/account/password', [DocumentationPasswordController::class, 'update'])
            ->middleware(['throttle:5,1', SetDocumentationUiLocale::class])
            ->name('account.password.update');

        Route::prefix('editor')->name('editor.')->middleware(SetDocumentationUiLocale::class)->group(function () {
            Route::get('/', [DocumentationEditorController::class, 'index'])->name('index');

            Route::post('/view-mode', [DocumentationEditorController::class, 'updateViewMode'])
                ->name('view-mode.update');

            Route::post('/project', [DocumentationEditorController::class, 'storeProject'])
                ->name('project.store');

            Route::post('/{area}/{product}/{locale}/versions', [DocumentationEditorController::class, 'storeVersion'])
                ->name('versions.store');

            Route::put('/{area}/{product}/{locale}/product', [DocumentationEditorController::class, 'updateProduct'])
                ->name('products.update');

            Route::put('/{area}/{product}/{version}/{locale}/version', [DocumentationEditorController::class, 'updateVersion'])
                ->name('versions.update');

            Route::delete('/{area}/{locale}/project', [DocumentationEditorController::class, 'destroyProject'])
                ->name('project.destroy');

            Route::put('/{area}/{product}/{version}/{locale}/{page}/key', [DocumentationEditorController::class, 'updatePageKey'])
                ->name('pages.key.update');

            Route::post('/{area}/{product}/{version}/{locale}/pages', [DocumentationEditorController::class, 'storePage'])
                ->name('pages.store');

            Route::put('/{area}/{product}/{version}/{locale}/{page}/structure', [DocumentationEditorController::class, 'updatePageStructure'])
                ->name('pages.structure.update');

            Route::put('/{area}/{product}/{version}/{locale}/{page}/listing', [DocumentationEditorController::class, 'updatePageListing'])
                ->name('pages.listing.update');

            Route::delete('/{area}/{product}/{version}/{locale}/{page}', [DocumentationEditorController::class, 'destroyPage'])
                ->name('pages.destroy');

            Route::get('/{area}/{product}/{version}/{locale}/{page}', [DocumentationEditorController::class, 'edit'])
                ->name('edit');

            Route::put('/{area}/{product}/{version}/{locale}/{page}', [DocumentationEditorController::class, 'update'])
                ->name('update');

            Route::put('/{area}/{product}/{version}/{locale}/{page}/publish', [DocumentationEditorController::class, 'publish'])
                ->name('publish');

            Route::post('/{area}/{product}/{version}/{locale}/{page}/discard-draft', [DocumentationEditorController::class, 'discardDraft'])
                ->name('draft.discard');

            Route::post('/{area}/{product}/{version}/{locale}/{page}/translation', [DocumentationEditorController::class, 'createTranslation'])
                ->name('translation.create');

            Route::get('/{area}/{product}/{version}/{locale}/{page}/preview', [DocumentationEditorController::class, 'preview'])
                ->name('preview');

            Route::post('/{area}/{product}/{version}/{locale}/{page}/images', [DocumentationEditorController::class, 'uploadImage'])
                ->name('images.store');

            Route::post('/{area}/{product}/{version}/{locale}/{page}/images/discard', [DocumentationEditorController::class, 'discardTemporaryImages'])
                ->name('images.discard');

            Route::post('/{area}/{product}/{version}/{locale}/{page}/preview/render', [DocumentationEditorController::class, 'renderPreview'])
                ->name('preview.render');
        });

        Route::prefix('users')->name('users.')->middleware(SetDocumentationUiLocale::class)->group(function () {
            Route::get('/', [DocumentationUserController::class, 'index'])->name('index');
            Route::post('/', [DocumentationUserController::class, 'store'])->name('store');
            Route::put('/{userId}', [DocumentationUserController::class, 'update'])->name('update');
            Route::post('/{userId}/password-reset', [DocumentationUserController::class, 'sendPasswordReset'])->name('password.reset');
            Route::delete('/{userId}', [DocumentationUserController::class, 'destroy'])->name('destroy');
        });

        Route::get('/search/all/{locale}', [DocumentationSearchController::class, 'all'])
            ->name('search.all');

        Route::get('/search/{area}/{version}/{locale}', DocumentationSearchController::class)
            ->name('search');

        Route::get('/', [DocumentationController::class, 'index'])->name('index');
        Route::get('/{area}/{locale}', [DocumentationController::class, 'area'])->name('area');
        Route::get('/{area}/{product}/{locale}', [DocumentationController::class, 'product'])->name('product');
        Route::get('/{area}/{product}/{version}/{locale}', [DocumentationController::class, 'version'])->name('version');
        Route::get('/{area}/{product}/{version}/{locale}/{page}', [DocumentationController::class, 'show'])->name('show');
    });
