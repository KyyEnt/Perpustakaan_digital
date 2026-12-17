<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publishers', function (Blueprint $table) {
            // Opsional (nullable) dan unique; di MySQL/InnoDB nilai NULL tetap diperbolehkan lebih dari satu
            $table->string('alamat', 255)->nullable()->unique()->after('nama_penerbit');
        });
    }

    public function down(): void
    {
        Schema::table('publishers', function (Blueprint $table) {
            $table->dropUnique(['alamat']);
            $table->dropColumn('alamat');
        });
    }
};