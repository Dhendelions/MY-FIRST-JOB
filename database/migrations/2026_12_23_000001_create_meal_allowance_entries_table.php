<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('meal_allowance_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monthly_workspace_id')
                ->constrained('monthly_workspaces')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('row_number');
            $table->date('purchase_date')->nullable();
            $table->string('item_name', 255)->nullable();
            $table->decimal('quantity_kg', 12, 3)->nullable();
            $table->decimal('price', 14, 2)->nullable();
            $table->timestamps();

            $table->unique(['monthly_workspace_id', 'row_number']);
            $table->index(['monthly_workspace_id', 'row_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meal_allowance_entries');
    }
};
