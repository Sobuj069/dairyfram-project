<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farm_settings', function (Blueprint $table) {
            $table->boolean('sms_enabled')->default(false)->after('locale');
            $table->string('sms_driver', 40)->default('log')->after('sms_enabled');
            $table->string('sms_api_url')->nullable()->after('sms_driver');
            $table->string('sms_api_key')->nullable()->after('sms_api_url');
            $table->string('sms_sender_id', 60)->nullable()->after('sms_api_key');
            $table->boolean('sms_send_on_milk_bill')->default(true)->after('sms_sender_id');
            $table->boolean('sms_send_on_reminders')->default(false)->after('sms_send_on_milk_bill');
        });

        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->nullable()->constrained('farms')->nullOnDelete();
            $table->string('recipient_phone', 40);
            $table->string('recipient_name')->nullable();
            $table->string('category', 40)->default('manual');
            $table->nullableMorphs('related');
            $table->text('message');
            $table->string('provider', 40)->default('log');
            $table->enum('status', ['sent', 'logged', 'failed'])->default('logged');
            $table->text('provider_response')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['category', 'status']);
            $table->index('farm_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');

        Schema::table('farm_settings', function (Blueprint $table) {
            $table->dropColumn([
                'sms_enabled',
                'sms_driver',
                'sms_api_url',
                'sms_api_key',
                'sms_sender_id',
                'sms_send_on_milk_bill',
                'sms_send_on_reminders',
            ]);
        });
    }
};
