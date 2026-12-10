<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('heat_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('symptoms')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('breeding_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->enum('method', ['ai', 'natural'])->default('ai');
            $table->foreignId('sire_id')->nullable()->constrained('animals')->nullOnDelete();
            $table->string('semen_breed')->nullable();
            $table->string('semen_code')->nullable();
            $table->string('technician')->nullable();
            $table->decimal('cost', 12, 2)->default(0);
            $table->date('expected_calving_date')->nullable();
            $table->enum('status', ['pending', 'pregnant', 'failed', 'calved'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['animal_id', 'status']);
        });

        Schema::create('pregnancy_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('breeding_record_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('animal_id')->constrained()->cascadeOnDelete();
            $table->date('check_date');
            $table->enum('result', ['pregnant', 'not_pregnant', 'uncertain'])->default('pregnant');
            $table->string('checked_by')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('births', function (Blueprint $table) {
            $table->id();
            $table->foreignId('breeding_record_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('mother_id')->constrained('animals')->restrictOnDelete();
            $table->date('birth_date');
            $table->string('calf_tag_no')->nullable();
            $table->string('calf_name')->nullable();
            $table->enum('calf_gender', ['female', 'male'])->default('female');
            $table->decimal('birth_weight_kg', 8, 2)->nullable();
            $table->foreignId('calf_breed_id')->nullable()->constrained('breeds')->nullOnDelete();
            $table->foreignId('calf_shed_id')->nullable()->constrained('sheds')->nullOnDelete();
            $table->enum('status', ['alive', 'stillborn'])->default('alive');
            $table->foreignId('child_animal_id')->nullable()->constrained('animals')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('milk_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->decimal('morning_qty', 8, 2)->default(0);
            $table->decimal('evening_qty', 8, 2)->default(0);
            $table->decimal('total_qty', 8, 2)->default(0);
            $table->decimal('fat_percent', 5, 2)->nullable();
            $table->decimal('estimated_rate', 10, 2)->default(70.00);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['animal_id', 'date']);
            $table->index('date');
        });

        Schema::create('milk_usages', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->enum('usage_type', ['calf_feeding', 'farm_use', 'spoilage', 'processing'])->default('calf_feeding');
            $table->decimal('qty', 8, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('egg_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('good_qty')->default(0);
            $table->unsignedInteger('broken_qty')->default(0);
            $table->unsignedInteger('total_qty')->default(0);
            $table->decimal('estimated_rate', 10, 2)->default(12.00);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['batch_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('egg_records');
        Schema::dropIfExists('milk_usages');
        Schema::dropIfExists('milk_records');
        Schema::dropIfExists('births');
        Schema::dropIfExists('pregnancy_checks');
        Schema::dropIfExists('breeding_records');
        Schema::dropIfExists('heat_records');
    }
};
