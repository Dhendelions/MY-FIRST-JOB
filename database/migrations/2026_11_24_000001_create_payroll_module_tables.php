<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Employee Master Data & Compensation Settings (persists independently across periods)
        Schema::create('payroll_employees', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('employee_code', 50)->nullable()->unique();
            $table->string('name', 255);
            $table->string('nik', 50)->nullable();
            $table->string('department', 100)->default('Produksi');
            $table->string('role_type', 50)->default('operasional'); // staf, operasional, borongan
            $table->decimal('base_salary', 14, 2)->default(0.00);
            $table->decimal('reference_base_salary', 14, 2)->default(0.00);
            $table->decimal('daily_allowance', 14, 2)->default(0.00);
            $table->decimal('fixed_allowance', 14, 2)->default(0.00);
            $table->decimal('staff_allowance', 14, 2)->default(0.00);
            $table->decimal('default_bonus', 14, 2)->default(0.00);
            $table->boolean('eligible_for_thr')->default(true);
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account_number', 100)->nullable();
            $table->string('bank_account_holder', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->date('join_date')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'role_type']);
            $table->index(['is_active', 'sort_order']);
            $table->index('name');
        });

        // 2. Payroll Periods (Integrates directly into Operational Year -> Monthly Workspace hierarchy)
        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('operational_year_id')->constrained('operational_years')->cascadeOnDelete();
            $table->foreignId('monthly_workspace_id')->unique()->constrained('monthly_workspaces')->cascadeOnDelete();
            $table->date('cut_off_start_date')->nullable(); // 21st of previous month
            $table->date('cut_off_end_date')->nullable();   // 20th of current month
            $table->unsignedTinyInteger('calendar_days')->default(31);
            $table->unsignedTinyInteger('work_days')->default(26);
            $table->decimal('trimming_rate_per_kg', 10, 2)->default(1650.00);
            $table->decimal('daily_allowance_constant', 14, 2)->default(250000.00);
            $table->decimal('staff_allowance_constant', 14, 2)->default(500000.00);
            $table->decimal('payroll_target_budget', 15, 2)->default(50000000.00);
            $table->decimal('trimming_target_budget', 15, 2)->default(10000000.00);
            $table->json('worksheet_configs')->nullable();
            $table->string('status', 30)->default('draft'); // draft, calculated, approved, paid, locked
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['operational_year_id', 'monthly_workspace_id'], 'payroll_periods_year_workspace_unique');
            $table->index(['operational_year_id', 'status']);
        });

        // 3. Monthly Payroll Records & Calculation Components (per employee per period)
        Schema::create('payroll_records', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('payroll_employees')->restrictOnDelete();
            $table->unsignedInteger('row_order')->default(0);
            $table->string('employee_group', 30)->default('operasional'); // staf, operasional
            $table->decimal('base_salary', 14, 2)->default(0.00);
            $table->decimal('reference_base_salary', 14, 2)->default(0.00);
            $table->decimal('salary_variance', 14, 2)->default(0.00);
            $table->decimal('bonus', 14, 2)->default(0.00);
            $table->decimal('duty_bongkar', 14, 2)->default(0.00);
            $table->decimal('duty_muat', 14, 2)->default(0.00);
            $table->decimal('duty_lembur', 14, 2)->default(0.00);
            $table->decimal('duty_overtime', 14, 2)->default(0.00);
            $table->decimal('absence_deduction', 14, 2)->default(0.00);
            $table->decimal('allowances_total', 14, 2)->default(0.00);
            $table->decimal('staff_allowance', 14, 2)->default(0.00);
            $table->decimal('daily_allowance_factor', 14, 2)->default(0.00);
            $table->decimal('gross_salary', 14, 2)->default(0.00);
            $table->decimal('net_salary', 14, 2)->default(0.00);
            $table->decimal('rate_per_calendar_day', 14, 2)->default(0.00);
            $table->decimal('rate_per_work_day', 14, 2)->default(0.00);
            $table->decimal('adjusted_daily_rate', 14, 2)->default(0.00);
            $table->string('payment_status', 30)->default('unpaid'); // unpaid, pending, paid
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_method', 50)->nullable();
            $table->string('payment_reference', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['payroll_period_id', 'employee_id']);
            $table->index(['payroll_period_id', 'row_order']);
            $table->index('payment_status');
        });

        // 4. Attendance Summary per Employee (Absensi worksheet)
        Schema::create('payroll_attendances', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('payroll_employees')->restrictOnDelete();
            $table->unsignedInteger('row_order')->default(0);
            $table->integer('total_bongkar')->default(0);
            $table->integer('total_muat')->default(0);
            $table->integer('total_lembur')->default(0);
            $table->integer('total_overtime')->default(0);
            $table->integer('total_absen')->default(0);
            $table->integer('net_productivity')->default(0);
            $table->integer('previous_accumulated_absen')->default(0);
            $table->integer('grand_total_absen')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['payroll_period_id', 'employee_id']);
            $table->index(['payroll_period_id', 'row_order']);
        });

        // 5. Daily Attendance Activities (31-day cycle: 21st of prev month to 20th of current month)
        Schema::create('payroll_attendance_days', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('payroll_attendance_id')->constrained('payroll_attendances')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_number'); // 1..31
            $table->date('date')->nullable();
            $table->unsignedTinyInteger('bongkar')->default(0);
            $table->unsignedTinyInteger('muat')->default(0);
            $table->unsignedTinyInteger('lembur')->default(0);
            $table->unsignedTinyInteger('overtime')->default(0);
            $table->unsignedTinyInteger('absen')->default(0);
            $table->timestamps();

            $table->unique(['payroll_attendance_id', 'day_number']);
            $table->index('date');
        });

        // 6. Borongan Trimming Batches (Daily production batches)
        Schema::create('payroll_borongan_batches', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->string('date_label', 50);
            $table->date('transaction_date')->nullable();
            $table->decimal('raw_material_kg', 12, 2)->default(0.00);
            $table->decimal('total_assigned_bahan_kg', 12, 2)->default(0.00);
            $table->decimal('total_yield_hasil_kg', 12, 2)->default(0.00);
            $table->decimal('assigned_percentage', 8, 2)->default(0.00);
            $table->decimal('yield_percentage', 8, 2)->default(0.00);
            $table->decimal('rate_per_kg', 10, 2)->default(1650.00);
            $table->decimal('total_rupiah', 14, 2)->default(0.00);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['payroll_period_id', 'sort_order']);
            $table->index('transaction_date');
        });

        // 7. Borongan Calculation Details per Worker per Batch
        Schema::create('payroll_borongan_items', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('borongan_batch_id')->constrained('payroll_borongan_batches')->cascadeOnDelete();
            $table->string('worker_name', 100);
            $table->foreignId('employee_id')->nullable()->constrained('payroll_employees')->nullOnDelete();
            $table->decimal('raw_material_kg', 12, 2)->default(0.00);
            $table->decimal('fillet_yield_kg', 12, 2)->default(0.00);
            $table->decimal('rate_per_kg', 10, 2)->default(1650.00);
            $table->decimal('wage_rupiah', 14, 2)->default(0.00);
            $table->decimal('average_kg', 10, 2)->default(0.00);
            $table->decimal('yield_percentage', 6, 2)->default(0.00);
            $table->timestamps();

            $table->unique(['borongan_batch_id', 'worker_name'], 'payroll_borongan_items_batch_worker_unique');
            $table->index('employee_id');
        });

        // 8. Borongan Monthly Summaries & Payment Reconciliations
        Schema::create('payroll_borongan_summaries', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->string('worker_name', 100);
            $table->foreignId('employee_id')->nullable()->constrained('payroll_employees')->nullOnDelete();
            $table->decimal('total_rm_kg', 12, 2)->default(0.00);
            $table->decimal('total_hasil_kg', 12, 2)->default(0.00);
            $table->decimal('total_gross_wage', 14, 2)->default(0.00);
            $table->decimal('average_yield_percentage', 6, 2)->default(0.00);
            $table->decimal('pending_wage', 14, 2)->default(0.00);
            $table->decimal('total_payable_wage', 14, 2)->default(0.00);
            $table->decimal('paid_wage', 14, 2)->default(0.00);
            $table->decimal('difference_wage', 14, 2)->default(0.00);
            $table->string('payment_status', 30)->default('unpaid');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['payroll_period_id', 'worker_name']);
            $table->index('employee_id');
        });

        // 9. THR Records (THR worksheet)
        Schema::create('payroll_thr_records', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('payroll_employees')->restrictOnDelete();
            $table->unsignedInteger('row_order')->default(0);
            $table->decimal('base_salary', 14, 2)->default(0.00);
            $table->unsignedTinyInteger('service_months')->default(0);
            $table->decimal('thr_amount', 14, 2)->default(0.00);
            $table->string('payment_status', 30)->default('unpaid');
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_method', 50)->nullable();
            $table->string('payment_reference', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['payroll_period_id', 'employee_id']);
            $table->index(['payroll_period_id', 'row_order']);
            $table->index('payment_status');
        });

        // 10. Payroll Audit Logs
        Schema::create('payroll_audit_logs', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name', 255);
            $table->string('action', 100);
            $table->string('entity_type', 100);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('description');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['payroll_period_id', 'action']);
            $table->index(['entity_type', 'entity_id']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations in reverse dependency order.
     */
    public function down(): void
    {
        Schema::dropIfExists('payroll_audit_logs');
        Schema::dropIfExists('payroll_thr_records');
        Schema::dropIfExists('payroll_borongan_summaries');
        Schema::dropIfExists('payroll_borongan_items');
        Schema::dropIfExists('payroll_borongan_batches');
        Schema::dropIfExists('payroll_attendance_days');
        Schema::dropIfExists('payroll_attendances');
        Schema::dropIfExists('payroll_records');
        Schema::dropIfExists('payroll_periods');
        Schema::dropIfExists('payroll_employees');
    }
};
