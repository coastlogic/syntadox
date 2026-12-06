<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Syntadox\Docs\Notifications\ResetDocumentationPassword;
use Tests\Fixtures\User;

uses(LazilyRefreshDatabase::class);

it('hides user management when the host owns authentication', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('syntadox.users.index'))
        ->assertNotFound();

    $this->actingAs($user)
        ->post(route('syntadox.users.store'), [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
        ->assertNotFound();
});

it('hides user management when package user management is off', function () {
    config([
        'syntadox.auth.enabled' => true,
        'syntadox.auth.manage_users' => false,
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('syntadox.users.index'))
        ->assertNotFound();
});

it('sends guests to the package login', function () {
    config(['syntadox.auth.enabled' => true]);

    $this->get(route('syntadox.users.index'))
        ->assertRedirect(route('syntadox.login'));
});

it('lists users for any signed-in user when package auth is enabled', function () {
    config(['syntadox.auth.enabled' => true]);

    $user = User::factory()->create(['name' => 'Ada Editor']);
    User::factory()->create(['name' => 'Grace Writer']);

    $this->actingAs($user)
        ->get(route('syntadox.users.index'))
        ->assertSuccessful()
        ->assertSee('Ada Editor')
        ->assertSee('Grace Writer')
        ->assertSee('data-docs-open-dialog="docs-access-user-create"', false)
        ->assertSee('Send password reset email')
        ->assertDontSee('Leave blank to keep the current password');
});

it('creates a user and sends a password reset email', function () {
    Notification::fake();
    config(['syntadox.auth.enabled' => true]);

    $this->actingAs(User::factory()->create())
        ->post(route('syntadox.users.store'), [
            'name' => 'Editor',
            'email' => 'editor@example.com',
        ])
        ->assertRedirect();

    $user = User::query()->where('email', 'editor@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Editor')
        ->and(Hash::check('password123', $user->password))->toBeFalse();

    Notification::assertSentTo($user, ResetDocumentationPassword::class);
});

it('creates a user with a password when reset email is disabled', function () {
    Notification::fake();
    config([
        'syntadox.auth.enabled' => true,
        'syntadox.auth.password_reset_email' => false,
    ]);

    $actor = User::factory()->create();

    $this->actingAs($actor)
        ->get(route('syntadox.users.index'))
        ->assertSuccessful()
        ->assertSee('Share this password yourself')
        ->assertDontSee('Send password reset email');

    $this->actingAs($actor)
        ->post(route('syntadox.users.store'), [
            'name' => 'Editor',
            'email' => 'manual@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
        ->assertRedirect();

    $user = User::query()->where('email', 'manual@example.com')->first();

    expect($user)->not->toBeNull()
        ->and(Hash::check('password123', $user->password))->toBeTrue();

    Notification::assertNothingSent();
});

it('rejects a duplicate email address', function () {
    config(['syntadox.auth.enabled' => true]);

    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs(User::factory()->create())
        ->post(route('syntadox.users.store'), [
            'name' => 'Duplicate',
            'email' => 'taken@example.com',
        ])
        ->assertSessionHasErrors('email');
});

it('sets a user password when reset email is disabled', function () {
    config([
        'syntadox.auth.enabled' => true,
        'syntadox.auth.password_reset_email' => false,
    ]);

    $user = User::factory()->create([
        'email' => 'editor@example.com',
        'password' => 'old-password',
    ]);

    $this->actingAs(User::factory()->create())
        ->put(route('syntadox.users.update', $user->getKey()), [
            'name' => $user->name,
            'email' => $user->email,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
        ->assertRedirect();

    expect(Hash::check('password123', $user->fresh()->password))->toBeTrue();
});

it('does not send a reset email when reset email is disabled', function () {
    config([
        'syntadox.auth.enabled' => true,
        'syntadox.auth.password_reset_email' => false,
    ]);
    Notification::fake();

    $user = User::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('syntadox.users.password.reset', $user->getKey()))
        ->assertNotFound();

    Notification::assertNothingSent();
});

it('does not let a user delete their own account', function () {
    config(['syntadox.auth.enabled' => true]);

    $actor = User::factory()->create();
    User::factory()->create();

    $this->actingAs($actor)
        ->from(route('syntadox.users.index'))
        ->delete(route('syntadox.users.destroy', $actor->getKey()))
        ->assertRedirect()
        ->assertSessionHasErrors('user');

    expect(User::query()->whereKey($actor->getKey())->exists())->toBeTrue();
});

it('deletes another user', function () {
    config(['syntadox.auth.enabled' => true]);

    $other = User::factory()->create(['email' => 'remove@example.com']);

    $this->actingAs(User::factory()->create())
        ->delete(route('syntadox.users.destroy', $other->getKey()))
        ->assertRedirect();

    expect(User::query()->where('email', 'remove@example.com')->exists())->toBeFalse();
});
