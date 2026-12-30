<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'programme_id',
    'code',
    'title',
    'credit_units',
    'level',
    'semester',
    'is_elective',
    'is_active',
])]
class Course extends Model
{
    use Auditable;

    protected string $auditModule = 'courses';

    protected function casts(): array
    {
        return [
            'credit_units' => 'integer',
            'level' => 'integer',
            'is_elective' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }
}
