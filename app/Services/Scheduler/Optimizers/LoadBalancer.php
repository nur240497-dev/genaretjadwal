<?php

namespace App\Services\Scheduler\Optimizers;

class LoadBalancer
{
    protected $config;
    protected $teacherLoads = []; // [teacher_id][day] => total_jp

    public function __construct($config)
    {
        $this->config = $config;
    }

    /**
     * Calculate load distribution untuk teacher
     * Tujuan: merata-ratakan JP ke semua hari (6 hari aktif default)
     */
    public function calculateOptimalDistribution($teacher, $totalJp, $availableDays = 6)
    {
        $targetDays = $this->config['target_days_distribution'] ?? 6;
        $maxPerDay = $this->config['max_meetings_per_day'] ?? 2;
        
        $jpPerDay = ceil($totalJp / $targetDays);
        $distribution = [];

        // Ensure tidak melampaui max per day
        if ($jpPerDay > ($maxPerDay * 2)) { // 2 meetings × 2 JP per meeting
            $jpPerDay = $maxPerDay * 2;
        }

        // Distribute ke available days
        $remaining = $totalJp;
        for ($day = 1; $day <= $availableDays && $remaining > 0; $day++) {
            $allocation = min($jpPerDay, $remaining);
            $distribution[$day] = $allocation;
            $remaining -= $allocation;
        }

        return $distribution;
    }

    /**
     * Track current load per teacher per day
     */
    public function addLoad($teacherId, $day, $jp)
    {
        if (!isset($this->teacherLoads[$teacherId])) {
            $this->teacherLoads[$teacherId] = [];
        }
        
        if (!isset($this->teacherLoads[$teacherId][$day])) {
            $this->teacherLoads[$teacherId][$day] = 0;
        }

        $this->teacherLoads[$teacherId][$day] += $jp;
    }

    /**
     * Get current load
     */
    public function getLoad($teacherId, $day = null)
    {
        if (!isset($this->teacherLoads[$teacherId])) {
            return 0;
        }

        if ($day === null) {
            return array_sum($this->teacherLoads[$teacherId]);
        }

        return $this->teacherLoads[$teacherId][$day] ?? 0;
    }

    /**
     * Find best day untuk place block
     * Strategy: pilih hari dengan load paling rendah
     */
    public function findBestDay($teacherId, $blockSize)
    {
        if (!isset($this->teacherLoads[$teacherId])) {
            return 1; // Default: hari 1 (Senin)
        }

        $targetDays = $this->config['target_days_distribution'] ?? 6;
        $bestDay = 1;
        $lowestLoad = PHP_INT_MAX;

        for ($day = 1; $day <= $targetDays; $day++) {
            $currentLoad = $this->teacherLoads[$teacherId][$day] ?? 0;
            
            // Check apakah bisa tambah block ini
            $maxPerDay = ($this->config['max_meetings_per_day'] ?? 2) * 2; // 2 meetings × 2 JP
            if ($currentLoad + $blockSize <= $maxPerDay) {
                if ($currentLoad < $lowestLoad) {
                    $lowestLoad = $currentLoad;
                    $bestDay = $day;
                }
            }
        }

        return $bestDay;
    }

    /**
     * Calculate load balance score
     * Semakin rendah (merata), semakin baik score
     */
    public function calculateBalanceScore($teacherId)
    {
        if (!isset($this->teacherLoads[$teacherId])) {
            return 0;
        }

        $loads = array_values($this->teacherLoads[$teacherId]);
        if (count($loads) === 0) {
            return 0;
        }

        $average = array_sum($loads) / count($loads);
        $variance = 0;

        foreach ($loads as $load) {
            $variance += pow($load - $average, 2);
        }

        $stdDev = sqrt($variance / count($loads));
        
        // Lower std dev = better balance
        // Score: 1000 - (std dev * 100), capped at 0-1000
        return max(0, min(1000, 1000 - ($stdDev * 100)));
    }

    /**
     * Reset loads untuk recalculation
     */
    public function reset()
    {
        $this->teacherLoads = [];
    }

    /**
     * Get all loads
     */
    public function getLoadBreakdown($teacherId)
    {
        return $this->teacherLoads[$teacherId] ?? [];
    }
}
