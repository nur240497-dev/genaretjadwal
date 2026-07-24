<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('generate_rule_sets', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            
            // === CONSTRAINT PENJADWALAN ===
            $table->integer('min_jp_per_meeting')->default(2)->comment('Minimal JP per pertemuan');
            $table->integer('max_jp_per_meeting')->default(2)->comment('Maksimal JP per pertemuan');
            $table->integer('max_meetings_per_day')->default(2)->comment('Maksimal pertemuan per hari');
            
            // === TARGET JTM ===
            $table->integer('target_jtm_sertifikasi')->default(24)->comment('Target JTM guru sertifikasi');
            $table->integer('target_jtm_honorer')->default(6)->comment('Target JTM guru honorer');
            
            // === DISTRIBUSI ===
            $table->boolean('enable_load_balancing')->default(true)->comment('Aktifkan pemerataan beban');
            $table->integer('target_days_distribution')->default(6)->comment('Sebarkan ke berapa hari');
            
            // === BOBOT OPTIMASI ===
            $table->integer('priority_no_conflicts')->default(1000)->comment('Bobot: tidak ada bentrok');
            $table->integer('priority_load_balance')->default(800)->comment('Bobot: pemerataan beban');
            $table->integer('priority_block_continuity')->default(800)->comment('Bobot: pertemuan 2JP berurutan');
            $table->integer('priority_min_teacher_moves')->default(500)->comment('Bobot: minimalisir perpindahan guru');
            $table->integer('priority_sequential_slots')->default(600)->comment('Bobot: slot berurutan');
            
            // === STRATEGI GENERATE ===
            $table->enum('strategy', ['balanced', 'efficiency', 'fairness'])->default('balanced')->comment('Strategi generate');
            $table->integer('max_backtrack_attempts')->default(10000)->comment('Maksimal attempt backtracking');
            $table->integer('timeout_seconds')->default(300)->comment('Timeout generate dalam detik');
            
            // === DEBUG/MONITORING ===
            $table->boolean('enable_detailed_log')->default(true)->comment('Aktifkan log detail');
            $table->boolean('save_all_solutions')->default(false)->comment('Simpan semua solusi?');
            
            // === STATUS ===
            $table->boolean('is_active')->default(false)->comment('Ruleset aktif saat ini');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->text('notes')->nullable();
            
            $table->timestamps();
            
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generate_rule_sets');
    }
};
