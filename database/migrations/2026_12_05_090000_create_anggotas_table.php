<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anggotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->char('nik', 16)->unique();
            $table->string('nama');
            $table->string('alamat');
            $table->string('no_hp', 15)->nullable();
            $table->foreignId('kecamatan_id')->constrained()->restrictOnDelete();
            $table->foreignId('desa_id')->constrained()->restrictOnDelete();
            $table->foreignId('rt_id')->constrained()->restrictOnDelete();
            $table->foreignId('input_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            // Index komposit untuk rekap & filter yang sering dipakai.
            $table->index(['kecamatan_id', 'deleted_at']);
            $table->index(['desa_id', 'deleted_at']);
            $table->index(['rt_id', 'deleted_at']);
            $table->index(['input_by', 'created_at']);
            $table->index('created_at');
            $table->index('nama');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggotas');
    }
};
