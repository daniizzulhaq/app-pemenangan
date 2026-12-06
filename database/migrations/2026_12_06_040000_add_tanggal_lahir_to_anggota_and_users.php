<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['anggotas', 'users'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->date('tanggal_lahir')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['anggotas', 'users'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn('tanggal_lahir');
            });
        }
    }
};
