<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SchedulerService;
use App\Models\GenerateHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class GenerateController extends Controller
{
    protected $schedulerService;

    public function __construct(SchedulerService $schedulerService)
    {
        $this->schedulerService = $schedulerService;
    }

    /**
     * Start generate jadwal
     * POST /api/generate/start
     * 
     * Request:
     * {
     *   "tahun_ajaran": "2024/2025",
     *   "semester": 1,
     *   "note": "optional note"
     * }
     */
    public function start(Request $request)
    {
        try {
            $validated = $request->validate([
                'tahun_ajaran' => 'required|string|regex:/^\d{4}\/\d{4}$/',
                'semester' => 'required|integer|in:1,2',
                'note' => 'nullable|string',
            ]);

            $tahunAjaran = $validated['tahun_ajaran'];
            $semester = $validated['semester'];
            $note = $validated['note'] ?? null;

            Log::info("[GenerateController] Starting generate: {$tahunAjaran} S{$semester}");

            // Record history mulai
            $history = GenerateHistory::create([
                'tahun_ajaran' => $tahunAjaran,
                'semester' => $semester,
                'status' => 'running',
                'started_at' => now(),
                'note' => $note,
            ]);

            // Run generate
            $result = $this->schedulerService->generate($tahunAjaran, $semester);

            if ($result['success']) {
                // Update history
                $history->update([
                    'status' => 'completed',
                    'jadwal_id' => $result['jadwal_id'],
                    'score' => $result['score'] ?? 0,
                    'attempts' => $result['attempts'] ?? 0,
                    'duration_seconds' => $result['time_seconds'] ?? 0,
                    'completed_at' => now(),
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Generate jadwal berhasil',
                    'data' => [
                        'generation_id' => $history->id,
                        'jadwal_id' => $result['jadwal_id'],
                        'score' => $result['score'],
                        'attempts' => $result['attempts'],
                        'duration_seconds' => $result['time_seconds'],
                    ],
                ], Response::HTTP_CREATED);
            } else {
                // Update history with error
                $history->update([
                    'status' => 'failed',
                    'error_message' => $result['error'] ?? 'Unknown error',
                    'completed_at' => now(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Generate jadwal gagal',
                    'error' => $result['error'],
                    'generation_id' => $history->id,
                ], Response::HTTP_BAD_REQUEST);
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi input gagal',
                'errors' => $e->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Exception $e) {
            Log::error('[GenerateController] Exception: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan',
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get generate status
     * GET /api/generate/status/{generationId}
     */
    public function status($generationId)
    {
        try {
            $history = GenerateHistory::find($generationId);
            if (!$history) {
                return response()->json([
                    'success' => false,
                    'message' => 'Generate history tidak ditemukan',
                ], Response::HTTP_NOT_FOUND);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'generation_id' => $history->id,
                    'status' => $history->status,
                    'tahun_ajaran' => $history->tahun_ajaran,
                    'semester' => $history->semester,
                    'jadwal_id' => $history->jadwal_id,
                    'score' => $history->score,
                    'attempts' => $history->attempts,
                    'duration_seconds' => $history->duration_seconds,
                    'started_at' => $history->started_at,
                    'completed_at' => $history->completed_at,
                    'error_message' => $history->error_message,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get generate result (jadwal details)
     * GET /api/generate/result/{generationId}
     */
    public function result($generationId)
    {
        try {
            $history = GenerateHistory::with('jadwal.details')->find($generationId);
            if (!$history) {
                return response()->json([
                    'success' => false,
                    'message' => 'Generate history tidak ditemukan',
                ], Response::HTTP_NOT_FOUND);
            }

            if ($history->status !== 'completed' || !$history->jadwal) {
                return response()->json([
                    'success' => false,
                    'message' => 'Jadwal belum ready',
                    'status' => $history->status,
                ], Response::HTTP_CONFLICT);
            }

            $jadwal = $history->jadwal;
            $details = $jadwal->details;

            // Group details by rombel and day
            $grouped = $details->groupBy('rombel_id')
                ->map(function ($rombelDetails) {
                    return $rombelDetails->groupBy('hari_id')
                        ->map(function ($dayDetails) {
                            return $dayDetails->sortBy('jam_id')->values();
                        });
                });

            return response()->json([
                'success' => true,
                'data' => [
                    'generation_id' => $history->id,
                    'jadwal_id' => $jadwal->id,
                    'score' => $jadwal->score,
                    'total_details' => count($details),
                    'details' => $details,
                    'grouped' => $grouped,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Stop/cancel generate (jika masih running)
     * POST /api/generate/stop/{generationId}
     */
    public function stop($generationId)
    {
        try {
            $history = GenerateHistory::find($generationId);
            if (!$history) {
                return response()->json([
                    'success' => false,
                    'message' => 'Generate history tidak ditemukan',
                ], Response::HTTP_NOT_FOUND);
            }

            if ($history->status !== 'running') {
                return response()->json([
                    'success' => false,
                    'message' => 'Generate tidak sedang berjalan',
                    'status' => $history->status,
                ], Response::HTTP_CONFLICT);
            }

            $history->update([
                'status' => 'cancelled',
                'completed_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Generate dibatalkan',
                'data' => ['status' => 'cancelled'],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
