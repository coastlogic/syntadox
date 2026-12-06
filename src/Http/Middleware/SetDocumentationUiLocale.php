<?php

namespace Syntadox\Docs\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetDocumentationUiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = config('syntadox.ui_locale') ?: config('app.locale', 'en');

        if (is_string($locale) && $locale !== '') {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
