<?php

namespace App\Repositories;

use App\Models\Cohort;
use App\Models\Country;
use App\Models\Lga;
use App\Models\State;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Collection;

class LookupRepository
{
    public function getActiveCountries(): Collection
    {
        return Country::where('is_active', true)->orderByRaw("name = 'Nigeria' DESC")->orderBy('name')->get();
    }

    public function getNigeriaId(): ?int
    {
        return Country::where('name', 'Nigeria')->value('id');
    }

    public function getStatesByCountry(?int $countryId): Collection
    {
        if (!$countryId) {
            return new Collection();
        }

        return State::where('country_id', $countryId)->where('is_active', true)->orderBy('name')->get();
    }

    public function getLgasByState(?int $stateId): Collection
    {
        if (!$stateId) {
            return new Collection();
        }

        return Lga::where('state_id', $stateId)->where('is_active', true)->orderBy('name')->get();
    }

    public function getActiveSubjects(): Collection
    {
        return Subject::where('is_active', true)->orderBy('name')->get();
    }

    public function getActiveCohorts(int $academicSessionId): Collection
    {
        return Cohort::where('academic_session_id', $academicSessionId)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();
    }
}
