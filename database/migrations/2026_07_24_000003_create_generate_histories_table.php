<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('generate_histories', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_ajaran');
            $table->integer('semester');
            $table->unsignedBigInteger('jadwal_id')->nullable();
            $table->enum('status', ['running', 'completed', 'failed', 'cancelled'])->default('running');
            $table->float('score')->nullable();
            $table->integer('attempts')->nullable();
            $table->float('duration_seconds')->nullable();
            $table->text('error_message')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            
            $table->foreign('jadwal_id')->references('id')->on('jadwals')->nullOnDelete();
            $table->index('tahun_ajaran');
            $table->index('semester');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generate_histories');
    }
};
