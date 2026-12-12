<?php

namespace App\Services;

use App\Models\FarmSetting;
use App\Models\Sale;
use App\Models\SmsLog;
use App\Support\FarmContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SmsService
{
    public const DRIVER_LOG = 'log';

    public const DRIVER_WEBHOOK = 'webhook';

    /**
     * @return array<string, string>
     */
    public static function drivers(): array
    {
        return [
            self::DRIVER_LOG => __('Log Only (Local / Test)'),
            self::DRIVER_WEBHOOK => __('HTTP Webhook / Gateway'),
        ];
    }

    /**
     * Send an SMS notification through the configured gateway or log driver.
     */
    public function send(
        string $phone,
        string $message,
        string $category = 'manual',
        ?string $recipientName = null,
        ?Model $related = null
    ): SmsLog {
        $settings = FarmSetting::current();
        $cleanPhone = trim($phone);
        $driver = $settings->sms_driver ?: self::DRIVER_LOG;
        $status = SmsLog::STATUS_LOGGED;
        $responseBody = 'Logged locally';

        if ($settings->sms_enabled && $driver === self::DRIVER_WEBHOOK && filled($settings->sms_api_url)) {
            try {
                $response = Http::timeout(10)->post((string) $settings->sms_api_url, [
                    'api_key' => $settings->sms_api_key,
                    'sender_id' => $settings->sms_sender_id ?: $settings->farm_name,
                    'to' => $cleanPhone,
                    'message' => $message,
                    'category' => $category,
                ]);

                $status = $response->successful() ? SmsLog::STATUS_SENT : SmsLog::STATUS_FAILED;
                $responseBody = mb_substr((string) $response->body(), 0, 500);
            } catch (Throwable $e) {
                $status = SmsLog::STATUS_FAILED;
                $responseBody = mb_substr($e->getMessage(), 0, 500);
            }
        } else {
            Log::info('SMS notification', [
                'to' => $cleanPhone,
                'category' => $category,
                'message' => $message,
            ]);
        }

        return SmsLog::create([
            'farm_id' => $related?->getAttribute('farm_id') ?? FarmContext::currentIdForCreate(),
            'recipient_phone' => $cleanPhone,
            'recipient_name' => $recipientName,
            'category' => $category,
            'related_type' => $related ? $related::class : null,
            'related_id' => $related?->getKey(),
            'message' => $message,
            'provider' => $driver,
            'status' => $status,
            'provider_response' => $responseBody,
            'sent_at' => now(),
            'user_id' => auth()->id(),
        ]);
    }

    /**
     * Send a monthly milk bill summary SMS to the customer if they have a phone number.
     */
    public function sendMonthlyMilkBillSms(Sale $sale): ?SmsLog
    {
        $sale->loadMissing('customer');
        $customer = $sale->customer;

        if (! $customer || blank($customer->phone)) {
            return null;
        }

        $farmName = FarmContext::activeFarm()?->name ?: FarmSetting::current()->farm_name;
        $currency = FarmSetting::current()->currency_symbol ?: '৳';
        $total = number_format((float) $sale->total_amount, 2);
        $due = number_format($sale->due_amount, 2);

        $message = "{$farmName}: Invoice {$sale->invoice_no} for {$sale->sale_date->format('M Y')}. Total {$currency}{$total}, Due {$currency}{$due}. Thank you.";

        return $this->send(
            (string) $customer->phone,
            $message,
            'milk_bill',
            $customer->name,
            $sale
        );
    }

    /**
     * Send an operational reminder summary SMS to a phone number.
     *
     * @param  array{dueVaccinations: int, upcomingBirths: int, lowStockItems: int, expiringItems: int, unpaidSales: int}  $summary
     */
    public function sendReminderAlertSms(string $phone, array $summary): SmsLog
    {
        $farmName = FarmContext::activeFarm()?->name ?: FarmSetting::current()->farm_name;
        $parts = array_filter([
            $summary['dueVaccinations'] > 0 ? "Vaccines: {$summary['dueVaccinations']}" : null,
            $summary['upcomingBirths'] > 0 ? "Births: {$summary['upcomingBirths']}" : null,
            $summary['lowStockItems'] > 0 ? "Low Stock: {$summary['lowStockItems']}" : null,
            $summary['expiringItems'] > 0 ? "Expiring: {$summary['expiringItems']}" : null,
            $summary['unpaidSales'] > 0 ? "Unpaid: {$summary['unpaidSales']}" : null,
        ]);

        $message = "{$farmName} Alerts: ".implode(', ', $parts);

        return $this->send($phone, $message, 'reminder', $farmName);
    }
}
