<?php

namespace App\Services\Scheduler\Optimizers;

class SolutionScorer
{
    protected $config;
    protected $weights = [];

    public function __construct($config)
    {
        $this->config = $config;
        $this->initializeWeights();
    }

    /**
     * Initialize scoring weights dari config
     */
    protected function initializeWeights()
    {
        $this->weights = [
            'no_conflicts' => $this->config['priority_no_conflicts'] ?? 1000,
            'load_balance' => $this->config['priority_load_balance'] ?? 800,
            'block_continuity' => $this->config['priority_block_continuity'] ?? 800,
            'min_teacher_moves' => $this->config['priority_min_teacher_moves'] ?? 500,
            'sequential_slots' => $this->config['priority_sequential_slots'] ?? 600,
        ];
    }

    /**
     * Calculate total score untuk solusi
     */
    public function calculateScore($solution)
    {
        $score = 0;

        // 1. No conflicts score (binary)
        if ($this->validateNoConflicts($solution)) {
            $score += $this->weights['no_conflicts'];
        }

        // 2. Load balance score (0-1000)
        $balanceScore = $this->calculateLoadBalanceScore($solution);
        $score += ($balanceScore * $this->weights['load_balance']) / 1000;

        // 3. Block continuity score (0-100)
        $continuityScore = $this->calculateBlockContinuityScore($solution);
        $score += ($continuityScore * $this->weights['block_continuity']) / 100;

        // 4. Min teacher moves score (0-100)
        $movesScore = $this->calculateMinTeacherMovesScore($solution);
        $score += ($movesScore * $this->weights['min_teacher_moves']) / 100;

        // 5. Sequential slots score (0-100)
        $sequentialScore = $this->calculateSequentialSlotsScore($solution);
        $score += ($sequentialScore * $this->weights['sequential_slots']) / 100;

        return round($score, 2);
    }

    /**
     * Check: tidak ada conflicts
     */
    protected function validateNoConflicts($solution)
    {
        // Check teacher conflicts
        $teacherJadwal = [];
        foreach ($solution as $jadwal) {
            $key = $jadwal['teacher_id'] . '_' . $jadwal['day'] . '_' . $jadwal['jam'];
            if (isset($teacherJadwal[$key])) {
                return false; // Conflict detected
            }
            $teacherJadwal[$key] = true;
        }

        // Check rombel slot conflicts
        $slotJadwal = [];
        foreach ($solution as $jadwal) {
            for ($i = 0; $i < $jadwal['duration']; $i++) {
                $key = $jadwal['rombel_id'] . '_' . $jadwal['day'] . '_' . ($jadwal['jam'] + $i);
                if (isset($slotJadwal[$key])) {
                    return false; // Conflict detected
                }
                $slotJadwal[$key] = true;
            }
        }

        return true;
    }

    /**
     * Score: Load balance
     * Semakin merata, semakin tinggi score
     */
    protected function calculateLoadBalanceScore($solution)
    {
        $teacherLoads = [];
        foreach ($solution as $jadwal) {
            $key = $jadwal['teacher_id'] . '_' . $jadwal['day'];
            if (!isset($teacherLoads[$key])) {
                $teacherLoads[$key] = 0;
            }
            $teacherLoads[$key] += $jadwal['duration'];
        }

        if (empty($teacherLoads)) {
            return 0;
        }

        $loads = array_values($teacherLoads);
        $average = array_sum($loads) / count($loads);
        $variance = 0;

        foreach ($loads as $load) {
            $variance += pow($load - $average, 2);
        }

        $stdDev = sqrt($variance / count($loads));
        
        // Return score 0-1000 (lower stddev = higher score)
        return max(0, 1000 - ($stdDev * 100));
    }

    /**
     * Score: Block continuity
     * Banyak blok 2JP berturut-turut, semakin tinggi score
     */
    protected function calculateBlockContinuityScore($solution)
    {
        $totalJp = 0;
        $jp2Blocks = 0;

        foreach ($solution as $jadwal) {
            $totalJp += $jadwal['duration'];
            if ($jadwal['duration'] === 2) {
                $jp2Blocks++;
            }
        }

        if ($totalJp === 0) {
            return 0;
        }

        // Score = (jumlah blok 2JP / total blok) × 100
        return ($jp2Blocks / count($solution)) * 100;
    }

    /**
     * Score: Minimal teacher movements
     * Guru stay di rombel yang sama, semakin tinggi score
     */
    protected function calculateMinTeacherMovesScore($solution)
    {
        $moves = 0;
        $previousRombel = null;
        $previousTeacher = null;

        foreach ($solution as $jadwal) {
            if ($previousTeacher === $jadwal['teacher_id']) {
                if ($previousRombel !== $jadwal['rombel_id']) {
                    $moves++;
                }
            }
            $previousTeacher = $jadwal['teacher_id'];
            $previousRombel = $jadwal['rombel_id'];
        }

        if (count($solution) === 0) {
            return 0;
        }

        // Score = (total - moves) / total × 100
        return ((count($solution) - $moves) / count($solution)) * 100;
    }

    /**
     * Score: Sequential slots
     * Slots terisi berurutan (tidak ada gap), semakin tinggi score
     */
    protected function calculateSequentialSlotsScore($solution)
    {
        $sequential = 0;
        $totalSlots = 0;

        foreach ($solution as $jadwal) {
            for ($i = 0; $i < $jadwal['duration']; $i++) {
                // Jika slot ada, increment
                $sequential++;
            }
            $totalSlots += $jadwal['duration'];
        }

        if ($totalSlots === 0) {
            return 0;
        }

        // Simplified: semua slot yang ada dianggap sequential
        return 100; // Can be enhanced with gap detection
    }

    /**
     * Compare 2 solutions, return the best one
     */
    public function selectBestSolution($solution1, $solution2)
    {
        $score1 = $this->calculateScore($solution1);
        $score2 = $this->calculateScore($solution2);

        return $score1 >= $score2 ? $solution1 : $solution2;
    }

    /**
     * Get weight breakdown
     */
    public function getWeights()
    {
        return $this->weights;
    }
}
