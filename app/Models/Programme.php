<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'department_id',
    'name',
    'code',
    'award_type',
    'duration_years',
    'entry_requirements',
    'is_open_for_admission',
])]
class Programme extends Model
{
    use Auditable;

    protected string $auditModule = 'programmes';

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
