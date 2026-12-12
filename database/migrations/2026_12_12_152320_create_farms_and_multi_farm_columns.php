<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables scoped to a farm in multi-farm deployments.
     *
     * @var list<string>
     */
    private array $farmScopedTables = [
        'sheds',
        'accounts',
        'suppliers',
        'customers',
        'animals',
        'batches',
        'animal_purchases',
        'items',
        'stock_movements',
        'purchases',
        'feed_mix_logs',
        'feed_consumptions',
        'cost_entries',
        'vaccinations',
        'treatments',
        'deaths',
        'heat_records',
        'breeding_records',
        'pregnancy_checks',
        'births',
        'milk_records',
        'milk_usages',
        'egg_records',
        'milk_deliveries',
        'sales',
        'payments',
        'expenses',
        'employees',
        'employee_advances',
        'salary_sheets',
        'salary_payments',
        'transactions',
        'capital_entries',
        'loans',
        'loan_payments',
    ];

    public function up(): void
    {
        Schema::create('farms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 40)->unique();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('currency_symbol', 10)->default('৳');
            $table->decimal('default_milk_price', 10, 2)->default(70);
            $table->decimal('default_egg_price', 10, 2)->default(12);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('farm_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained('farms')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['farm_id', 'user_id']);
        });

        foreach ($this->farmScopedTables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('farm_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('farms')
                    ->nullOnDelete();
                $table->index('farm_id');
            });
        }

        Schema::table('salary_sheets', function (Blueprint $table) {
            $table->dropUnique(['month', 'year']);
            $table->unique(['farm_id', 'month', 'year']);
        });
    }

    public function down(): void
    {
        Schema::table('salary_sheets', function (Blueprint $table) {
            $table->dropUnique(['farm_id', 'month', 'year']);
            $table->unique(['month', 'year']);
        });

        foreach (array_reverse($this->farmScopedTables) as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('farm_id');
            });
        }

        Schema::dropIfExists('farm_user');
        Schema::dropIfExists('farms');
    }
};
