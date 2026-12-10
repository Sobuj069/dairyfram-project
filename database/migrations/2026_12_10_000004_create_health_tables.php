<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vaccines', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('animal_type_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('interval_days')->nullable();
            $table->string('dosage')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vaccinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vaccine_id')->constrained()->restrictOnDelete();
            $table->foreignId('item_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('qty_used', 10, 3)->default(0);
            $table->morphs('target'); // Animal or Batch
            $table->date('date');
            $table->date('next_due_date')->nullable();
            $table->decimal('cost', 12, 2)->default(0);
            $table->string('administered_by')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['date', 'next_due_date']);
        });

        Schema::create('treatments', function (Blueprint $table) {
            $table->id();
            $table->morphs('target'); // Animal or Batch
            $table->date('date');
            $table->string('disease');
            $table->text('symptoms')->nullable();
            $table->string('doctor_name')->nullable();
            $table->decimal('doctor_fee', 12, 2)->default(0);
            $table->decimal('medicine_cost', 12, 2)->default(0);
            $table->decimal('total_cost', 12, 2)->default(0);
            $table->unsignedSmallInteger('withdrawal_days')->default(0);
            $table->date('withdrawal_until')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->enum('status', ['ongoing', 'recovered', 'deceased'])->default('ongoing');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['date', 'withdrawal_until']);
        });

        Schema::create('treatment_medicines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('treatment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->decimal('qty', 10, 3);
            $table->decimal('unit_cost', 12, 4)->default(0);
            $table->decimal('total_cost', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('deaths', function (Blueprint $table) {
            $table->id();
            $table->morphs('target'); // Animal or Batch
            $table->date('date');
            $table->unsignedInteger('qty')->default(1);
            $table->string('cause')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deaths');
        Schema::dropIfExists('treatment_medicines');
        Schema::dropIfExists('treatments');
        Schema::dropIfExists('vaccinations');
        Schema::dropIfExists('vaccines');
    }
};
