<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Make operational input and calculated numeric columns nullable so the backend
     * strictly distinguishes unfilled blank cells (null) from genuine zero values (0).
     */
    public function up(): void
    {
        Schema::table('payroll_periods', function (Blueprint $table) {
            $table->json('external_dependency_status')->nullable()->after('worksheet_configs');
        });

        Schema::table('payroll_attendance_days', function (Blueprint $table) {
            $table->unsignedInteger('bongkar')->nullable()->default(null)->change();
            $table->unsignedInteger('muat')->nullable()->default(null)->change();
            $table->unsignedInteger('lembur')->nullable()->default(null)->change();
            $table->unsignedInteger('overtime')->nullable()->default(null)->change();
            $table->unsignedInteger('absen')->nullable()->default(null)->change();
        });

        Schema::table('payroll_attendances', function (Blueprint $table) {
            $table->integer('total_bongkar')->nullable()->default(null)->change();
            $table->integer('total_muat')->nullable()->default(null)->change();
            $table->integer('total_lembur')->nullable()->default(null)->change();
            $table->integer('total_overtime')->nullable()->default(null)->change();
            $table->integer('total_absen')->nullable()->default(null)->change();
            $table->integer('net_productivity')->nullable()->default(null)->change();
            $table->integer('previous_accumulated_absen')->nullable()->default(null)->change();
            $table->integer('grand_total_absen')->nullable()->default(null)->change();
        });

        Schema::table('payroll_borongan_batches', function (Blueprint $table) {
            $table->decimal('raw_material_kg', 12, 2)->nullable()->default(null)->change();
            $table->decimal('total_assigned_bahan_kg', 12, 2)->nullable()->default(null)->change();
            $table->decimal('total_yield_hasil_kg', 12, 2)->nullable()->default(null)->change();
            $table->decimal('assigned_percentage', 8, 2)->nullable()->default(null)->change();
            $table->decimal('yield_percentage', 8, 2)->nullable()->default(null)->change();
            $table->decimal('total_rupiah', 14, 2)->nullable()->default(null)->change();
        });

        Schema::table('payroll_borongan_items', function (Blueprint $table) {
            $table->decimal('raw_material_kg', 12, 2)->nullable()->default(null)->change();
            $table->decimal('fillet_yield_kg', 12, 2)->nullable()->default(null)->change();
            $table->decimal('wage_rupiah', 14, 2)->nullable()->default(null)->change();
            $table->decimal('average_kg', 10, 2)->nullable()->default(null)->change();
            $table->decimal('yield_percentage', 6, 2)->nullable()->default(null)->change();
        });

        Schema::table('payroll_borongan_summaries', function (Blueprint $table) {
            $table->decimal('total_rm_kg', 12, 2)->nullable()->default(null)->change();
            $table->decimal('total_hasil_kg', 12, 2)->nullable()->default(null)->change();
            $table->decimal('total_gross_wage', 14, 2)->nullable()->default(null)->change();
            $table->decimal('average_yield_percentage', 6, 2)->nullable()->default(null)->change();
            $table->decimal('pending_wage', 14, 2)->nullable()->default(null)->change();
            $table->decimal('total_payable_wage', 14, 2)->nullable()->default(null)->change();
            $table->decimal('paid_wage', 14, 2)->nullable()->default(null)->change();
            $table->decimal('difference_wage', 14, 2)->nullable()->default(null)->change();
        });

        Schema::table('payroll_records', function (Blueprint $table) {
            $table->decimal('base_salary', 14, 2)->nullable()->default(null)->change();
            $table->decimal('reference_base_salary', 14, 2)->nullable()->default(null)->change();
            $table->decimal('salary_variance', 14, 2)->nullable()->default(null)->change();
            $table->decimal('bonus', 14, 2)->nullable()->default(null)->change();
            $table->decimal('duty_bongkar', 14, 2)->nullable()->default(null)->change();
            $table->decimal('duty_muat', 14, 2)->nullable()->default(null)->change();
            $table->decimal('duty_lembur', 14, 2)->nullable()->default(null)->change();
            $table->decimal('duty_overtime', 14, 2)->nullable()->default(null)->change();
            $table->decimal('absence_deduction', 14, 2)->nullable()->default(null)->change();
            $table->decimal('allowances_total', 14, 2)->nullable()->default(null)->change();
            $table->decimal('staff_allowance', 14, 2)->nullable()->default(null)->change();
            $table->decimal('daily_allowance_factor', 14, 2)->nullable()->default(null)->change();
            $table->decimal('gross_salary', 14, 2)->nullable()->default(null)->change();
            $table->decimal('net_salary', 14, 2)->nullable()->default(null)->change();
            $table->decimal('rate_per_calendar_day', 14, 2)->nullable()->default(null)->change();
            $table->decimal('rate_per_work_day', 14, 2)->nullable()->default(null)->change();
            $table->decimal('adjusted_daily_rate', 14, 2)->nullable()->default(null)->change();
            $table->decimal('staff_total_salary', 14, 2)->nullable()->default(null)->after('staff_allowance');
            $table->decimal('rate_per_calendar_day_net', 14, 2)->nullable()->default(null)->after('rate_per_calendar_day');
            $table->decimal('rate_per_work_day_net', 14, 2)->nullable()->default(null)->after('rate_per_work_day');
        });

        Schema::table('payroll_thr_records', function (Blueprint $table) {
            $table->decimal('base_salary', 14, 2)->nullable()->default(null)->change();
            $table->unsignedTinyInteger('service_months')->nullable()->default(null)->change();
            $table->decimal('thr_amount', 14, 2)->nullable()->default(null)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payroll_thr_records', function (Blueprint $table) {
            $table->decimal('base_salary', 14, 2)->default(0.00)->change();
            $table->unsignedTinyInteger('service_months')->default(0)->change();
            $table->decimal('thr_amount', 14, 2)->default(0.00)->change();
        });

        Schema::table('payroll_records', function (Blueprint $table) {
            $table->dropColumn(['staff_total_salary', 'rate_per_calendar_day_net', 'rate_per_work_day_net']);
            $table->decimal('base_salary', 14, 2)->default(0.00)->change();
            $table->decimal('reference_base_salary', 14, 2)->default(0.00)->change();
            $table->decimal('salary_variance', 14, 2)->default(0.00)->change();
            $table->decimal('bonus', 14, 2)->default(0.00)->change();
            $table->decimal('duty_bongkar', 14, 2)->default(0.00)->change();
            $table->decimal('duty_muat', 14, 2)->default(0.00)->change();
            $table->decimal('duty_lembur', 14, 2)->default(0.00)->change();
            $table->decimal('duty_overtime', 14, 2)->default(0.00)->change();
            $table->decimal('absence_deduction', 14, 2)->default(0.00)->change();
            $table->decimal('allowances_total', 14, 2)->default(0.00)->change();
            $table->decimal('staff_allowance', 14, 2)->default(0.00)->change();
            $table->decimal('daily_allowance_factor', 14, 2)->default(0.00)->change();
            $table->decimal('gross_salary', 14, 2)->default(0.00)->change();
            $table->decimal('net_salary', 14, 2)->default(0.00)->change();
            $table->decimal('rate_per_calendar_day', 14, 2)->default(0.00)->change();
            $table->decimal('rate_per_work_day', 14, 2)->default(0.00)->change();
            $table->decimal('adjusted_daily_rate', 14, 2)->default(0.00)->change();
        });

        Schema::table('payroll_borongan_summaries', function (Blueprint $table) {
            $table->decimal('total_rm_kg', 12, 2)->default(0.00)->change();
            $table->decimal('total_hasil_kg', 12, 2)->default(0.00)->change();
            $table->decimal('total_gross_wage', 14, 2)->default(0.00)->change();
            $table->decimal('average_yield_percentage', 6, 2)->default(0.00)->change();
            $table->decimal('pending_wage', 14, 2)->default(0.00)->change();
            $table->decimal('total_payable_wage', 14, 2)->default(0.00)->change();
            $table->decimal('paid_wage', 14, 2)->default(0.00)->change();
            $table->decimal('difference_wage', 14, 2)->default(0.00)->change();
        });

        Schema::table('payroll_borongan_items', function (Blueprint $table) {
            $table->decimal('raw_material_kg', 12, 2)->default(0.00)->change();
            $table->decimal('fillet_yield_kg', 12, 2)->default(0.00)->change();
            $table->decimal('wage_rupiah', 14, 2)->default(0.00)->change();
            $table->decimal('average_kg', 10, 2)->default(0.00)->change();
            $table->decimal('yield_percentage', 6, 2)->default(0.00)->change();
        });

        Schema::table('payroll_borongan_batches', function (Blueprint $table) {
            $table->decimal('raw_material_kg', 12, 2)->default(0.00)->change();
            $table->decimal('total_assigned_bahan_kg', 12, 2)->default(0.00)->change();
            $table->decimal('total_yield_hasil_kg', 12, 2)->default(0.00)->change();
            $table->decimal('assigned_percentage', 8, 2)->default(0.00)->change();
            $table->decimal('yield_percentage', 8, 2)->default(0.00)->change();
            $table->decimal('total_rupiah', 14, 2)->default(0.00)->change();
        });

        Schema::table('payroll_attendances', function (Blueprint $table) {
            $table->integer('total_bongkar')->default(0)->change();
            $table->integer('total_muat')->default(0)->change();
            $table->integer('total_lembur')->default(0)->change();
            $table->integer('total_overtime')->default(0)->change();
            $table->integer('total_absen')->default(0)->change();
            $table->integer('net_productivity')->default(0)->change();
            $table->integer('previous_accumulated_absen')->default(0)->change();
            $table->integer('grand_total_absen')->default(0)->change();
        });

        Schema::table('payroll_attendance_days', function (Blueprint $table) {
            $table->unsignedTinyInteger('bongkar')->default(0)->change();
            $table->unsignedTinyInteger('muat')->default(0)->change();
            $table->unsignedTinyInteger('lembur')->default(0)->change();
            $table->unsignedTinyInteger('overtime')->default(0)->change();
            $table->unsignedTinyInteger('absen')->default(0)->change();
        });

        Schema::table('payroll_periods', function (Blueprint $table) {
            $table->dropColumn('external_dependency_status');
        });
    }
};
