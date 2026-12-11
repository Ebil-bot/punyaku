<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekam_medis_harian', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('pasien_id');
            $table->date('tanggal');
            $table->string('diagnosa_medis', 150);
            $table->string('kelompok_umur', 20);
            $table->char('jenis_kelamin', 1);
            $table->string('hasil_klasifikasi_diet', 100)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('pasien_id')->references('id')->on('pasien')->restrictOnDelete();
            $table->index(['pasien_id', 'tanggal'], 'idx_rmh_pasien_tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekam_medis_harian');
    }
};
