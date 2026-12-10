<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farm_settings', function (Blueprint $table) {
            $table->id();
            $table->string('farm_name')->default('Dairy Farm');
            $table->string('tagline')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('currency_symbol', 10)->default('৳');
            $table->decimal('default_milk_price', 10, 2)->default(70.00);
            $table->decimal('default_egg_price', 10, 2)->default(12.00);
            $table->string('locale', 10)->default('en');
            $table->timestamps();
        });

        Schema::create('animals', function (Blueprint $table) {
            $table->id();
            $table->string('tag_no')->unique();
            $table->string('name')->nullable();
            $table->foreignId('animal_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('breed_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('gender', ['female', 'male'])->default('female');
            $table->string('category', 50)->default('cow'); // cow, bull, heifer, calf, fattening, doe, buck, kid
            $table->date('birth_date')->nullable();
            $table->string('color', 80)->nullable();
            $table->string('photo')->nullable();
            $table->foreignId('shed_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('source', ['purchase', 'birth'])->default('purchase');
            $table->foreignId('mother_id')->nullable()->constrained('animals')->nullOnDelete();
            $table->foreignId('father_id')->nullable()->constrained('animals')->nullOnDelete();
            $table->decimal('purchase_price', 14, 2)->default(0);
            $table->date('purchase_date')->nullable();
            $table->decimal('initial_weight_kg', 8, 2)->nullable();
            $table->enum('status', ['active', 'pregnant', 'lactating', 'dry', 'sick', 'sold', 'dead', 'slaughtered'])->default('active');
            $table->date('status_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['animal_type_id', 'status']);
            $table->index(['shed_id', 'status']);
        });

        Schema::create('animal_weights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->decimal('weight_kg', 8, 2);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['animal_id', 'date']);
        });

        Schema::create('animal_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_shed_id')->nullable()->constrained('sheds')->nullOnDelete();
            $table->foreignId('to_shed_id')->constrained('sheds')->restrictOnDelete();
            $table->date('transfer_date');
            $table->string('reason')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_no')->unique();
            $table->string('name');
            $table->foreignId('animal_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('breed_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('batch_type', ['broiler', 'layer', 'sonali', 'duck', 'other'])->default('broiler');
            $table->foreignId('shed_id')->nullable()->constrained()->nullOnDelete();
            $table->date('start_date');
            $table->unsignedInteger('initial_qty');
            $table->unsignedInteger('current_qty');
            $table->decimal('cost_per_unit', 12, 2)->default(0);
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->enum('status', ['running', 'closed'])->default('running');
            $table->date('closed_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['animal_type_id', 'status']);
            $table->index(['shed_id', 'status']);
        });

        Schema::create('batch_daily_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('mortality')->default(0);
            $table->decimal('feed_kg', 10, 2)->default(0);
            $table->decimal('avg_weight_kg', 8, 3)->nullable();
            $table->unsignedInteger('eggs_good')->default(0);
            $table->unsignedInteger('eggs_broken')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['batch_id', 'date']);
        });

        Schema::create('animal_purchases', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no')->unique();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->date('purchase_date');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('transport_cost', 12, 2)->default(0);
            $table->decimal('other_cost', 12, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('animal_purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('animal_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('breed_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('shed_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('tracking_mode', ['individual', 'batch'])->default('individual');
            // Individual fields
            $table->string('tag_no')->nullable();
            $table->string('name')->nullable();
            $table->enum('gender', ['female', 'male'])->default('female');
            $table->string('category', 50)->default('cow');
            $table->date('birth_date')->nullable();
            $table->string('color', 80)->nullable();
            $table->decimal('weight_kg', 8, 2)->nullable();
            // Batch fields
            $table->string('batch_no')->nullable();
            $table->string('batch_name')->nullable();
            $table->enum('batch_type', ['broiler', 'layer', 'sonali', 'duck', 'other'])->default('broiler');
            $table->unsignedInteger('qty')->default(1);
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->decimal('total_price', 14, 2)->default(0);
            // Created links
            $table->foreignId('animal_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('animal_purchase_items');
        Schema::dropIfExists('animal_purchases');
        Schema::dropIfExists('batch_daily_records');
        Schema::dropIfExists('batches');
        Schema::dropIfExists('animal_transfers');
        Schema::dropIfExists('animal_weights');
        Schema::dropIfExists('animals');
        Schema::dropIfExists('farm_settings');
    }
};
