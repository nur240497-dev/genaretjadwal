<?php

namespace App\Services\Scheduler;

use App\Models\RombelMapel;
use App\Models\Ptk;
use App\Models\Rombel;
use App\Models\Hari;
use App\Models\Jam;
use App\Models\Jadwal;
use App\Models\JadwalDetail;
use App\Services\Scheduler\Validators\ConstraintValidator;
use App\Services\Scheduler\Generators\BlockGenerator;
use App\Services\Scheduler\Optimizers\LoadBalancer;
use App\Services\Scheduler\Optimizers\SolutionScorer;
use Illuminate\Support\Facades\Log;

class SchedulerEngineV2
{
    protected $config;
    protected $validator;
    protected $blockGenerator;
    protected $loadBalancer;
    protected $scorer;
    protected $attempts = 0;
    protected $maxAttempts;
    protected $timeout;
    protected $startTime;
    protected $bestSolution;
    protected $bestScore = 0;
    protected $debugLog = [];

    public function __construct($config = [])
    {
        $this->config = $config;
        $this->maxAttempts = $config['max_backtrack_attempts'] ?? 10000;
        $this->timeout = $config['timeout_seconds'] ?? 300;
        
        // Initialize services
        $this->validator = new ConstraintValidator($config);
        $this->blockGenerator = new BlockGenerator($config);
        $this->loadBalancer = new LoadBalancer($config);
        $this->scorer = new SolutionScorer($config);
    }

    /**
     * Main generate function
     * 
     * Steps:
     * 1. Build variable candidates (blocks per guru per rombel)
     * 2. Distribute blocks across days with LoadBalancer
     * 3. Try to place blocks with CSP + Backtracking
     * 4. Score solutions and pick the best
     * 5. Save to database
     */
    public function generate($tahunAjaran, $semester)
    {
        $this->startTime = microtime(true);
        $this->bestSolution = [];
        $this->bestScore = 0;
        $this->debugLog = [];

        try {
            $this->log('=== START GENERATE JADWAL ===');
            $this->log("Tahun: {$tahunAjaran}, Semester: {$semester}");
            $this->log('Config: ' . json_encode($this->config));

            // Step 1: Build variable candidates
            $this->log('\n--- STEP 1: Build Variable Candidates ---');
            $candidates = $this->buildVariableCandidates($tahunAjaran, $semester);
            $this->log("Total candidates: " . count($candidates));

            if (empty($candidates)) {
                throw new \Exception('Tidak ada candidate yang valid untuk generate');
            }

            // Step 2: Try to place candidates
            $this->log('\n--- STEP 2: Place Blocks dengan CSP ---');
            $solution = $this->placeBlocksWithCSP($candidates);

            // Step 3: Validate solution
            $this->log('\n--- STEP 3: Validate Solution ---');
            if (!$this->validateSolution($solution)) {
                throw new \Exception('Solusi tidak valid: ' . implode(', ', $this->validator->getErrors()));
            }

            // Step 4: Save to database
            $this->log('\n--- STEP 4: Save to Database ---');
            $jadwal = $this->saveSolution($solution, $tahunAjaran, $semester);

            $this->log('\n=== GENERATE COMPLETE ===');
            $this->log('Jadwal ID: ' . $jadwal->id);
            $this->log('Total details: ' . $jadwal->details()->count());
            $this->log('Best score: ' . $this->bestScore);
            $this->log('Attempts: ' . $this->attempts);
            $this->log('Time: ' . round(microtime(true) - $this->startTime, 2) . 's');

            return [
                'success' => true,
                'jadwal_id' => $jadwal->id,
                'score' => $this->bestScore,
                'attempts' => $this->attempts,
                'time_seconds' => round(microtime(true) - $this->startTime, 2),
                'debug' => $this->config['enable_detailed_log'] ? $this->debugLog : [],
            ];
        } catch (\Exception $e) {
            $this->log('ERROR: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'attempts' => $this->attempts,
                'time_seconds' => round(microtime(true) - $this->startTime, 2),
                'debug' => $this->config['enable_detailed_log'] ? $this->debugLog : [],
            ];
        }
    }

