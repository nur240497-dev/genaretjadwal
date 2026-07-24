<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\GenerateRuleSetRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class GenerateRuleSetController extends Controller
{
    protected $rulesetRepository;

    public function __construct(GenerateRuleSetRepositoryInterface $rulesetRepository)
    {
        $this->rulesetRepository = $rulesetRepository;
    }

    /**
     * Get all rulesets
     */
    public function index()
    {
        try {
            $rulesets = $this->rulesetRepository->getAll();
            return response()->json([
                'success' => true,
                'data' => $rulesets,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil daftar aturan: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get active ruleset
     */
    public function getActive()
    {
        try {
            $ruleset = $this->rulesetRepository->getActive();
            return response()->json([
                'success' => true,
                'data' => $ruleset,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil aturan aktif: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Create new ruleset
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|unique:generate_rule_sets',
                'description' => 'nullable|string',
                'min_jp_per_meeting' => 'required|integer|min:1|max:10',
                'max_jp_per_meeting' => 'required|integer|min:1|max:10',
                'max_meetings_per_day' => 'required|integer|min:1|max:5',
                'target_jtm_sertifikasi' => 'required|integer|min:1',
                'target_jtm_honorer' => 'required|integer|min:1',
                'enable_load_balancing' => 'boolean',
                'target_days_distribution' => 'required|integer|min:1|max:6',
                'priority_no_conflicts' => 'required|integer|min:1',
                'priority_load_balance' => 'required|integer|min:1',
                'priority_block_continuity' => 'required|integer|min:1',
                'priority_min_teacher_moves' => 'required|integer|min:1',
                'priority_sequential_slots' => 'required|integer|min:1',
                'strategy' => 'required|in:balanced,efficiency,fairness',
                'max_backtrack_attempts' => 'required|integer|min:100',
                'timeout_seconds' => 'required|integer|min:10',
                'enable_detailed_log' => 'boolean',
                'save_all_solutions' => 'boolean',
                'is_active' => 'boolean',
                'notes' => 'nullable|string',
            ]);

            $validated['created_by'] = auth()->id();
            $ruleset = $this->rulesetRepository->create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Aturan berhasil dibuat',
                'data' => $ruleset,
            ], Response::HTTP_CREATED);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat aturan: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get single ruleset
     */
    public function show($id)
    {
        try {
            $ruleset = $this->rulesetRepository->find($id);
            if (!$ruleset) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aturan tidak ditemukan',
                ], Response::HTTP_NOT_FOUND);
            }

            return response()->json([
                'success' => true,
                'data' => $ruleset,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil aturan: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Update ruleset
     */
    public function update(Request $request, $id)
    {
        try {
            $ruleset = $this->rulesetRepository->find($id);
            if (!$ruleset) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aturan tidak ditemukan',
                ], Response::HTTP_NOT_FOUND);
            }

            $validated = $request->validate([
                'name' => 'sometimes|string|unique:generate_rule_sets,name,' . $id,
                'description' => 'nullable|string',
                'min_jp_per_meeting' => 'sometimes|integer|min:1|max:10',
                'max_jp_per_meeting' => 'sometimes|integer|min:1|max:10',
                'max_meetings_per_day' => 'sometimes|integer|min:1|max:5',
                'target_jtm_sertifikasi' => 'sometimes|integer|min:1',
                'target_jtm_honorer' => 'sometimes|integer|min:1',
                'enable_load_balancing' => 'sometimes|boolean',
                'target_days_distribution' => 'sometimes|integer|min:1|max:6',
                'priority_no_conflicts' => 'sometimes|integer|min:1',
                'priority_load_balance' => 'sometimes|integer|min:1',
                'priority_block_continuity' => 'sometimes|integer|min:1',
                'priority_min_teacher_moves' => 'sometimes|integer|min:1',
                'priority_sequential_slots' => 'sometimes|integer|min:1',
                'strategy' => 'sometimes|in:balanced,efficiency,fairness',
                'max_backtrack_attempts' => 'sometimes|integer|min:100',
                'timeout_seconds' => 'sometimes|integer|min:10',
                'enable_detailed_log' => 'sometimes|boolean',
                'save_all_solutions' => 'sometimes|boolean',
                'is_active' => 'sometimes|boolean',
                'notes' => 'nullable|string',
            ]);

            $updated = $this->rulesetRepository->update($id, $validated);

            return response()->json([
                'success' => true,
                'message' => 'Aturan berhasil diperbarui',
                'data' => $updated,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui aturan: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Delete ruleset
     */
    public function destroy($id)
    {
        try {
            $ruleset = $this->rulesetRepository->find($id);
            if (!$ruleset) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aturan tidak ditemukan',
                ], Response::HTTP_NOT_FOUND);
            }

            // Jangan hapus jika sedang aktif
            if ($ruleset->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak bisa menghapus aturan yang sedang aktif. Pilih aturan lain sebagai aktif terlebih dahulu.',
                ], Response::HTTP_CONFLICT);
            }

            $this->rulesetRepository->delete($id);

            return response()->json([
                'success' => true,
                'message' => 'Aturan berhasil dihapus',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus aturan: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
