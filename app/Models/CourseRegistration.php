<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_record_id',
    'academic_session_id',
    'course_id',
    'semester',
    'level',
    'code',
    'title',
    'credit_units',
    'status',
    'registered_at',
])]
class CourseRegistration extends Model
{
    use Auditable;

    protected string $auditModule = 'courseRegistrations';

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'credit_units' => 'integer',
            'registered_at' => 'datetime',
        ];
    }

    public function studentRecord(): BelongsTo
    {
        return $this->belongsTo(StudentRecord::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
