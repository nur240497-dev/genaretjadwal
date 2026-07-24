<?php

namespace App\Services\Scheduler\Helpers;

use App\Models\Rombel;
use App\Models\RombelMapel;

class RombelHelper
{
    /**
     * Get rombel dengan mapel assignments
     */
    public static function getRombelWithMapels($tahunAjaran, $semester)
    {
        return Rombel::with([
            'mapels' => function ($query) use ($tahunAjaran, $semester) {
                $query->where('tahun_ajaran', $tahunAjaran)
                    ->where('semester', $semester);
            },
        ])->get();
    }

    /**
     * Check if rombel has complete mapel assignments
     */
    public static function isRombelComplete($rombel, $tahunAjaran, $semester)
    {
        $mapels = $rombel->mapels()
            ->where('tahun_ajaran', $tahunAjaran)
            ->where('semester', $semester)
            ->get();

        // Check apakah semua mapel memiliki guru
        foreach ($mapels as $rm) {
            if (!$rm->ptk_id) {
                return false;
            }
        }

        return count($mapels) > 0;
    }

    /**
     * Get mapels belum dijadwalkan untuk rombel
     */
    public static function getUnscheduledMapels($rombel, $tahunAjaran, $semester)
    {
        $all = RombelMapel::where('rombel_id', $rombel->id)
            ->where('tahun_ajaran', $tahunAjaran)
            ->where('semester', $semester)
            ->get();

        $scheduled = $rombel->jadwalDetails()
            ->whereHas('jadwal', function ($q) use ($tahunAjaran, $semester) {
                $q->where('tahun_ajaran', $tahunAjaran)
                    ->where('semester', $semester);
            })
            ->pluck('mapel_id')
            ->unique();

        return $all->whereNotIn('mapel_id', $scheduled);
    }
}
