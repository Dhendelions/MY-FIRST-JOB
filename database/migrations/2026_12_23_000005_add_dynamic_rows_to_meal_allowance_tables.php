<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('meal_allowance_tables', function (Blueprint $table) {
            $table->unsignedInteger('row_count')->default(10)->after('position');
        });

        Schema::table('meal_allowance_entries', function (Blueprint $table) {
            $table->unsignedInteger('row_number')->change();
        });
    }

    public function down(): void
    {
        $hasRowsBeyondTinyInteger = DB::table('meal_allowance_entries')
            ->where('row_number', '>', 255)
            ->exists();
        $hasTableBeyondTinyInteger = DB::table('meal_allowance_tables')
            ->where('row_count', '>', 255)
            ->exists();

        if ($hasRowsBeyondTinyInteger || $hasTableBeyondTinyInteger) {
            throw new RuntimeException('Hapus baris Uang Makan di atas nomor 255 sebelum membatalkan migrasi agar data tidak terpotong.');
        }

        Schema::table('meal_allowance_entries', function (Blueprint $table) {
            $table->unsignedTinyInteger('row_number')->change();
        });

        Schema::table('meal_allowance_tables', function (Blueprint $table) {
            $table->dropColumn('row_count');
        });
    }
};
