<?php

namespace App\Http\Middleware;

use App\Audit;
use App\CloudflareAccessVerifier;
use App\ReleaseReadiness;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Surface
{
    public function handle(Request $r, Closure $next): Response
    {
        $host = $r->getHost();
        $staff = $host === config('foundation.staff');
        if (! $staff && $host !== config('foundation.customer') && $host !== config('foundation.api')) {
            return response('', 404, ['Cache-Control' => 'no-store']);
        }
        abort_unless($r->isSecure() && count(array_unique([config('foundation.staff'), config('foundation.customer'), config('foundation.api')])) === 3, 403);
        if (! (app()->runningInConsole() && app()->runningUnitTests()) && (config('foundation.enabled') !== true || app(ReleaseReadiness::class)->issues() !== [])) {
            return response('Service unavailable', 503, ['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex']);
        }
        abort_if($r->is('filament/*') || (! $staff && $r->is('livewire-*/*', 'livewire/*')), 404);
        $r->headers->set('Accept', 'application/json');
        if ($staff) {
            $claims = app(CloudflareAccessVerifier::class)->verify((string) $r->header('Cf-Access-Jwt-Assertion'), config('foundation.issuer'), config('foundation.audience'));
            if (! is_string($claims->email ?? null) || ! filter_var($claims->email, FILTER_VALIDATE_EMAIL)) {
                Audit::record(null, 'edge.denied', 'staff', 'unknown');
                abort(403);
            }
            $r->attributes->set('edge', strtolower($claims->email));
        }
        config(['session.cookie' => $staff ? '__Host-genz_staff' : '__Host-genz_customer', 'session.domain' => null, 'session.path' => '/', 'session.secure' => true, 'session.http_only' => true, 'session.same_site' => $staff ? 'strict' : 'lax']);
        if ($host !== config('foundation.api')) {
            app('session')->driver()->setName(config('session.cookie'));
        }

        $response = $next($r);
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
