<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'application_id',
    'from_adviser_id',
    'to_adviser_id',
    'assigned_by_id',
    'action',
    'reason',
])]
class ApplicationAssignmentLog extends Model
{
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function fromAdviser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_adviser_id');
    }

    public function toAdviser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_adviser_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_id');
    }
}
