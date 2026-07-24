<?php

namespace App\Services\Scheduler\Generators;

use App\Models\Jam;
use App\Models\TemplateSlot;

class BlockGenerator
{
    protected $config;
    protected $templateSlots;

    public function __construct($config)
    {
        $this->config = $config;
        $this->loadTemplateSlots();
    }

    /**
     * Load template slot dari database
     * Template menentukan struktur jam per hari (istirahat, pembiasaan, dll)
     */
    protected function loadTemplateSlots()
    {
        $this->templateSlots = TemplateSlot::all()->groupBy('hari_id');
    }

    /**
     * Generate blocks dari JP per minggu
     * 
     * Contoh:
     * - JP 2 → [1 × 2JP]
     * - JP 3 → [2JP + 1JP]
     * - JP 4 → [2JP + 2JP]
     * - JP 6 → [2JP + 2JP + 2JP]
     * 
     * @param int $jpPerWeek Total JP yang perlu dijadwalkan
     * @return array Block structure
     */
    public function generateBlocks($jpPerWeek)
    {
        $minJp = $this->config['min_jp_per_meeting'] ?? 2;
        $maxJp = $this->config['max_jp_per_meeting'] ?? 2;
        $blocks = [];

        if ($jpPerWeek <= 0) {
            return $blocks;
        }

        // Priority: use max JP block size
        $remaining = $jpPerWeek;
        while ($remaining > 0) {
            if ($remaining >= $maxJp) {
                $blocks[] = $maxJp;
                $remaining -= $maxJp;
            } elseif ($remaining >= $minJp) {
                $blocks[] = $remaining;
                $remaining = 0;
            } else {
                // Jika sisa < min JP, merge dengan block sebelumnya
                if (count($blocks) > 0) {
                    $blocks[count($blocks) - 1] += $remaining;
                } else {
                    $blocks[] = $remaining; // Edge case: force add
                }
                $remaining = 0;
            }
        }

        return $blocks;
    }

    /**
     * Validate apakah block bisa fit di available slots
     * Mempertimbangkan template (istirahat, pembiasaan, dll)
     */
    public function canFitBlock($blockSize, $dayId, $startJam = 1)
    {
        // Get available slots untuk hari ini
        $jams = Jam::whereBetween('nomor', [$startJam, 10])->get();
        
        if (count($jams) < $blockSize) {
            return false;
        }

        // Check tidak ada istirahat/pembiasaan di tengah
        foreach ($jams as $i => $jam) {
            if ($i >= $blockSize) break;
            
            // Jika slot adalah istirahat atau pembiasaan, block tidak bisa dimulai di sini
            if ($jam->is_break || $jam->is_special) {
                return false;
            }
        }

        return true;
    }

    /**
     * Find best slots untuk place block
     * Strategy: prefer early morning, avoid fragmentation
     */
    public function findBestSlots($blockSize, $dayId, $occupiedSlots = [])
    {
        $allJams = Jam::orderBy('nomor')->get();
        $bestSlots = [];

        foreach ($allJams as $jam) {
            // Skip jika sudah terisi
            if (in_array($jam->id, $occupiedSlots)) {
                $bestSlots = [];
                continue;
            }

            $bestSlots[] = $jam->id;

            if (count($bestSlots) === $blockSize) {
                return $bestSlots;
            }
        }

        // Tidak cukup slot
        return [];
    }

    /**
     * Get config
     */
    public function getConfig()
    {
        return $this->config;
    }
}
