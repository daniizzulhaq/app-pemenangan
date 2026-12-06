<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anggotas', function (Blueprint $table) {
            $table->unsignedBigInteger('desa_id')->nullable()->change();
            $table->unsignedBigInteger('rt_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('anggotas')->whereNull('desa_id')->orWhereNull('rt_id')->exists()) {
            throw new RuntimeException('Lengkapi desa dan RT/TPS anggota sebelum membatalkan migrasi ini.');
        }

        Schema::table('anggotas', function (Blueprint $table) {
            $table->unsignedBigInteger('desa_id')->nullable(false)->change();
            $table->unsignedBigInteger('rt_id')->nullable(false)->change();
        });
    }
};
