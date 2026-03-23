<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureCanonicalHost
{
    public function handle(Request $request, Closure $next)
    {
        if (!app()->environment('local') || !in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $configuredUrl = canonicalAppUrl();
        $configuredParts = parse_url($configuredUrl);
        $currentParts = parse_url($request->fullUrl());

        if (!$configuredParts || !$currentParts) {
            return $next($request);
        }

        $configuredHost = $configuredParts['host'] ?? null;
        $currentHost = $currentParts['host'] ?? null;

        if (!$configuredHost || !$currentHost) {
            return $next($request);
        }

        $isLocalAlias = in_array($configuredHost, ['127.0.0.1', 'localhost'], true)
            && in_array($currentHost, ['127.0.0.1', 'localhost'], true);

        $configuredPort = $configuredParts['port'] ?? null;
        $currentPort = $currentParts['port'] ?? null;

        if ($isLocalAlias && ($configuredHost !== $currentHost || $configuredPort !== $currentPort)) {
            $canonicalUrl = $configuredUrl . '/' . ltrim($request->getRequestUri(), '/');

            return redirect()->to($canonicalUrl, 302);
        }

        return $next($request);
    }
}
