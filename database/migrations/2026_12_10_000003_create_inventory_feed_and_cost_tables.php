<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku')->nullable()->unique();
            $table->enum('type', ['feed', 'medicine', 'equipment', 'product'])->default('feed');
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->decimal('current_stock', 12, 3)->default(0);
            $table->decimal('avg_cost', 12, 4)->default(0);
            $table->decimal('reorder_level', 12, 3)->default(0);
            $table->date('expiry_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['type', 'is_active']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->enum('direction', ['in', 'out'])->default('in');
            $table->decimal('qty', 12, 3);
            $table->decimal('unit_cost', 12, 4)->default(0);
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->nullableMorphs('reference');
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['item_id', 'date']);
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no')->unique();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->date('purchase_date');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('other_cost', 12, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->decimal('paid_amount', 14, 2)->default(0);
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->decimal('qty', 12, 3);
            $table->decimal('unit_price', 12, 4);
            $table->decimal('total_price', 14, 2);
            $table->date('expiry_date')->nullable();
            $table->timestamps();
        });

        Schema::create('feed_formulas', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->foreignId('output_item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->foreignId('animal_type_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('feed_formula_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feed_formula_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->decimal('percentage', 6, 2);
            $table->timestamps();
        });

        Schema::create('feed_mix_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feed_formula_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->decimal('total_qty', 12, 3);
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->decimal('unit_cost', 12, 4)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('feed_consumptions', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->decimal('qty', 12, 3);
            $table->decimal('unit_cost', 12, 4)->default(0);
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->morphs('target'); // Animal, Batch, or Shed
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index('date');
        });

        Schema::create('cost_entries', function (Blueprint $table) {
            $table->id();
            $table->nullableMorphs('costable'); // Animal or Batch (null = unallocated farm overhead)
            $table->enum('cost_type', ['purchase', 'feed', 'medicine', 'vaccine', 'breeding', 'labor', 'overhead', 'other']);
            $table->decimal('amount', 14, 2);
            $table->date('date');
            $table->string('description')->nullable();
            $table->nullableMorphs('source');
            $table->timestamps();

            $table->index(['cost_type', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cost_entries');
        Schema::dropIfExists('feed_consumptions');
        Schema::dropIfExists('feed_mix_logs');
        Schema::dropIfExists('feed_formula_items');
        Schema::dropIfExists('feed_formulas');
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('items');
    }
};
