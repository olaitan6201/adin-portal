<?php

namespace App\Services\Sso;

class StudentApplicationLinks
{
    public function __construct(private ApplicationRolloutPolicy $policy) {}

    /**
     * @return list<array{key: string, label: string, url: string}>
     */
    public function forStudent(StudentIdentity $student): array
    {
        $links = [];

        foreach (array_keys((array) config('sso-rollout.applications', [])) as $applicationKey) {
            if (! is_string($applicationKey)) {
                continue;
            }

            $activation = $this->policy->activateForApplication($applicationKey, $student->cohortId);
            if ($activation->allowed && $activation->entryUrl !== null) {
                $links[] = [
                    'key' => $applicationKey,
                    'label' => (string) $activation->label,
                    'url' => $activation->entryUrl,
                ];
            }
        }

        return $links;
    }
}
