<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgrammeCourseAdviser extends Model
{
    use Auditable;

    protected string $auditModule = 'courseAdvisers';

    protected $fillable = [
        'user_id',
        'programme_id',
        'level',
        'academic_session_id',
        'whatsapp_numbers',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'whatsapp_numbers' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }
}
