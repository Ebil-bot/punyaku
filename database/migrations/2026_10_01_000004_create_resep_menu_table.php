<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resep_menu', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('pasien_id');
            $table->integer('siklus_menu_id');
            $table->string('nama_menu', 150);
            $table->string('kategori_diet', 100);
            $table->string('status_validasi', 30)->default('pending');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('pasien_id')->references('id')->on('pasien')->restrictOnDelete();
            $table->index(['pasien_id', 'status_validasi'], 'idx_resep_pasien_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resep_menu');
    }
};
