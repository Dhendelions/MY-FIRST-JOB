<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('meal_allowance_entries', function (Blueprint $table) {
            $table->string('purchase_date', 50)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('meal_allowance_entries', function (Blueprint $table) {
            $table->date('purchase_date')->nullable()->change();
        });
    }
};
