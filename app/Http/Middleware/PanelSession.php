<?php

namespace App\Http\Middleware;

use App\Sessions;
use Closure;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PanelSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $panel = $request->routeIs('filament.admin.*');
        if (! $panel && ! $request->routeIs('*livewire.update', 'livewire.upload-file', 'livewire.preview-file')) {
            return $next($request);
        }

        abort_unless($request->getHost() === config('foundation.staff'), 404);
        if ($panel && $request->isMethod('GET') && ! $request->user('staff')) {
            return redirect('/staff');
        }

        return app(AuthenticatedSession::class)->handle($request, function (Request $request) use ($next, $panel): Response {
            if ($request->routeIs('filament.admin.auth.logout')) {
                app(Sessions::class)->end($request);

                return redirect('/staff');
            }

            return $panel ? app(Authenticate::class)->handle($request, $next) : $next($request);
        });
    }
}
