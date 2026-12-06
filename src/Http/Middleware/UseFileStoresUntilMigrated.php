<?php

namespace Syntadox\Docs\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class UseFileStoresUntilMigrated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (
            $request->routeIs('syntadox.install', 'syntadox.install.store')
            || $this->databaseStoreIsUnavailable()
        ) {
            config([
                'session.driver' => 'file',
                'cache.default' => 'file',
            ]);
        }

        return $next($request);
    }

    private function databaseStoreIsUnavailable(): bool
    {
        $sessionUsesDatabase = config('session.driver') === 'database';
        $cacheUsesDatabase = config('cache.default') === 'database';

        if (! $sessionUsesDatabase && ! $cacheUsesDatabase) {
            return false;
        }

        try {
            if (
                $sessionUsesDatabase
                && ! Schema::hasTable((string) config('session.table', 'sessions'))
            ) {
                return true;
            }

            if (
                $cacheUsesDatabase
                && ! Schema::hasTable((string) config('cache.stores.database.table', 'cache'))
            ) {
                return true;
            }
        } catch (Throwable) {
            return true;
        }

        return false;
    }
}
