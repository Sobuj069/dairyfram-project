<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->decimal('amount', 12, 2);
            $table->decimal('recovered_amount', 12, 2)->default(0);
            $table->foreignId('account_id')->constrained()->restrictOnDelete();
            $table->enum('status', ['open', 'partial', 'settled'])->default('open');
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['employee_id', 'status']);
        });

        Schema::create('salary_sheets', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year');
            $table->date('generated_date');
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('status', ['draft', 'paid'])->default('draft');
            $table->decimal('total_base', 14, 2)->default(0);
            $table->decimal('total_bonus', 14, 2)->default(0);
            $table->decimal('total_deduction', 14, 2)->default(0);
            $table->decimal('total_net', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['month', 'year']);
        });

        Schema::create('salary_sheet_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salary_sheet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('present_days')->default(0);
            $table->unsignedSmallInteger('half_days')->default(0);
            $table->unsignedSmallInteger('absent_days')->default(0);
            $table->unsignedSmallInteger('leave_days')->default(0);
            $table->decimal('base_salary', 12, 2)->default(0);
            $table->decimal('bonus', 12, 2)->default(0);
            $table->decimal('deduction', 12, 2)->default(0);
            $table->decimal('advance_deduction', 12, 2)->default(0);
            $table->decimal('net_payable', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['salary_sheet_id', 'employee_id']);
        });

        Schema::table('salary_payments', function (Blueprint $table) {
            $table->foreignId('salary_sheet_id')->nullable()->after('employee_id')->constrained()->nullOnDelete();
            $table->decimal('advance_deduction', 12, 2)->default(0)->after('deduction');
        });

        Schema::create('employee_advance_deductions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_advance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('salary_payment_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->timestamps();

            $table->unique(['employee_advance_id', 'salary_payment_id'], 'adv_deduction_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_advance_deductions');

        Schema::table('salary_payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('salary_sheet_id');
            $table->dropColumn('advance_deduction');
        });

        Schema::dropIfExists('salary_sheet_items');
        Schema::dropIfExists('salary_sheets');
        Schema::dropIfExists('employee_advances');
    }
};
