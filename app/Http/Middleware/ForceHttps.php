<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->environment('production') || $request->isSecure()) {
            return $next($request);
        }

        $appUrl = parse_url((string) config('app.url'));
        if (($appUrl['scheme'] ?? null) !== 'https' || empty($appUrl['host'])) {
            return response('HTTPS is required. Configure APP_URL with the public HTTPS URL.', 503);
        }

        $port = isset($appUrl['port']) && (int) $appUrl['port'] !== 443 ? ':'.$appUrl['port'] : '';
        $basePath = rtrim((string) ($appUrl['path'] ?? ''), '/');
        $target = 'https://'.$appUrl['host'].$port.$basePath.$request->getRequestUri();

        return redirect()->to($target, 308);
    }
}
