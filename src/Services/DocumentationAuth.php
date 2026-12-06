<?php

namespace Syntadox\Docs\Services;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use RuntimeException;
use Syntadox\Docs\Notifications\ResetDocumentationPassword;

class DocumentationAuth
{
    public function enabled(): bool
    {
        return (bool) config('syntadox.auth.enabled', false);
    }

    public function managesUsers(): bool
    {
        return $this->enabled()
            && (bool) config('syntadox.auth.manage_users', true);
    }

    public function allowsPasswordSelfService(): bool
    {
        return $this->enabled()
            && (bool) config('syntadox.auth.password_self_service', true);
    }

    public function sendsPasswordResetEmail(): bool
    {
        return $this->enabled()
            && (bool) config('syntadox.auth.password_reset_email', true);
    }

    public function sendResetNotification(Authenticatable $user): void
    {
        if (! $user instanceof CanResetPassword) {
            throw new RuntimeException(
                'The user model must implement CanResetPassword to send password reset emails.'
            );
        }

        if (! method_exists($user, 'notify')) {
            throw new RuntimeException(
                'The user model must be notifiable to send password reset emails.'
            );
        }

        $token = Password::broker()->createToken($user);

        $user->notify(new ResetDocumentationPassword($token));
    }

    public function guard(): string
    {
        return (string) (
            config('syntadox.auth.guard')
            ?: config('auth.defaults.guard', 'web')
        );
    }

    public function loginRoute(): string
    {
        return 'syntadox.login';
    }

    public function afterLoginUrl(): string
    {
        $redirect = config('syntadox.auth.redirect');

        if (is_string($redirect) && $redirect !== '') {
            return $redirect;
        }

        return route('syntadox.index');
    }

    public function unauthenticated(): never
    {
        if ($this->enabled()) {
            throw new AuthenticationException(
                'Unauthenticated.',
                [$this->guard()],
                route($this->loginRoute()),
            );
        }

        abort(403);
    }

    public function provisionUser(
        string $email,
        string $name,
        string $password,
    ): Authenticatable {
        $email = Str::lower(trim($email));
        $name = trim($name);

        $userModel = $this->userModel();
        $user = $userModel::query()->where('email', $email)->first();

        if ($user) {
            $user->forceFill([
                'name' => $name !== '' ? $name : $user->name,
                'password' => $password,
            ])->save();
        } else {
            $user = $userModel::query()->create([
                'name' => $name !== '' ? $name : $email,
                'email' => $email,
                'password' => $password,
            ]);
        }

        if (! $user instanceof Authenticatable) {
            throw new RuntimeException(
                'The provisioned documentation user must implement Authenticatable.'
            );
        }

        return $user;
    }

    public function userModel(): Model
    {
        $guard = $this->guard();
        $providerName = config("auth.guards.{$guard}.provider");
        $modelClass = config("auth.providers.{$providerName}.model");

        if (! $modelClass || ! class_exists($modelClass)) {
            throw new RuntimeException(
                'Syntadox could not resolve the authenticated user model from config/auth.php.'
            );
        }

        $model = app($modelClass);

        if (! $model instanceof Model || ! $model instanceof Authenticatable) {
            throw new RuntimeException(
                "Configured auth provider model [{$modelClass}] must be an Eloquent model implementing Authenticatable."
            );
        }

        return $model;
    }
}
