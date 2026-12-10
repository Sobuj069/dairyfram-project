<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // গরু, ছাগল, মুরগি, হাঁস ...
        Schema::create('animal_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('name_bn')->nullable();
            // individual = প্রতিটা পশু আলাদা (গরু/ছাগল), batch = দল হিসেবে (মুরগি/হাঁস)
            $table->enum('tracking_mode', ['individual', 'batch'])->default('individual');
            $table->unsignedSmallInteger('gestation_days')->nullable(); // গর্ভকাল (দিন)
            $table->boolean('produces_milk')->default(false);
            $table->boolean('produces_eggs')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('breeds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_type_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('origin')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['animal_type_id', 'name']);
        });

        Schema::create('sheds', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->foreignId('animal_type_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('capacity')->default(0);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('short_name', 20);
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            // animal = পশু বিক্রেতা/হাট, feed = খাবার, medicine = ওষুধ, other
            $table->enum('type', ['animal', 'feed', 'medicine', 'equipment', 'other'])->default('other');
            $table->decimal('opening_balance', 14, 2)->default(0); // আমাদের কাছে পাবে (+)
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->enum('type', ['retail', 'wholesale', 'milk_daily', 'other'])->default('retail');
            $table->decimal('opening_balance', 14, 2)->default(0); // আমাদের পাবে না, আমরা পাবো (+)
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // ক্যাশ, ব্যাংক, bKash, Nagad
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('type', ['cash', 'bank', 'mobile_banking'])->default('cash');
            $table->string('account_no')->nullable();
            $table->string('bank_name')->nullable();
            $table->decimal('opening_balance', 14, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('units');
        Schema::dropIfExists('sheds');
        Schema::dropIfExists('breeds');
        Schema::dropIfExists('animal_types');
    }
};
