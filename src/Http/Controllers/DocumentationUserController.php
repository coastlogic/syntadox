<?php

namespace Syntadox\Docs\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Syntadox\Docs\Services\DocumentationAuth;

/**
 * Lets any signed-in user manage the accounts that can sign in to the editor.
 * Only available when Syntadox owns login (SYNTADOX_AUTH).
 */
class DocumentationUserController extends Controller
{
    public function __construct(
        private readonly DocumentationAuth $auth,
    ) {}

    public function index(Request $request): View
    {
        $this->authorizeUserManagement($request);

        $userModel = $this->auth->userModel();

        return view('syntadox::users.index', [
            'users' => $userModel::query()
                ->orderBy($userModel->getKeyName())
                ->get(),
            'primaryField' => config('syntadox.user_display.primary', 'name'),
            'secondaryField' => config('syntadox.user_display.secondary', 'email'),
            'sendsPasswordResetEmail' => $this->auth->sendsPasswordResetEmail(),
            'openDialog' => $this->openDialog(),
            'locale' => config('syntadox.default_locale', 'en'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeUserManagement($request);

        $userModel = $this->auth->userModel();
        $sendsResetEmail = $this->auth->sendsPasswordResetEmail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique($userModel->getTable(), 'email'),
            ],
            'password' => $sendsResetEmail
                ? ['nullable']
                : ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $userModel::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $sendsResetEmail
                ? Str::password(32)
                : $validated['password'],
        ]);

        if (! $sendsResetEmail) {
            return back()->with(
                'docs_users_saved',
                'User created. Share the password out of band; they should change it after signing in.'
            );
        }

        try {
            $this->auth->sendResetNotification($user);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with(
                'docs_users_saved',
                'User created, but the password reset email could not be sent.'
            );
        }

        return back()->with(
            'docs_users_saved',
            'User created. A password reset email was sent so they can choose their own password.'
        );
    }

    public function update(Request $request, string $userId): RedirectResponse
    {
        $this->authorizeUserManagement($request);

        $user = $this->resolveUser($userId);
        $sendsResetEmail = $this->auth->sendsPasswordResetEmail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique($user->getTable(), 'email')->ignore(
                    $user->getKey(),
                    $user->getKeyName()
                ),
            ],
            'password' => (! $sendsResetEmail && $request->filled('password'))
                ? ['confirmed', Password::defaults()]
                : ['nullable'],
        ]);

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        if (! $sendsResetEmail && filled($validated['password'] ?? null)) {
            $user->password = $validated['password'];
        }

        $user->save();

        return back()->with('docs_users_saved', 'User updated.');
    }

    public function destroy(Request $request, string $userId): RedirectResponse
    {
        $this->authorizeUserManagement($request);

        $user = $this->resolveUser($userId);
        $actor = $request->user();

        if (
            $actor
            && $actor::class === $user::class
            && (string) $actor->getAuthIdentifier() === (string) $user->getAuthIdentifier()
        ) {
            return back()->withErrors([
                'user' => 'You cannot delete your own account.',
            ]);
        }

        if ($this->auth->userModel()::query()->count() <= 1) {
            return back()->withErrors([
                'user' => 'The last user cannot be deleted.',
            ]);
        }

        $user->delete();

        return back()->with('docs_users_saved', 'User deleted.');
    }

    public function sendPasswordReset(Request $request, string $userId): RedirectResponse
    {
        $this->authorizeUserManagement($request);
        abort_unless($this->auth->sendsPasswordResetEmail(), 404);

        $user = $this->resolveUser($userId);

        try {
            $this->auth->sendResetNotification($user);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'user' => 'The password reset email could not be sent.',
            ]);
        }

        return back()->with('docs_users_saved', 'A password reset email was sent.');
    }

    private function authorizeUserManagement(Request $request): void
    {
        abort_unless($this->auth->managesUsers(), 404);

        if (! $request->user()) {
            $this->auth->unauthenticated();
        }
    }

    private function openDialog(): ?string
    {
        $dialog = old('_access_dialog');

        if (! is_string($dialog) || ! preg_match('/^docs-access-user-[a-z0-9-]+$/', $dialog)) {
            return null;
        }

        return $dialog;
    }

    private function resolveUser(string $userId): Model
    {
        return $this->auth->userModel()::query()->findOrFail($userId);
    }
}
