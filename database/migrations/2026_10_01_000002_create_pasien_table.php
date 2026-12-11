<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pasien', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('no_rm', 30)->unique();
            $table->string('nama', 100);
            $table->integer('usia');
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('kamar', 50);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pasien');
    }
};
