<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bab2_data', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('skripsi_id')->nullable();
            $table->string('uploaded_file_path')->nullable();
            $table->text('konsep_utama')->nullable();
            $table->text('teori_pendukung')->nullable();
            $table->text('penelitian_terdahulu')->nullable();
            $table->text('gap_penelitian')->nullable();
            $table->text('kerangka_teori')->nullable();
            $table->text('hipotesis')->nullable();
            $table->json('kata_kunci')->nullable();
            $table->timestamps();
            
            // Foreign key constraints
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('skripsi_id')->references('id')->on('skripsi_files')->onDelete('set null');
            
            // Indexes for better performance
            $table->index(['user_id', 'created_at']);
            $table->index('skripsi_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bab2_data');
    }
};