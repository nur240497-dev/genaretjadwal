<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Scheduler Configuration
    |--------------------------------------------------------------------------
    |
    | Konfigurasi default untuk Scheduler Engine.
    | Dapat di-override melalui GenerateRuleSet di database.
    |
    */

    'default_ruleset' => env('SCHEDULER_DEFAULT_RULESET', 'Default Madrasah'),

    'constraints' => [
        'min_jp_per_meeting' => env('SCHEDULER_MIN_JP_PER_MEETING', 2),
        'max_jp_per_meeting' => env('SCHEDULER_MAX_JP_PER_MEETING', 2),
        'max_meetings_per_day' => env('SCHEDULER_MAX_MEETINGS_PER_DAY', 2),
    ],

    'targets' => [
        'jtm_sertifikasi' => env('SCHEDULER_JTM_SERTIFIKASI', 24),
        'jtm_honorer' => env('SCHEDULER_JTM_HONORER', 6),
    ],

    'optimization' => [
        'enable_load_balancing' => env('SCHEDULER_LOAD_BALANCING', true),
        'target_days_distribution' => env('SCHEDULER_TARGET_DAYS', 6),
        'strategy' => env('SCHEDULER_STRATEGY', 'balanced'), // balanced, efficiency, fairness
    ],

    'weights' => [
        'no_conflicts' => env('SCHEDULER_WEIGHT_CONFLICTS', 1000),
        'load_balance' => env('SCHEDULER_WEIGHT_BALANCE', 800),
        'block_continuity' => env('SCHEDULER_WEIGHT_CONTINUITY', 800),
        'min_teacher_moves' => env('SCHEDULER_WEIGHT_MOVES', 500),
        'sequential_slots' => env('SCHEDULER_WEIGHT_SEQUENTIAL', 600),
    ],

    'engine' => [
        'max_backtrack_attempts' => env('SCHEDULER_MAX_BACKTRACK', 10000),
        'timeout_seconds' => env('SCHEDULER_TIMEOUT', 300),
        'enable_detailed_log' => env('SCHEDULER_DETAILED_LOG', true),
        'save_all_solutions' => env('SCHEDULER_SAVE_ALL_SOLUTIONS', false),
    ],
];
