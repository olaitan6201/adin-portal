<?php

namespace App\Services\Sso;

use Admin9\OidcServer\Authentication\ReauthenticationChallenge;
use Illuminate\Http\Request;

class OidcChallengeSession
{
    public const SESSION_KEY = 'oidc.reauthentication_challenge';

    public function put(Request $request, ReauthenticationChallenge $challenge): void
    {
        $request->session()->put(self::SESSION_KEY, [
            'transaction_id' => $challenge->transactionId,
            'token' => $challenge->token,
            'guard' => $challenge->guard,
            'expected_identity' => $challenge->expectedIdentity,
            'issued_at' => $challenge->issuedAt,
            'expires_at' => $challenge->expiresAt,
        ]);
    }

    public function pending(Request $request): ?ReauthenticationChallenge
    {
        $data = $request->session()->get(self::SESSION_KEY);

        if (! is_array($data)) {
            return null;
        }

        $required = [
            'transaction_id',
            'token',
            'guard',
            'expected_identity',
            'issued_at',
            'expires_at',
        ];

        foreach ($required as $key) {
            if (! array_key_exists($key, $data)) {
                return null;
            }
        }

        if (! is_string($data['transaction_id']) || ! is_string($data['token']) || ! is_string($data['guard'])) {
            return null;
        }

        if (! is_int($data['issued_at']) || ! is_int($data['expires_at'])) {
            return null;
        }

        if ($data['expected_identity'] !== null && ! is_array($data['expected_identity'])) {
            return null;
        }

        return new ReauthenticationChallenge(
            transactionId: $data['transaction_id'],
            token: $data['token'],
            guard: $data['guard'],
            expectedIdentity: $data['expected_identity'],
            issuedAt: $data['issued_at'],
            expiresAt: $data['expires_at'],
        );
    }

    public function forget(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }
}
