<?php

namespace App\Services\Scheduler\Helpers;

use App\Models\Ptk;
use App\Models\RombelMapel;
use App\Models\TugasTambahan;

class TeacherHelper
{
    /**
     * Get teacher dengan detail mapel & rombel
     */
    public static function getTeacherWithAssignments($teacherId, $tahunAjaran, $semester)
    {
        return Ptk::with([
            'mapels' => function ($query) use ($tahunAjaran, $semester) {
                $query->where('tahun_ajaran', $tahunAjaran)
                    ->where('semester', $semester);
            },
            'tugasTambahans',
        ])->find($teacherId);
    }

    /**
     * Get rombels yang diajar teacher
     */
    public static function getAssignedRombels($teacher, $tahunAjaran, $semester)
    {
        return RombelMapel::where('ptk_id', $teacher->id)
            ->where('tahun_ajaran', $tahunAjaran)
            ->where('semester', $semester)
            ->with('rombel')
            ->get()
            ->pluck('rombel')
            ->unique();
    }

    /**
     * Check apakah teacher sudah available di day+jam
     */
    public static function isAvailable($teacher, $day, $jam)
    {
        $availability = $teacher->availabilities()
            ->where('hari_id', $day)
            ->where('jam_id', $jam)
            ->first();

        return $availability !== null;
    }

    /**
     * Get unavailable days/jam untuk teacher
     */
    public static function getUnavailableDaysJams($teacher)
    {
        // Invert dari available
        $unavailable = $teacher->unavailabilities()->get();
        return $unavailable;
    }

    /**
     * Get total JP already scheduled
     */
    public static function getScheduledJp($teacher, $tahunAjaran, $semester)
    {
        return RombelMapel::where('ptk_id', $teacher->id)
            ->where('tahun_ajaran', $tahunAjaran)
            ->where('semester', $semester)
            ->sum('jp_per_minggu') ?? 0;
    }
}
