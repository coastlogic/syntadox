<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Fixtures\User;

uses(LazilyRefreshDatabase::class);

it('hides the package login page when package auth is disabled', function () {
    $this->get(route('syntadox.login'))->assertNotFound();
});

it('shows the package login page when package auth is enabled', function () {
    config(['syntadox.auth.enabled' => true]);

    $this->get(route('syntadox.login'))
        ->assertSuccessful()
        ->assertSee('Sign in')
        ->assertSee('Forgot password?')
        ->assertSee('docs-login-card', false);
});

it('redirects guests from the editor to package login when enabled', function () {
    config(['syntadox.auth.enabled' => true]);

    $this->get(route('syntadox.editor.index'))
        ->assertRedirect(route('syntadox.login'));
});

it('forbids guests from the editor when package auth is disabled', function () {
    $this->get(route('syntadox.editor.index'))->assertForbidden();
});

it('signs a user in through the package login form', function () {
    config(['syntadox.auth.enabled' => true]);

    $user = User::factory()->create([
        'email' => 'docs@example.com',
        'password' => 'secret',
    ]);

    $this->post(route('syntadox.login.submit'), [
        'email' => $user->email,
        'password' => 'secret',
    ])->assertRedirect(route('syntadox.index'));

    $this->assertAuthenticatedAs($user);
});

it('rejects invalid package login credentials', function () {
    config(['syntadox.auth.enabled' => true]);

    User::factory()->create([
        'email' => 'docs@example.com',
        'password' => 'secret',
    ]);

    $this->from(route('syntadox.login'))
        ->post(route('syntadox.login.submit'), [
            'email' => 'docs@example.com',
            'password' => 'wrong',
        ])
        ->assertRedirect(route('syntadox.login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('creates a laravel user who can sign in', function () {
    $this->artisan('syntadox:user', [
        'email' => 'admin@example.com',
        '--name' => 'Docs Admin',
        '--password' => 'secret-password',
    ])->assertSuccessful();

    $user = User::query()->where('email', 'admin@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Docs Admin')
        ->and(Hash::check('secret-password', $user->password))->toBeTrue();
});

it('lets any signed-in user open the editor', function () {
    editorContext();

    $this->actingAs(User::factory()->create())
        ->get(route('syntadox.editor.index'))
        ->assertRedirect();
});
