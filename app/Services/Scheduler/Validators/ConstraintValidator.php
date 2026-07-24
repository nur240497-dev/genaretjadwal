<?php

namespace App\Services\Scheduler\Validators;

use App\Models\RombelMapel;
use App\Models\Ptk;
use App\Models\Hari;
use App\Models\Jam;

class ConstraintValidator
{
    protected $config;
    protected $errors = [];

    public function __construct($config)
    {
        $this->config = $config;
    }

    /**
     * Validasi constraint kurikulum
     * - Setiap rombel dapat alokasi JP sesuai kurikulum
     * - Tidak boleh melebihi jp_per_minggu
     */
    public function validateCurriculumConstraints($rombel, $scheduledData)
    {
        $this->errors = [];

        // Get all mapel untuk rombel ini
        $rombelMapels = RombelMapel::where('rombel_id', $rombel->id)
            ->with('mapel', 'ptk')
            ->get();

        foreach ($rombelMapels as $rm) {
            $maxJp = $rm->jp_per_minggu;
            $allocatedJp = $scheduledData[$rombel->id][$rm->mapel_id]['allocated_jp'] ?? 0;

            if ($allocatedJp > $maxJp) {
                $this->errors[] = "Rombel {$rombel->name}: {$rm->mapel->name} sudah {$allocatedJp}JP, max {$maxJp}JP";
                return false;
            }
        }

        return true;
    }

    /**
     * Validasi teacher conflict
     * - Guru tidak boleh teach 2 kelas sekaligus
     */
    public function validateTeacherConflict($day, $jam, $teacher, $rombel, $scheduledData)
    {
        $this->errors = [];

        // Check apakah guru sudah scheduled di jam+hari yang sama
        if (isset($scheduledData['teachers'][$teacher->id][$day][$jam])) {
            $this->errors[] = "Guru {$teacher->name} sudah dijadwalkan hari {$day} jam {$jam}";
            return false;
        }

        return true;
    }

    /**
     * Validasi slot conflict
     * - Slot tidak boleh double-booked
     */
    public function validateSlotConflict($rombel, $day, $jam, $duration, $scheduledData)
    {
        $this->errors = [];

        for ($i = 0; $i < $duration; $i++) {
            $currentJam = $jam + $i;
            if (isset($scheduledData['slots'][$rombel->id][$day][$currentJam])) {
                $this->errors[] = "Slot {$rombel->name} hari {$day} jam {$currentJam} sudah terpakai";
                return false;
            }
        }

        return true;
    }

    /**
     * Validasi teacher availability
     * - Guru hanya teach di hari yang willing
     */
    public function validateTeacherAvailability($teacher, $day, $jam)
    {
        $this->errors = [];

        $availability = $teacher->availabilities()
            ->where('hari_id', $day)
            ->where('jam_id', $jam)
            ->first();

        if (!$availability) {
            $this->errors[] = "Guru {$teacher->name} tidak tersedia hari {$day} jam {$jam}";
            return false;
        }

        return true;
    }

    /**
     * Validasi min JP per meeting (blok 2 JP)
     */
    public function validateMinJpPerMeeting($duration)
    {
        $this->errors = [];
        $minJp = $this->config['min_jp_per_meeting'] ?? 2;

        if ($duration < $minJp && $duration > 0) {
            $this->errors[] = "Durasi {$duration}JP lebih kecil dari minimum {$minJp}JP";
            return false;
        }

        return true;
    }

    /**
     * Validasi max JP per meeting
     */
    public function validateMaxJpPerMeeting($duration)
    {
        $this->errors = [];
        $maxJp = $this->config['max_jp_per_meeting'] ?? 2;

        if ($duration > $maxJp) {
            $this->errors[] = "Durasi {$duration}JP melebihi maksimum {$maxJp}JP";
            return false;
        }

        return true;
    }

    /**
     * Get validation errors
     */
    public function getErrors()
    {
        return $this->errors;
    }

    /**
     * Clear errors
     */
    public function clearErrors()
    {
        $this->errors = [];
    }
}
