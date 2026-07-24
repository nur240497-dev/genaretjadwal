<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GenerateRuleSet extends Model
{
    protected $table = 'generate_rule_sets';
    protected $fillable = [
        'name',
        'description',
        'min_jp_per_meeting',
        'max_jp_per_meeting',
        'max_meetings_per_day',
        'target_jtm_sertifikasi',
        'target_jtm_honorer',
        'enable_load_balancing',
        'target_days_distribution',
        'priority_no_conflicts',
        'priority_load_balance',
        'priority_block_continuity',
        'priority_min_teacher_moves',
        'priority_sequential_slots',
        'strategy',
        'max_backtrack_attempts',
        'timeout_seconds',
        'enable_detailed_log',
        'save_all_solutions',
        'is_active',
        'created_by',
        'notes',
    ];

    protected $casts = [
        'min_jp_per_meeting' => 'integer',
        'max_jp_per_meeting' => 'integer',
        'max_meetings_per_day' => 'integer',
        'target_jtm_sertifikasi' => 'integer',
        'target_jtm_honorer' => 'integer',
        'enable_load_balancing' => 'boolean',
        'target_days_distribution' => 'integer',
        'priority_no_conflicts' => 'integer',
        'priority_load_balance' => 'integer',
        'priority_block_continuity' => 'integer',
        'priority_min_teacher_moves' => 'integer',
        'priority_sequential_slots' => 'integer',
        'max_backtrack_attempts' => 'integer',
        'timeout_seconds' => 'integer',
        'enable_detailed_log' => 'boolean',
        'save_all_solutions' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Static method untuk get active ruleset
    public static function getActive()
    {
        return self::where('is_active', true)->first() ?? self::getDefault();
    }

    // Default ruleset untuk Madrasah
    public static function getDefault()
    {
        return self::firstOrCreate(
            ['name' => 'Default Madrasah'],
            [
                'description' => 'Aturan penjadwalan default untuk Madrasah',
                'min_jp_per_meeting' => 2,
                'max_jp_per_meeting' => 2,
                'max_meetings_per_day' => 2,
                'target_jtm_sertifikasi' => 24,
                'target_jtm_honorer' => 6,
                'enable_load_balancing' => true,
                'target_days_distribution' => 6,
                'priority_no_conflicts' => 1000,
                'priority_load_balance' => 800,
                'priority_block_continuity' => 800,
                'priority_min_teacher_moves' => 500,
                'priority_sequential_slots' => 600,
                'strategy' => 'balanced',
                'max_backtrack_attempts' => 10000,
                'timeout_seconds' => 300,
                'enable_detailed_log' => true,
                'save_all_solutions' => false,
                'is_active' => true,
            ]
        );
    }
}
