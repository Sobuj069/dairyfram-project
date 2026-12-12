<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('milk_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->decimal('morning_qty', 10, 2)->default(0);
            $table->decimal('evening_qty', 10, 2)->default(0);
            $table->decimal('total_qty', 10, 2)->default(0);
            $table->decimal('rate_per_litre', 10, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['customer_id', 'date']);
            $table->index(['date', 'sale_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('milk_deliveries');
    }
};
