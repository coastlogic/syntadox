<?php

namespace Syntadox\Docs\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Syntadox\Docs\Services\DocumentationAuth;

class DocumentationAuthController extends Controller
{
    public function __construct(private DocumentationAuth $auth) {}

    public function show(Request $request): View|RedirectResponse
    {
        abort_unless($this->auth->enabled(), 404);

        if ($request->user()) {
            return redirect()->to($this->auth->afterLoginUrl());
        }

        return view('syntadox::auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        abort_unless($this->auth->enabled(), 404);

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard($this->auth->guard())->attempt(
            $credentials,
            $request->boolean('remember')
        )) {
            return back()
                ->withErrors([
                    'email' => 'These credentials do not match our records.',
                ])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended($this->auth->afterLoginUrl());
    }

    public function logout(Request $request): RedirectResponse
    {
        abort_unless($this->auth->enabled(), 404);

        Auth::guard($this->auth->guard())->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($this->auth->loginRoute());
    }
}
