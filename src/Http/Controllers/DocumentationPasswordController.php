<?php

namespace Syntadox\Docs\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Syntadox\Docs\Notifications\ResetDocumentationPassword;
use Syntadox\Docs\Services\DocumentationAuth;

class DocumentationPasswordController extends Controller
{
    public function __construct(private DocumentationAuth $auth) {}

    public function request(Request $request): View|RedirectResponse
    {
        abort_unless(
            $this->auth->enabled() && $this->auth->sendsPasswordResetEmail(),
            404
        );

        if ($request->user()) {
            return redirect()->to($this->auth->afterLoginUrl());
        }

        return view('syntadox::auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        abort_unless(
            $this->auth->enabled() && $this->auth->sendsPasswordResetEmail(),
            404
        );

        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = PasswordBroker::broker()->sendResetLink(
            $request->only('email'),
            function (object $user, string $token): void {
                $user->notify(new ResetDocumentationPassword($token));
            }
        );

        if ($status === PasswordBroker::RESET_THROTTLED) {
            return back()
                ->withErrors([
                    'email' => __('syntadox::ui.password.reset_throttled'),
                ])
                ->onlyInput('email');
        }

        return back()->with(
            'status',
            __('syntadox::ui.password.reset_sent')
        );
    }

    public function resetForm(Request $request, string $token): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->to($this->auth->afterLoginUrl());
        }

        return view('syntadox::auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $status = PasswordBroker::broker()->reset(
            $validated,
            function (object $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                ]);

                if (method_exists($user, 'setRememberToken')) {
                    $user->setRememberToken(Str::random(60));
                }

                $user->save();
            }
        );

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            return back()
                ->withErrors([
                    'email' => __('syntadox::ui.password.reset_invalid'),
                ])
                ->onlyInput('email');
        }

        $redirect = $this->auth->enabled()
            ? route('syntadox.login')
            : url('/');

        return redirect()
            ->to($redirect)
            ->with('status', __('syntadox::ui.password.reset_complete'));
    }

    public function edit(Request $request): View
    {
        abort_unless($this->auth->allowsPasswordSelfService(), 404);

        if (! $request->user()) {
            $this->auth->unauthenticated();
        }

        return view('syntadox::auth.change-password');
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($this->auth->allowsPasswordSelfService(), 404);

        if (! $request->user()) {
            $this->auth->unauthenticated();
        }

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'confirmed',
                Password::defaults(),
                'different:current_password',
            ],
        ]);

        $request->user()->forceFill([
            'password' => $validated['password'],
        ])->save();

        $request->session()->regenerate();

        return back()->with(
            'status',
            __('syntadox::ui.password.changed')
        );
    }
}
