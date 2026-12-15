<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('c1_uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desa_id')->constrained('desas')->restrictOnDelete();
            $table->foreignId('rt_id')->constrained('rts')->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('foto_path');
            $table->string('catatan', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('c1_uploads');
    }
};
