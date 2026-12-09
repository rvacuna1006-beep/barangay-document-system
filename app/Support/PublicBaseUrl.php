<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

final class PublicBaseUrl
{
    /** Validate just the HTTPS origin, not any application path or user input parameters. */
    public static function normalize(string $raw): string
    {
        $url = trim($raw);
        if (strlen($url) > 255 || !filter_var($url, FILTER_VALIDATE_URL)) {
            throw ValidationException::withMessages(['qr_public_url' => 'Enter a complete valid public HTTPS website address.']);
        }
        $parts = parse_url($url);
        if (!$parts || strtolower($parts['scheme'] ?? '') !== 'https'
            || !isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['path']) && !in_array($parts['path'], ['', '/'], true)
            || isset($parts['query']) || isset($parts['fragment'])
            || isset($parts['port']) && $parts['port'] !== 443) {
            throw ValidationException::withMessages(['qr_public_url' => 'Use only a public HTTPS base address; do not add /request, a port, or query parameters.']);
        }
        $host = strtolower($parts['host']);
        if (in_array($host, ['localhost','127.0.0.1','0.0.0.0','::1'], true)
            || !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || !str_contains($host, '.')) {
            throw ValidationException::withMessages(['qr_public_url' => 'Use a real public HTTPS domain rather than a localhost or private network address.']);
        }
        return 'https://'.$host;
    }
}
