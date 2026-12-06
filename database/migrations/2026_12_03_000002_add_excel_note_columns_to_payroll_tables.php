<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('payroll_records')) {
            Schema::table('payroll_records', function (Blueprint $table) {
                if (!Schema::hasColumn('payroll_records', 'month_note')) {
                    $table->string('month_note', 50)->nullable()->after('net_salary');
                }
                if (!Schema::hasColumn('payroll_records', 'absensi_note')) {
                    $table->string('absensi_note', 50)->nullable()->after('month_note');
                }
            });
        }

        if (Schema::hasTable('payroll_thr_records')) {
            Schema::table('payroll_thr_records', function (Blueprint $table) {
                if (!Schema::hasColumn('payroll_thr_records', 'month_note')) {
                    $table->string('month_note', 50)->nullable()->after('service_months');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payroll_records')) {
            Schema::table('payroll_records', function (Blueprint $table) {
                foreach (['month_note', 'absensi_note'] as $col) {
                    if (Schema::hasColumn('payroll_records', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('payroll_thr_records')) {
            Schema::table('payroll_thr_records', function (Blueprint $table) {
                if (Schema::hasColumn('payroll_thr_records', 'month_note')) {
                    $table->dropColumn('month_note');
                }
            });
        }
    }
};
