<?php

namespace App\Services\Sso;

use Admin9\OidcServer\Services\PassportKeys;
use Illuminate\Support\Facades\DB;

class SsoOperationsHealth
{
    public function snapshot(int $windowMinutes = 15): array
    {
        $window = max(1, min(1440, $windowMinutes));
        $since = now()->subMinutes($window);
        $rows = DB::table('sso_audit_events')
            ->where('created_at', '>=', $since)
            ->select('event', 'outcome', DB::raw('count(*) as total'))
            ->groupBy('event', 'outcome')
            ->get();

        $count = function (string $event, ?string $outcome = null) use ($rows): int {
            return (int) $rows
                ->filter(fn ($row): bool => $row->event === $event
                    && ($outcome === null || $row->outcome === $outcome))
                ->sum('total');
        };

        $signals = [
            'total_events' => (int) $rows->sum('total'),
            'authorization_issued' => $count('authorization_issued', 'success'),
            'authorization_denied' => $count('authorization_denied'),
            'authorization_unavailable' => $count('authorization_unavailable'),
            'token_exchanged' => $count('token_exchanged', 'success'),
            'token_exchange_failed' => $count('token_exchange_failed'),
            'userinfo_accessed' => $count('userinfo_accessed', 'success'),
            'userinfo_denied' => $count('userinfo_denied'),
            'security_events' => $count('security_event'),
            'sessions_terminated' => $count('session_terminated'),
            'logouts' => $count('logout'),
            'configuration_changes' => $count('configuration_changed'),
            'dependency_failures' => $count('dependency_failure'),
        ];

        $keyStatus = $this->signingKeyStatus();
        $alerts = $this->alerts($signals, $keyStatus);
        $status = $keyStatus !== 'ready' ? 'unhealthy' : ($alerts === [] ? 'ok' : 'degraded');

        return [
            'status' => $status,
            'window_minutes' => $window,
            'generated_at' => now()->toIso8601String(),
            'signing_key' => $keyStatus,
            'signals' => $signals,
            'alerts' => $alerts,
            'alert_route' => (string) config('sso-operations.alerts.route', 'sso-log'),
            'responsible_responder' => (string) config('sso-operations.alerts.responsible_responder', 'E-Portal operations on-call'),
        ];
    }

    private function signingKeyStatus(): string
    {
        try {
            $keys = app(PassportKeys::class);
            $private = $keys->key('private')->contents();
            $public = $keys->key('public')->contents();
            $parsed = openssl_pkey_get_public($public);

            return $private !== '' && $parsed !== false ? 'ready' : 'unavailable';
        } catch (\Throwable) {
            return 'unavailable';
        }
    }

    private function alerts(array $signals, string $keyStatus): array
    {
        $alerts = [];
        if ($keyStatus !== 'ready') {
            $alerts[] = 'signing_key_unavailable';
        }

        $thresholds = [
            'eligibility_dependency_failure' => ['dependency_failures', 'dependency_failure_threshold', 1],
            'token_exchange_failure' => ['token_exchange_failed', 'token_exchange_failure_threshold', 5],
            'authorization_denial_spike' => ['authorization_denied', 'authorization_denial_threshold', 20],
        ];

        foreach ($thresholds as $alert => [$signal, $configKey, $default]) {
            $threshold = max(1, (int) config("sso-operations.alerts.{$configKey}", $default));
            if ($signals[$signal] >= $threshold) {
                $alerts[] = $alert;
            }
        }

        return $alerts;
    }
}
