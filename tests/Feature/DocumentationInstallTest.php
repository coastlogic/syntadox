<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Syntadox\Docs\Services\DocumentationInstaller;
use Tests\Fixtures\User;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(ThrottleRequests::class);

    $lock = app(DocumentationInstaller::class)->lockPath();

    if (is_file($lock)) {
        File::delete($lock);
    }
});

afterEach(function () {
    $lock = app(DocumentationInstaller::class)->lockPath();

    if (is_file($lock)) {
        File::delete($lock);
    }
});

function documentationInstallPayload(array $overrides = []): array
{
    return array_merge([
        'database_driver' => 'sqlite',
        'database_name' => ':memory:',
        'mail_mailer' => 'log',
        'package_auth' => '1',
        'user_name' => 'Docs Admin',
        'user_email' => 'admin@example.com',
        'user_password' => 'password123',
        'user_password_confirmation' => 'password123',
    ], $overrides);
}

it('hides the installer when it is disabled', function () {
    $this->get(route('syntadox.install'))->assertNotFound();
});

it('shows the installer when enabled and no user exists', function () {
    config(['syntadox.install.enabled' => true]);

    $this->get(route('syntadox.install'))
        ->assertSuccessful()
        ->assertSee('Install documentation')
        ->assertSee('Database')
        ->assertSee('Email')
        ->assertSee('First administrator')
        ->assertSee('Imprint & privacy links')
        ->assertSee('name="imprint_url"', false)
        ->assertSee('name="privacy_url"', false)
        ->assertDontSee('name="legal_company"', false)
        ->assertSee('Syntadox should provide login')
        ->assertSee('docs-install-card', false);
});

it('hides the installer when users already exist', function () {
    config(['syntadox.install.enabled' => true]);

    User::factory()->create();

    $this->get(route('syntadox.install'))->assertNotFound();
});

it('hides the installer when the lock file exists', function () {
    config(['syntadox.install.enabled' => true]);

    $path = app(DocumentationInstaller::class)->lockPath();
    File::ensureDirectoryExists(dirname($path));
    File::put($path, now()->toIso8601String());

    $this->get(route('syntadox.install'))->assertNotFound();
});

it('redirects documentation routes to the installer when setup is required', function () {
    config(['syntadox.install.enabled' => true]);

    $this->get(route('syntadox.index'))
        ->assertRedirect(route('syntadox.install'));

    $this->get(route('syntadox.editor.index'))
        ->assertRedirect(route('syntadox.install'));

    $this->get(route('syntadox.login'))
        ->assertRedirect(route('syntadox.install'));
});

it('shows the installer when the sessions table does not exist yet', function () {
    config([
        'syntadox.install.enabled' => true,
        'session.driver' => 'database',
        'cache.default' => 'database',
    ]);

    Schema::dropIfExists('sessions');
    Schema::dropIfExists('cache');

    $this->get(route('syntadox.install'))
        ->assertSuccessful()
        ->assertSee('Install documentation');

    $this->get(route('syntadox.index'))
        ->assertRedirect(route('syntadox.install'));
});

it('installs while the sessions table is still missing', function () {
    config([
        'syntadox.install.enabled' => true,
        'session.driver' => 'database',
        'cache.default' => 'database',
    ]);

    Schema::dropIfExists('sessions');
    Schema::dropIfExists('cache');

    $this->post(route('syntadox.install.store'), documentationInstallPayload())
        ->assertRedirect(route('syntadox.editor.index'));

    expect(User::query()->where('email', 'admin@example.com')->exists())->toBeTrue();
});

it('creates tables, the first user, and package auth from the installer', function () {
    config(['syntadox.install.enabled' => true]);

    $this->post(route('syntadox.install.store'), documentationInstallPayload())
        ->assertRedirect(route('syntadox.editor.index'));

    $user = User::query()->where('email', 'admin@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Docs Admin')
        ->and(Hash::check('password123', $user->password))->toBeTrue()
        ->and(config('syntadox.auth.enabled'))->toBeTrue()
        ->and(config('syntadox.auth.password_reset_email'))->toBeFalse()
        ->and(is_file(app(DocumentationInstaller::class)->lockPath()))->toBeTrue();

    $this->assertAuthenticatedAs($user);

    $this->get(route('syntadox.install'))->assertNotFound();

    $this->get(route('syntadox.editor.index'))
        ->assertSuccessful()
        ->assertSee('Start documentation');
});

it('keeps auth in the host application when package auth is left off', function () {
    config(['syntadox.install.enabled' => true]);

    $this->post(route('syntadox.install.store'), documentationInstallPayload([
        'package_auth' => '0',
    ]))->assertRedirect(route('syntadox.editor.index'));

    expect(config('syntadox.auth.enabled'))->toBeFalse()
        ->and(User::query()->where('email', 'admin@example.com')->exists())->toBeTrue();
});

it('enables password reset email when smtp is selected with package auth', function () {
    config(['syntadox.install.enabled' => true]);

    $this->post(route('syntadox.install.store'), documentationInstallPayload([
        'mail_mailer' => 'smtp',
        'mail_host' => 'smtp.example.com',
        'mail_port' => '587',
        'mail_from_address' => 'docs@example.com',
        'mail_from_name' => 'Docs',
    ]))->assertRedirect(route('syntadox.editor.index'));

    expect(config('syntadox.auth.password_reset_email'))->toBeTrue()
        ->and(config('mail.default'))->toBe('smtp');
});

it('stores the imprint and privacy links from the installer', function () {
    config(['syntadox.install.enabled' => true]);

    $this->post(route('syntadox.install.store'), documentationInstallPayload([
        'imprint_url' => 'https://example.com/imprint',
        'privacy_url' => 'https://example.com/privacy',
    ]))->assertRedirect(route('syntadox.editor.index'));

    expect(config('syntadox.legal_links.imprint'))->toBe('https://example.com/imprint')
        ->and(config('syntadox.legal_links.privacy'))->toBe('https://example.com/privacy');
});

it('rejects a legal link that is not an http url', function () {
    config(['syntadox.install.enabled' => true]);

    $this->from(route('syntadox.install'))
        ->post(route('syntadox.install.store'), documentationInstallPayload([
            'imprint_url' => 'javascript:alert(1)',
        ]))
        ->assertRedirect(route('syntadox.install'))
        ->assertSessionHasErrors('imprint_url');
});

it('validates the installer form', function () {
    config(['syntadox.install.enabled' => true]);

    $this->from(route('syntadox.install'))
        ->post(route('syntadox.install.store'), [])
        ->assertRedirect(route('syntadox.install'))
        ->assertSessionHasErrors([
            'database_driver',
            'database_name',
            'mail_mailer',
            'package_auth',
            'user_name',
            'user_email',
            'user_password',
        ]);
});
