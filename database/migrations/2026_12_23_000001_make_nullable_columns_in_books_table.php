<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ubah tipe `year` menjadi nullable di MySQL/MariaDB
        DB::statement('ALTER TABLE `books` MODIFY `tahun_terbit` YEAR NULL DEFAULT NULL');

        Schema::table('books', function (Blueprint $table): void {
            $table->integer('jumlah_halaman')->nullable()->default(null)->change();
            $table->integer('publisher_id')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        DB::table('books')->whereNull('tahun_terbit')->update(['tahun_terbit' => date('Y')]);
        DB::table('books')->whereNull('jumlah_halaman')->update(['jumlah_halaman' => 1]);
        DB::table('books')->whereNull('publisher_id')->update(['publisher_id' => 1]);

        DB::statement('ALTER TABLE `books` MODIFY `tahun_terbit` YEAR NOT NULL');

        Schema::table('books', function (Blueprint $table): void {
            $table->integer('jumlah_halaman')->nullable(false)->change();
            $table->integer('publisher_id')->nullable(false)->change();
        });
    }
};