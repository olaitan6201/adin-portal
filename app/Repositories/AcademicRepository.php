<?php

namespace App\Repositories;

use App\Models\AcademicSession;
use App\Models\Cohort;
use App\Models\Level;
use App\Models\Programme;
use Illuminate\Database\Eloquent\Collection;

class AcademicRepository
{
    public function getCurrentOpenSession(): ?AcademicSession
    {
        return AcademicSession::where('is_current', true)
            ->where('admissions_open', true)
            ->first();
    }

    public function getDefaultOpenProgrammeId(): ?int
    {
        return Programme::where('is_open_for_admission', true)->value('id');
    }

    public function isProgrammeOpen(int $programmeId): bool
    {
        return Programme::where('id', $programmeId)
            ->where('is_open_for_admission', true)
            ->exists();
    }

    public function getOpenProgrammes(): Collection
    {
        return Programme::with('department.faculty')
            ->where('is_open_for_admission', true)
            ->orderBy('name')
            ->get();
    }

    public function getCohorts(): Collection
    {
        return Cohort::orderByDesc('id')->get();
    }

    public function getLevels(): Collection
    {
        return Level::orderBy('code')->get();
    }
}
