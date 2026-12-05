<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kecamatans', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->timestamps();
        });

        Schema::create('desas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kecamatan_id')->constrained()->restrictOnDelete();
            $table->string('nama', 100);
            $table->timestamps();

            $table->unique(['kecamatan_id', 'nama']);
        });

        Schema::create('rts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desa_id')->constrained()->restrictOnDelete();
            $table->string('nama', 100);
            $table->timestamps();

            $table->unique(['desa_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rts');
        Schema::dropIfExists('desas');
        Schema::dropIfExists('kecamatans');
    }
};
