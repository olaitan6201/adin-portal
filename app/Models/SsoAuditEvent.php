<?php

namespace App\Models;

use App\Enums\Sso\SsoAuditEventType;
use App\Enums\Sso\SsoAuditOutcome;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SsoAuditEvent extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'event',
        'outcome',
        'reason',
        'subject',
        'client_id',
        'correlation_id',
        'metadata',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'event' => SsoAuditEventType::class,
            'outcome' => SsoAuditOutcome::class,
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
