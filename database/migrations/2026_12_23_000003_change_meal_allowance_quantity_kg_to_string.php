<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('meal_allowance_entries', function (Blueprint $table) {
            $table->string('quantity_kg', 50)->nullable()->change();
        });

        foreach (DB::table('meal_allowance_entries')->whereNotNull('quantity_kg')->get(['id', 'quantity_kg']) as $entry) {
            $quantity = (string) $entry->quantity_kg;
            if (str_contains($quantity, '.')) {
                $quantity = rtrim(rtrim($quantity, '0'), '.');
            }
            DB::table('meal_allowance_entries')
                ->where('id', $entry->id)
                ->update(['quantity_kg' => $quantity]);
        }
    }

    public function down(): void
    {
        $hasNonNumericQuantity = DB::table('meal_allowance_entries')
            ->whereNotNull('quantity_kg')
            ->get(['quantity_kg'])
            ->contains(fn ($entry) => !is_numeric($entry->quantity_kg));

        if ($hasNonNumericQuantity) {
            throw new RuntimeException('Quantity Uang Makan berisi teks dan tidak dapat dikembalikan ke format angka tanpa kehilangan data.');
        }

        Schema::table('meal_allowance_entries', function (Blueprint $table) {
            $table->decimal('quantity_kg', 12, 3)->nullable()->change();
        });
    }
};
