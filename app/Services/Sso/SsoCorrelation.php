<?php

namespace App\Services\Sso;

use Illuminate\Support\Str;

class SsoCorrelation
{
    public const ATTRIBUTE = 'sso.correlation_id';

    public const HEADER = 'X-Correlation-ID';

    public function current(): string
    {
        if (! app()->bound('request')) {
            return (string) Str::uuid7();
        }

        $request = request();
        $existing = $request->attributes->get(self::ATTRIBUTE);
        if (is_string($existing) && $existing !== '') {
            return $existing;
        }

        $header = $request->headers->get(self::HEADER);
        $id = is_string($header) && preg_match('/\A[A-Za-z0-9._-]{8,64}\z/', $header)
            ? $header
            : (string) Str::uuid7();
        $request->attributes->set(self::ATTRIBUTE, $id);

        return $id;
    }
}