    /**
     * STEP 1: Build variable candidates
     * 
     * Return format:
     * [
     *   [
     *     'guru_id' => 1,
     *     'mapel_id' => 2,
     *     'rombel_id' => 10,
     *     'blocks' => [2, 2, 2],  // Total JP = 6, dipecah jadi 3 blok 2JP
     *     'day_distribution' => [1=>2, 2=>2, 3=>2],  // Spread ke hari 1,2,3
     *   ],
     *   ...
     * ]
     */
    protected function buildVariableCandidates($tahunAjaran, $semester)
    {
        $candidates = [];

        // Get all rombel_mapel assignments
        $assignments = RombelMapel::with('rombel', 'mapel', 'ptk')
            ->where('tahun_ajaran', $tahunAjaran)
            ->where('semester', $semester)
            ->get();

        foreach ($assignments as $assignment) {
            $jpPerWeek = $assignment->jp_per_minggu;
            $guru = $assignment->ptk;
            $mapel = $assignment->mapel;
            $rombel = $assignment->rombel;

            if ($jpPerWeek <= 0) continue;

            // Generate blocks dari JP
            $blocks = $this->blockGenerator->generateBlocks($jpPerWeek);
            $this->log("Guru: {$guru->name}, Mapel: {$mapel->name}, Rombel: {$rombel->name}, JP: {$jpPerWeek}, Blocks: " . implode('+', $blocks));

            // Calculate day distribution
            $dayDistribution = $this->loadBalancer->calculateOptimalDistribution(
                $guru,
                $jpPerWeek,
                $this->config['target_days_distribution'] ?? 6
            );

            $candidates[] = [
                'guru_id' => $guru->id,
                'guru' => $guru,
                'mapel_id' => $mapel->id,
                'mapel' => $mapel,
                'rombel_id' => $rombel->id,
                'rombel' => $rombel,
                'blocks' => $blocks,
                'day_distribution' => $dayDistribution,
                'total_jp' => $jpPerWeek,
            ];
        }

        return $candidates;
    }

    /**
     * STEP 2: Place blocks dengan CSP + Backtracking
     * 
     * Algoritma:
     * 1. Try place setiap candidate block
     * 2. Gunakan constraint validation
     * 3. Jika conflict, backtrack dan try alternatif
     * 4. Track solution terbaik
     */
    protected function placeBlocksWithCSP($candidates)
    {
        $solution = [];
        $scheduledData = [
            'teachers' => [],  // [teacher_id][day][jam] => booked
            'slots' => [],     // [rombel_id][day][jam] => booked
        ];

        $this->attempts = 0;

        return $this->backtrack($candidates, 0, $solution, $scheduledData);
    }

    /**
     * Backtracking algorithm
     */
    protected function backtrack($candidates, $candidateIndex, $solution, $scheduledData)
    {
        $this->attempts++;

        // Check timeout
        if (microtime(true) - $this->startTime > $this->timeout) {
            $this->log('WARNING: Timeout reached after ' . $this->attempts . ' attempts');
            return $solution;
        }

        // Check max attempts
        if ($this->attempts > $this->maxAttempts) {
            $this->log('WARNING: Max attempts reached');
            return $solution;
        }

        // Base case: all candidates processed
        if ($candidateIndex >= count($candidates)) {
            // Score this solution
            $score = $this->scorer->calculateScore($solution);
            $this->log("Candidate Solution #{$this->attempts}: Score = {$score}");

            if ($score > $this->bestScore) {
                $this->bestScore = $score;
                $this->bestSolution = $solution;
                $this->log("NEW BEST: Score = {$score}");
            }

            return $solution;
        }

        $candidate = $candidates[$candidateIndex];
        $blocks = $candidate['blocks'];
        $dayDist = $candidate['day_distribution'];

        // Try place each block for this candidate
        foreach ($blocks as $blockIndex => $blockSize) {
            // Find best day for this block
            $bestDay = $this->loadBalancer->findBestDay($candidate['guru_id'], $blockSize);

            // Try to place block
            $placed = $this->tryPlaceBlock(
                $candidate,
                $blockSize,
                $bestDay,
                $solution,
                $scheduledData
            );

            if ($placed) {
                // Continue dengan candidate berikutnya
                $result = $this->backtrack(
                    $candidates,
                    $candidateIndex + 1,
                    $solution,
                    $scheduledData
                );

                if ($result) {
                    return $result;
                }

                // Backtrack: remove last placement
                array_pop($solution);
            }
        }

        return [];
    }

