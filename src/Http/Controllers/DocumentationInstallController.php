<?php

namespace Syntadox\Docs\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Syntadox\Docs\Services\DocumentationAuth;
use Syntadox\Docs\Services\DocumentationInstaller;

class DocumentationInstallController extends Controller
{
    public function __construct(
        private DocumentationInstaller $installer,
        private DocumentationAuth $auth,
    ) {}

    public function show(): View
    {
        abort_unless($this->installer->needsInstall(), 404);

        return view('syntadox::install.show', [
            'defaults' => $this->installer->formDefaults(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->installer->needsInstall(), 404);

        $validated = $request->validate($this->installer->rules());
        $user = $this->installer->install($validated);

        Auth::guard($this->auth->guard())->login($user);

        $request->session()->regenerate();

        return redirect()->route('syntadox.editor.index');
    }
}
