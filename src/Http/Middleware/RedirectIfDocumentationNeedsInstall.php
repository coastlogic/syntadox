<?php

namespace Syntadox\Docs\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Syntadox\Docs\Services\DocumentationInstaller;

class RedirectIfDocumentationNeedsInstall
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app(DocumentationInstaller::class)->needsInstall()) {
            return $next($request);
        }

        if ($request->routeIs(
            'syntadox.install',
            'syntadox.install.store',
            'syntadox.assets.css',
        )) {
            return $next($request);
        }

        return redirect()->route('syntadox.install');
    }
}
