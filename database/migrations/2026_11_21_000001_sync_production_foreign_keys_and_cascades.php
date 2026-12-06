<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations to synchronize foreign keys and ensure ON DELETE CASCADE
     * on production MySQL hosting environments.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            // Ensure InnoDB storage engine for transactional integrity and FK support
            $tables = [
                'fisheries_groups',
                'spreadsheet_sheets',
                'spreadsheet_columns',
                'spreadsheet_rows',
                'spreadsheet_cells',
                'spreadsheet_activities',
                'group_members',
                'monthly_workspaces',
                'operational_years',
            ];

            foreach ($tables as $table) {
                if (Schema::hasTable($table)) {
                    DB::statement("ALTER TABLE `{$table}` ENGINE = InnoDB");
                }
            }

            // Clean orphaned records in spreadsheet_activities if any exist before applying FK
            if (Schema::hasTable('spreadsheet_activities') && Schema::hasTable('fisheries_groups')) {
                DB::statement("
                    DELETE sa FROM `spreadsheet_activities` sa
                    LEFT JOIN `fisheries_groups` fg ON sa.group_id = fg.id
                    WHERE fg.id IS NULL
                ");
            }

            // Sync spreadsheet_activities foreign keys
            $this->ensureCascadeForeignKey(
                'spreadsheet_activities',
                'spreadsheet_activities_group_id_foreign',
                'group_id',
                'fisheries_groups',
                'id',
                'CASCADE'
            );

            // Sync group_members foreign keys
            $this->ensureCascadeForeignKey(
                'group_members',
                'group_members_group_id_foreign',
                'group_id',
                'fisheries_groups',
                'id',
                'CASCADE'
            );

            // Sync monthly_workspaces foreign keys
            $this->ensureCascadeForeignKey(
                'monthly_workspaces',
                'monthly_workspaces_group_id_foreign',
                'group_id',
                'fisheries_groups',
                'id',
                'CASCADE'
            );

            // Sync spreadsheet_sheets foreign keys
            $this->ensureCascadeForeignKey(
                'spreadsheet_sheets',
                'spreadsheet_sheets_group_id_foreign',
                'group_id',
                'fisheries_groups',
                'id',
                'CASCADE'
            );
        }
    }

    public function down(): void
    {
        // Reversible without data loss
    }

    /**
     * Safely drop non-cascading foreign key and re-create it with ON DELETE CASCADE.
     */
    private function ensureCascadeForeignKey(
        string $table,
        string $fkName,
        string $column,
        string $refTable,
        string $refColumn,
        string $onDelete = 'CASCADE'
    ): void {
        if (!Schema::hasTable($table) || !Schema::hasTable($refTable)) {
            return;
        }

        $database = DB::getDatabaseName();

        $existingFk = DB::selectOne("
            SELECT rc.CONSTRAINT_NAME, rc.DELETE_RULE
            FROM information_schema.REFERENTIAL_CONSTRAINTS rc
            WHERE rc.CONSTRAINT_SCHEMA = ?
              AND rc.TABLE_NAME = ?
              AND rc.CONSTRAINT_NAME = ?
        ", [$database, $table, $fkName]);

        if ($existingFk) {
            if (strtoupper($existingFk->DELETE_RULE) === strtoupper($onDelete)) {
                // Constraint already exists with requested DELETE_RULE
                return;
            }

            // Drop constraint to update delete rule
            Schema::table($table, function (Blueprint $t) use ($fkName) {
                $t->dropForeign($fkName);
            });
        }

        // Add foreign key with cascade on delete
        Schema::table($table, function (Blueprint $t) use ($column, $refTable, $refColumn) {
            $t->foreign($column)->references($refColumn)->on($refTable)->cascadeOnDelete();
        });
    }
};
