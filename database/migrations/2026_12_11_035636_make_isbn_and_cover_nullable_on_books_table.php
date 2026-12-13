<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->string('isbn', 100)->nullable()->change();
            $table->string('cover_image')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->string('isbn', 100)->nullable(false)->change();
            $table->string('cover_image')->nullable(false)->change();
        });
    }
};