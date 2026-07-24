<?php

namespace App\Services;

use App\Services\Scheduler\SchedulerEngineV2;
use App\Repositories\Contracts\GenerateRuleSetRepositoryInterface;
use Illuminate\Support\Facades\Log;

class SchedulerService
{
    protected $rulesetRepository;
    protected $engine;

    public function __construct(GenerateRuleSetRepositoryInterface $rulesetRepository)
    {
        $this->rulesetRepository = $rulesetRepository;
    }

    /**
     * Generate jadwal dengan config aktif
     */
    public function generate($tahunAjaran, $semester)
    {
        try {
            // Get active ruleset
            $ruleset = $this->rulesetRepository->getActive();
            if (!$ruleset) {
                return [
                    'success' => false,
                    'error' => 'Tidak ada aturan generate yang aktif. Buat atau aktifkan aturan terlebih dahulu.',
                ];
            }

            Log::info("[SchedulerService] Starting generate with ruleset: {$ruleset->name}");

            // Initialize engine dengan config
            $config = $ruleset->toArray();
            $this->engine = new SchedulerEngineV2($config);

            // Run generate
            $result = $this->engine->generate($tahunAjaran, $semester);

            return $result;
        } catch (\Exception $e) {
            Log::error('[SchedulerService] Generate failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get engine instance
     */
    public function getEngine()
    {
        return $this->engine;
    }
}
