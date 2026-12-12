<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qurbani_animals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->nullable()->constrained('farms')->nullOnDelete();
            $table->foreignId('animal_id')->constrained('animals')->restrictOnDelete();
            $table->unsignedSmallInteger('season_year');
            $table->string('season_label', 80)->nullable();
            $table->string('teeth_count', 40)->nullable();
            $table->decimal('live_weight_kg', 8, 2)->nullable();
            $table->decimal('asking_price', 14, 2)->default(0);
            $table->decimal('min_price', 14, 2)->default(0);
            $table->decimal('agreed_price', 14, 2)->default(0);
            $table->decimal('advance_amount', 14, 2)->default(0);
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->date('booking_date')->nullable();
            $table->date('delivery_date')->nullable();
            $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
            $table->enum('status', ['available', 'booked', 'sold', 'cancelled'])->default('available');
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['animal_id', 'season_year']);
            $table->index(['farm_id', 'season_year', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qurbani_animals');
    }
};