    /**
     * Try place single block
     */
    protected function tryPlaceBlock($candidate, $blockSize, $day, &$solution, &$scheduledData)
    {
        // Find best jam untuk block
        $occupiedJams = $scheduledData['slots'][$candidate['rombel_id']][$day] ?? [];
        $bestJams = $this->blockGenerator->findBestSlots($blockSize, $day, array_keys($occupiedJams));

        if (empty($bestJams)) {
            return false; // Tidak ada slot available
        }

        $startJam = $bestJams[0];

        // Validate constraints
        if (!$this->validator->validateMinJpPerMeeting($blockSize)) {
            return false;
        }

        if (!$this->validator->validateMaxJpPerMeeting($blockSize)) {
            return false;
        }

        if (!$this->validator->validateTeacherConflict($day, $startJam, $candidate['guru'], $candidate['rombel'], $scheduledData)) {
            return false;
        }

        if (!$this->validator->validateSlotConflict($candidate['rombel'], $day, $startJam, $blockSize, $scheduledData)) {
            return false;
        }

        // Place block
        $placement = [
            'guru_id' => $candidate['guru_id'],
            'mapel_id' => $candidate['mapel_id'],
            'rombel_id' => $candidate['rombel_id'],
            'day' => $day,
            'jam' => $startJam,
            'duration' => $blockSize,
        ];

        $solution[] = $placement;

        // Mark as booked
        for ($i = 0; $i < $blockSize; $i++) {
            $currentJam = $startJam + $i;
            $scheduledData['teachers'][$candidate['guru_id']][$day][$currentJam] = true;
            $scheduledData['slots'][$candidate['rombel_id']][$day][$currentJam] = true;
        }

        // Update load balancer
        $this->loadBalancer->addLoad($candidate['guru_id'], $day, $blockSize);

        return true;
    }

    /**
     * Validate complete solution
     */
    protected function validateSolution($solution)
    {
        if (empty($solution)) {
            $this->validator->clearErrors();
            $this->validator->getErrors()[] = 'Solusi kosong';
            return false;
        }

        // Check no teacher conflicts
        $teacherSlots = [];
        foreach ($solution as $placement) {
            $key = $placement['guru_id'] . '_' . $placement['day'] . '_' . $placement['jam'];
            if (isset($teacherSlots[$key])) {
                $this->validator->clearErrors();
                $this->validator->getErrors()[] = 'Teacher conflict terdeteksi';
                return false;
            }
            $teacherSlots[$key] = true;
        }

        // Check no slot conflicts
        $slotOccupancy = [];
        foreach ($solution as $placement) {
            for ($i = 0; $i < $placement['duration']; $i++) {
                $key = $placement['rombel_id'] . '_' . $placement['day'] . '_' . ($placement['jam'] + $i);
                if (isset($slotOccupancy[$key])) {
                    $this->validator->clearErrors();
                    $this->validator->getErrors()[] = 'Slot conflict terdeteksi';
                    return false;
                }
                $slotOccupancy[$key] = true;
            }
        }

        return true;
    }

    /**
     * Save solution to database
     */
    protected function saveSolution($solution, $tahunAjaran, $semester)
    {
        // Create jadwal record
        $jadwal = Jadwal::create([
            'tahun_ajaran' => $tahunAjaran,
            'semester' => $semester,
            'score' => $this->bestScore,
            'status' => 'generated',
            'generated_at' => now(),
        ]);

        // Save each placement as jadwal_detail
        foreach ($solution as $placement) {
            JadwalDetail::create([
                'jadwal_id' => $jadwal->id,
                'rombel_id' => $placement['rombel_id'],
                'hari_id' => $placement['day'],
                'jam_id' => $placement['jam'],
                'guru_id' => $placement['guru_id'],
                'mapel_id' => $placement['mapel_id'],
                'duration' => $placement['duration'],
            ]);
        }

        return $jadwal;
    }

    /**
     * Logging utility
     */
    protected function log($message)
    {
        if ($this->config['enable_detailed_log'] ?? true) {
            $this->debugLog[] = $message;
            Log::info('[SchedulerEngine] ' . $message);
        }
    }

    /**
     * Get debug log
     */
    public function getDebugLog()
    {
        return $this->debugLog;
    }
}
