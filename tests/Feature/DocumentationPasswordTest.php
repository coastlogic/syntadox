<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Syntadox\Docs\Notifications\ResetDocumentationPassword;
use Tests\Fixtures\User;

uses(LazilyRefreshDatabase::class);

it('hides forgot password when package auth is disabled', function () {
    $this->get(route('syntadox.password.request'))->assertNotFound();
});

it('hides forgot password when reset email is disabled', function () {
    config([
        'syntadox.auth.enabled' => true,
        'syntadox.auth.password_reset_email' => false,
    ]);

    $this->get(route('syntadox.login'))
        ->assertSuccessful()
        ->assertDontSee('Forgot password?');

    $this->get(route('syntadox.password.request'))->assertNotFound();
});

it('shows forgot password when package auth is enabled', function () {
    config(['syntadox.auth.enabled' => true]);

    $this->get(route('syntadox.password.request'))
        ->assertSuccessful()
        ->assertSee('Forgot password')
        ->assertSee('Send reset link');
});

it('sends a documentation password reset email for an existing account', function () {
    config(['syntadox.auth.enabled' => true]);
    Notification::fake();

    $user = User::factory()->create([
        'email' => 'docs@example.com',
    ]);

    $this->from(route('syntadox.password.request'))
        ->post(route('syntadox.password.email'), [
            'email' => $user->email,
        ])
        ->assertRedirect(route('syntadox.password.request'))
        ->assertSessionHas('status');

    Notification::assertSentTo($user, ResetDocumentationPassword::class);
});

it('does not reveal whether an email exists when requesting a reset', function () {
    config(['syntadox.auth.enabled' => true]);
    Notification::fake();

    $this->from(route('syntadox.password.request'))
        ->post(route('syntadox.password.email'), [
            'email' => 'missing@example.com',
        ])
        ->assertRedirect(route('syntadox.password.request'))
        ->assertSessionHas('status')
        ->assertSessionMissing('errors');

    Notification::assertNothingSent();
});

it('resets a password from the emailed token', function () {
    config(['syntadox.auth.enabled' => true]);

    $user = User::factory()->create([
        'email' => 'docs@example.com',
        'password' => 'old-password',
    ]);

    $token = Password::broker()->createToken($user);

    $this->post(route('syntadox.password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-secret-pass',
        'password_confirmation' => 'new-secret-pass',
    ])->assertRedirect(route('syntadox.login'));

    expect(Hash::check('new-secret-pass', $user->fresh()->password))->toBeTrue()
        ->and(Hash::check('old-password', $user->fresh()->password))->toBeFalse();
});

it('lets a signed-in user change their own password', function () {
    config(['syntadox.auth.enabled' => true]);

    $user = User::factory()->create([
        'password' => 'password',
    ]);

    $this->actingAs($user)
        ->get(route('syntadox.account.password.edit'))
        ->assertSuccessful()
        ->assertSee('Change password');

    $this->actingAs($user)
        ->from(route('syntadox.account.password.edit'))
        ->put(route('syntadox.account.password.update'), [
            'current_password' => 'password',
            'password' => 'new-secret-pass',
            'password_confirmation' => 'new-secret-pass',
        ])
        ->assertRedirect(route('syntadox.account.password.edit'))
        ->assertSessionHas('status');

    expect(Hash::check('new-secret-pass', $user->fresh()->password))->toBeTrue();
});

it('rejects a password change without the current password', function () {
    config(['syntadox.auth.enabled' => true]);

    $user = User::factory()->create([
        'password' => 'password',
    ]);

    $this->actingAs($user)
        ->from(route('syntadox.account.password.edit'))
        ->put(route('syntadox.account.password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-secret-pass',
            'password_confirmation' => 'new-secret-pass',
        ])
        ->assertRedirect(route('syntadox.account.password.edit'))
        ->assertSessionHasErrors('current_password');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

it('sends a password reset email from user administration', function () {
    Notification::fake();
    config(['syntadox.auth.enabled' => true]);

    $admin = User::factory()->create();
    $user = User::factory()->create([
        'email' => 'editor@example.com',
    ]);

    $this->actingAs($admin)
        ->post(route('syntadox.users.password.reset', $user->getKey()))
        ->assertRedirect();

    Notification::assertSentTo($user, ResetDocumentationPassword::class);
});

it('hides package password change when the host owns authentication', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('syntadox.account.password.edit'))
        ->assertNotFound();
});

it('redirects guests to package login when they try to change their password', function () {
    config(['syntadox.auth.enabled' => true]);

    $this->get(route('syntadox.account.password.edit'))
        ->assertRedirect(route('syntadox.login'));
});
