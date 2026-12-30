<?php

namespace App\Models;

use App\Casts\UppercaseCast;
use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'application_number',
    'user_id',
    'academic_session_id',
    'first_choice_programme_id',
    'second_choice_programme_id',
    'approved_programme_id',
    'first_name',
    'middle_name',
    'last_name',
    'date_of_birth',
    'gender',
    'nin',
    'cohort_id',
    'state_id',
    'lga_id',
    'residential_address',
    'next_of_kin_name',
    'next_of_kin_phone',
    'next_of_kin_relationship',
    'next_of_kin_address',
    'entry_mode',
    'whatsapp_number',
    'country_id',
    'nationality',
    'qualifications_data',
    'status',
    'rejection_reason',
    'assigned_adviser_id',
    'assigned_at',
    'submitted_at',
    'verified_by',
    'verified_at',
    'offered_at',
    'accepted_at',
    'cleared_at',
    'enrolled_at',
])]
class Application extends Model
{
    use Auditable;

    protected string $auditModule = 'admissions';

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'qualifications_data' => 'array',
            'status' => ApplicationStatus::class,
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'offered_at' => 'datetime',
            'accepted_at' => 'datetime',
            'cleared_at' => 'datetime',
            'enrolled_at' => 'datetime',
            'assigned_at' => 'datetime',
            'first_name' => UppercaseCast::class,
            'middle_name' => UppercaseCast::class,
            'last_name' => UppercaseCast::class,
            'residential_address' => UppercaseCast::class,
            'next_of_kin_name' => UppercaseCast::class,
            'next_of_kin_relationship' => UppercaseCast::class,
            'next_of_kin_address' => UppercaseCast::class,
            'rejection_reason' => UppercaseCast::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Application $application) {
            if (empty($application->application_number)) {
                $year = date('Y');
                $nextId = (static::max('id') ?? 0) + 1;
                $application->application_number = sprintf('ADIN-%s-%05d', $year, $nextId);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    public function firstChoiceProgramme(): BelongsTo
    {
        return $this->belongsTo(Programme::class, 'first_choice_programme_id');
    }

    public function secondChoiceProgramme(): BelongsTo
    {
        return $this->belongsTo(Programme::class, 'second_choice_programme_id');
    }

    public function approvedProgramme(): BelongsTo
    {
        return $this->belongsTo(Programme::class, 'approved_programme_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function clearance(): HasOne
    {
        return $this->hasOne(ClearanceRecord::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function lgaRecord(): BelongsTo
    {
        return $this->belongsTo(Lga::class, 'lga_id');
    }

    public function studentRecord(): HasOne
    {
        return $this->hasOne(StudentRecord::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->middle_name} {$this->last_name}");
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [
            ApplicationStatus::DRAFT,
            ApplicationStatus::REJECTED,
        ], true);
    }

    public function hasPaid(PaymentType $type): bool
    {
        return $this->payments()
            ->where('payment_type', $type)
            ->where('status', PaymentStatus::SUCCESS)
            ->exists();
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function assignedAdviser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_adviser_id');
    }

    public function assignmentLogs(): HasMany
    {
        return $this->hasMany(ApplicationAssignmentLog::class)->latest('id');
    }
}
