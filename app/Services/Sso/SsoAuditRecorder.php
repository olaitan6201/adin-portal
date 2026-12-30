<?php

namespace App\Services\Sso;

use App\Enums\Sso\SsoAuditEventType;
use App\Enums\Sso\SsoAuditOutcome;
use App\Models\SsoAuditEvent;
use Illuminate\Support\Facades\Log;

class SsoAuditRecorder
{
    private const ALLOWED_METADATA = [
        'stage',
        'attempts',
        'retry_delay_ms',
        'timeout_ms',
        'http_status',
        'client_key',
        'secret_rotated',
        'created',
        'changed_fields',
        'scope_count',
    ];

    public function __construct(private SsoCorrelation $correlation) {}

    public function record(
        SsoAuditEventType $event,
        SsoAuditOutcome $outcome,
        ?string $subject = null,
        ?string $clientId = null,
        ?string $reason = null,
        array $metadata = [],
    ): SsoAuditEvent {
        $correlationId = $this->correlation->current();
        $safeReason = $this->safeToken($reason, 80);
        $safeClientId = $this->safeToken($clientId, 80);
        $safeMetadata = $this->safeMetadata($metadata);
        $safeSubject = $subject !== null && preg_match('/\A[A-Za-z0-9._-]{1,80}\z/', $subject) ? $subject : null;

        $record = SsoAuditEvent::query()->create([
            'event' => $event,
            'outcome' => $outcome,
            'reason' => $safeReason,
            'subject' => $safeSubject,
            'client_id' => $safeClientId,
            'correlation_id' => $correlationId,
            'metadata' => $safeMetadata === [] ? null : $safeMetadata,
            'created_at' => now(),
        ]);

        Log::channel('sso')->info($event->value, [
            'correlation_id' => $correlationId,
            'event' => $event->value,
            'outcome' => $outcome->value,
            'reason' => $safeReason,
            'subject' => $safeSubject,
            'client_id' => $safeClientId,
            'metadata' => $safeMetadata === [] ? null : $safeMetadata,
        ]);

        return $record;
    }

    private function safeToken(?string $value, int $maxLength): ?string
    {
        if ($value === null || ! preg_match('/\A[A-Za-z0-9._:-]{1,'.$maxLength.'}\z/', $value)) {
            return null;
        }

        return $value;
    }

    private function safeMetadata(array $metadata): array
    {
        $safe = [];

        foreach (self::ALLOWED_METADATA as $key) {
            if (! array_key_exists($key, $metadata)) {
                continue;
            }

            $value = $metadata[$key];
            if (is_bool($value) || is_int($value)) {
                $safe[$key] = $value;
            } elseif (is_string($value)) {
                $safe[$key] = $this->safeToken($value, 80);
            } elseif (is_array($value) && array_is_list($value)) {
                $safe[$key] = $this->safeList($value);
            }
        }

        return $safe;
    }

    private function safeList(array $values): array
    {
        $safe = [];

        foreach ($values as $value) {
            if (is_string($value) && preg_match('/\A[a-z_]{1,40}\z/', $value)) {
                $safe[] = $value;
            }
        }

        return array_values(array_unique($safe));
    }
}
