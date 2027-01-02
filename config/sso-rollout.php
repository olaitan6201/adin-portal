<?php

$cohortCsv = env('SSO_ROLLOUT_LMS_COHORT_IDS', '');
$cohortIds = [];

if (is_string($cohortCsv) && $cohortCsv !== '') {
    foreach (explode(',', $cohortCsv) as $value) {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1 || (string) $id !== $value) {
            $cohortIds = [];
            break;
        }

        $cohortIds[] = $id;
    }
}

return [
    'applications' => [
        'lms' => [
            'label' => 'Adin LMS',
            'implemented' => true,
            'enabled' => filter_var(env('SSO_ROLLOUT_LMS_ENABLED', false), FILTER_VALIDATE_BOOL),
            'client_names' => array_values(array_filter(array_map(
                'trim',
                explode(',', (string) env('SSO_ROLLOUT_LMS_CLIENT_NAMES', env('OIDC_LMS_CLIENT_NAME', '')))
            ))),
            'client_ids' => array_values(array_filter(array_map(
                'trim',
                explode(',', (string) env('SSO_ROLLOUT_LMS_CLIENT_IDS', ''))
            ))),
            'entry_url' => env('SSO_ROLLOUT_LMS_ENTRY_URL'),
            'cohort_ids' => $cohortIds,
        ],

    ],
];
