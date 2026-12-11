<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etiket_saji', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('pasien_id');
            $table->unsignedInteger('resep_menu_id')->unique();
            $table->string('nomor_kamar', 50);
            $table->string('jenis_diet', 100);
            $table->text('daftar_menu');
            $table->string('status_cetak', 30)->default('ready');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('pasien_id')->references('id')->on('pasien')->restrictOnDelete();
            $table->foreign('resep_menu_id')->references('id')->on('resep_menu')->restrictOnDelete();
            $table->index('status_cetak', 'idx_etiket_status_cetak');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etiket_saji');
    }
};
