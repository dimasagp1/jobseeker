<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ListReturnRedirect
{
    public static function to(Request $request, string $fallbackRoute, string $listPath): RedirectResponse
    {
        $normalizedPath = '/' . trim($listPath, '/');
        if ($normalizedPath === '//') {
            $normalizedPath = '/';
        }

        $returnUrl = $request->input('return_url');
        if (is_string($returnUrl) && self::isSafeListUrl($returnUrl, $normalizedPath)) {
            return redirect()->to($returnUrl);
        }

        $referer = $request->headers->get('referer');
        if (is_string($referer) && $referer !== '') {
            $parsed = parse_url($referer);
            $refererHost = $parsed['host'] ?? null;
            $refererPath = isset($parsed['path']) ? '/' . trim($parsed['path'], '/') : '/';
            if ($refererPath === '//') {
                $refererPath = '/';
            }

            if ($refererHost === $request->getHost() && $refererPath === $normalizedPath && !empty($parsed['query'])) {
                return redirect()->to($normalizedPath . '?' . $parsed['query']);
            }
        }

        return redirect()->route($fallbackRoute);
    }

    private static function isSafeListUrl(string $url, string $normalizedPath): bool
    {
        if (str_starts_with($url, '//') || str_contains($url, "\r") || str_contains($url, "\n")) {
            return false;
        }

        return $url === $normalizedPath || str_starts_with($url, $normalizedPath . '?');
    }
}
