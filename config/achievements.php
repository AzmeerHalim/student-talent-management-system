<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Achievement scoring
    |--------------------------------------------------------------------------
    |
    | Map of achievement.level -> base participation points. Used by both:
    |   - AchievementController::approve (self-submitted achievements)
    |   - Coordinator\ParticipationApprovalController::approve
    |     (auto-creates an achievement row when a participation is approved)
    |
    */

    'scores' => [
        'faculty' => 5,
        'university' => 10,
        'national' => 20,
        'international' => 30,
    ],

    'outcome_bonuses' => [
        'participation' => 0,
        'bronze' => 5,
        'silver' => 10,
        'gold' => 15,
    ],

    /*
    |--------------------------------------------------------------------------
    | Activity level -> achievement level
    |--------------------------------------------------------------------------
    |
    | When the coordinator approves a participation, the system auto-creates
    | an achievement row using this map. The activities table has an extra
    | 'state' level that uses university-level achievement points.
    |
    */

    'activity_to_achievement_level' => [
        'faculty' => 'faculty',
        'university' => 'university',
        'state' => 'university',
        'national' => 'national',
        'international' => 'international',
    ],

    'default_score' => 0,
];
