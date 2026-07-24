<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GenerateHistory extends Model
{
    protected $table = 'generate_histories';
    protected $fillable = [
        'tahun_ajaran',
        'semester',
        'jadwal_id',
        'status',
        'score',
        'attempts',
        'duration_seconds',
        'error_message',
        'started_at',
        'completed_at',
        'note',
    ];

    protected $casts = [
        'score' => 'float',
        'attempts' => 'integer',
        'duration_seconds' => 'float',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function jadwal()
    {
        return $this->belongsTo(Jadwal::class);
    }
}
