<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'short_year', 'is_current', 'admissions_open'])]
class AcademicSession extends Model
{
    use Auditable;

    protected string $auditModule = 'academicSessions';

    protected function casts(): array
    {
        return [
            'is_current' => 'boolean',
            'admissions_open' => 'boolean',
        ];
    }

    public static function current(): ?self
    {
        return static::where('is_current', true)->first();
    }

    public function cohorts(): HasMany
    {
        return $this->hasMany(Cohort::class);
    }

    public function activeCohorts(): HasMany
    {
        return $this->hasMany(Cohort::class)
            ->where('is_active', true)
            ->orderBy('id');
    }
}
