<?php

namespace App\Services\Scheduler\Helpers;

use App\Models\Jam;
use App\Models\TemplateSlot;

class SlotHelper
{
    /**
     * Get all available jam slots untuk hari tertentu
     * Excluding jam istirahat/pembiasaan
     */
    public static function getAvailableSlots($dayId)
    {
        $jams = Jam::orderBy('nomor')->get();
        $available = [];

        foreach ($jams as $jam) {
            // Exclude breaks and special slots
            if (!$jam->is_break && !$jam->is_special) {
                $available[] = $jam;
            }
        }

        return $available;
    }

    /**
     * Get jam slot by nomor
     */
    public static function getJamByNomor($nomor)
    {
        return Jam::where('nomor', $nomor)->first();
    }

    /**
     * Check if slot available (tidak ada jam istirahat/pembiasaan)
     */
    public static function isSlotAvailable($jam)
    {
        return !$jam->is_break && !$jam->is_special;
    }

    /**
     * Get continuous slots
     * Contoh: find 2 consecutive available slots starting from jam 1
     */
    public static function getContinuousSlots($startJamNomor, $duration, $dayId)
    {
        $slots = [];
        $jams = Jam::orderBy('nomor')->where('nomor', '>=', $startJamNomor)->get();

        $count = 0;
        foreach ($jams as $jam) {
            if (self::isSlotAvailable($jam)) {
                $slots[] = $jam;
                $count++;

                if ($count === $duration) {
                    return $slots;
                }
            }
        }

        // Tidak cukup slots
        return [];
    }

    /**
     * Get break slots (istirahat, pembiasaan)
     */
    public static function getBreakSlots($dayId)
    {
        $jams = Jam::where('is_break', true)
            ->orWhere('is_special', true)
            ->orderBy('nomor')
            ->get();

        return $jams;
    }
}
