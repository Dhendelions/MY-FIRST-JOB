<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('meal_allowance_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monthly_workspace_id')
                ->constrained('monthly_workspaces')
                ->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->timestamps();

            $table->unique(['monthly_workspace_id', 'position']);
        });

        Schema::table('meal_allowance_entries', function (Blueprint $table) {
            $table->foreignId('meal_allowance_table_id')
                ->nullable()
                ->after('monthly_workspace_id')
                ->constrained('meal_allowance_tables')
                ->cascadeOnDelete();
        });

        DB::transaction(function (): void {
            $workspaceIds = DB::table('meal_allowance_entries')
                ->select('monthly_workspace_id')
                ->distinct()
                ->pluck('monthly_workspace_id');

            foreach ($workspaceIds as $workspaceId) {
                $now = now();
                $tableId = DB::table('meal_allowance_tables')->insertGetId([
                    'monthly_workspace_id' => $workspaceId,
                    'position' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('meal_allowance_entries')
                    ->where('monthly_workspace_id', $workspaceId)
                    ->update(['meal_allowance_table_id' => $tableId]);
            }
        });

        Schema::table('meal_allowance_entries', function (Blueprint $table) {
            $table->dropUnique('meal_allowance_entries_monthly_workspace_id_row_number_unique');
            $table->unique(['meal_allowance_table_id', 'row_number']);
        });
    }

    public function down(): void
    {
        $hasMultipleTables = DB::table('meal_allowance_tables')
            ->select('monthly_workspace_id')
            ->groupBy('monthly_workspace_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasMultipleTables) {
            throw new RuntimeException('Hapus blok Uang Makan tambahan sebelum membatalkan migrasi agar data tidak hilang.');
        }

        Schema::table('meal_allowance_entries', function (Blueprint $table) {
            $table->dropUnique('meal_allowance_entries_meal_allowance_table_id_row_number_unique');
            $table->dropConstrainedForeignId('meal_allowance_table_id');
            $table->unique(['monthly_workspace_id', 'row_number']);
        });

        Schema::dropIfExists('meal_allowance_tables');
    }
};
