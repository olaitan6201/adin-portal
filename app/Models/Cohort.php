<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'academic_session_id',
    'name',
    'code',
    'application_opens_at',
    'application_closes_at',
    'starts_at',
    'ends_at',
    'is_active',
])]
class Cohort extends Model
{
    use Auditable;

    protected string $auditModule = 'cohorts';

    protected function casts(): array
    {
        return [
            'application_opens_at' => 'date',
            'application_closes_at' => 'date',
            'starts_at' => 'date',
            'ends_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function studentRecords(): HasMany
    {
        return $this->hasMany(StudentRecord::class);
    }

    public function scopeOpenForAdmission($query)
    {
        return $query->where('is_active', true);
    }
}
