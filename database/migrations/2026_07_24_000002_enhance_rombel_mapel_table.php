<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rombel_mapels', function (Blueprint $table) {
            // Add columns if not exist
            if (!Schema::hasColumn('rombel_mapels', 'tahun_ajaran')) {
                $table->string('tahun_ajaran')->default('2024/2025')->after('id');
            }
            if (!Schema::hasColumn('rombel_mapels', 'semester')) {
                $table->integer('semester')->default(1)->after('tahun_ajaran');
            }
            if (!Schema::hasColumn('rombel_mapels', 'min_jp_per_meeting')) {
                $table->integer('min_jp_per_meeting')->default(2)->after('jp_per_minggu')->comment('Minimal JP per pertemuan');
            }
            if (!Schema::hasColumn('rombel_mapels', 'max_jp_per_meeting')) {
                $table->integer('max_jp_per_meeting')->default(2)->after('min_jp_per_meeting')->comment('Maksimal JP per pertemuan');
            }
            if (!Schema::hasColumn('rombel_mapels', 'priority')) {
                $table->enum('priority', ['low', 'normal', 'high'])->default('normal')->after('max_jp_per_meeting')->comment('Prioritas guru');
            }
            if (!Schema::hasColumn('rombel_mapels', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('priority');
            }
        });
    }

    public function down(): void
    {
        Schema::table('rombel_mapels', function (Blueprint $table) {
            $columns = ['tahun_ajaran', 'semester', 'min_jp_per_meeting', 'max_jp_per_meeting', 'priority', 'is_active'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('rombel_mapels', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
