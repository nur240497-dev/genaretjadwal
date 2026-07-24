<?php

namespace App\Services\Scheduler\Helpers;

use App\Models\RombelMapel;
use App\Models\Ptk;
use App\Models\Rombel;

class JtmCalculator
{
    /**
     * Calculate total JTM yang perlu dipenuhi guru
     * 
     * Formula:
     * Total JTM = Target JTM - Equivalence Tugas Tambahan
     * 
     * Target JTM:
     * - Sertifikasi: 24 JP
     * - Honorer: 6 JP
     */
    public static function calculateTotalJtm($teacher, $config)
    {
        $targetJtm = 0;

        // Get target based on status
        if ($teacher->status === 'sertifikasi') {
            $targetJtm = $config['target_jtm_sertifikasi'] ?? 24;
        } elseif ($teacher->status === 'honorer') {
            $targetJtm = $config['target_jtm_honorer'] ?? 6;
        } else {
            return 0; // Unknown status
        }

        // Subtract tugas tambahan equivalence
        $tugasEquivalence = self::calculateTugasEquivalence($teacher, $config);
        $totalJtm = $targetJtm - $tugasEquivalence;

        return max(0, $totalJtm); // Never negative
    }

    /**
     * Calculate equivalence dari tugas tambahan
     * 
     * Contoh:
     * - Kepala Madrasah: 12 JP equivalence
     * - Wakil Kepala: 6 JP equivalence
     * - Bendahara: 2 JP equivalence
     */
    public static function calculateTugasEquivalence($teacher, $config)
    {
        $equivalence = 0;

        $tugasTambahans = $teacher->tugasTambahans()->get();
        foreach ($tugasTambahans as $tugas) {
            $equivalence += $tugas->jp_equivalence ?? 0;
        }

        return $equivalence;
    }

    /**
     * Get already scheduled JTM
     */
    public static function getScheduledJtm($teacher, $tahunAjaran, $semester)
    {
        $scheduled = RombelMapel::where('ptk_id', $teacher->id)
            ->where('tahun_ajaran', $tahunAjaran)
            ->where('semester', $semester)
            ->sum('jp_per_minggu');

        return $scheduled * 4; // 4 minggu per semester
    }

    /**
     * Get remaining JTM to fulfill
     */
    public static function getRemainingJtm($teacher, $tahunAjaran, $semester, $config)
    {
        $totalJtm = self::calculateTotalJtm($teacher, $config);
        $scheduledJtm = self::getScheduledJtm($teacher, $tahunAjaran, $semester);

        return max(0, $totalJtm - $scheduledJtm);
    }
}
