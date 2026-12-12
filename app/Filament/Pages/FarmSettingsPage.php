<?php

namespace App\Filament\Pages;

use App\Models\FarmSetting;
use App\Support\RoleAccess;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class FarmSettingsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.farm-settings';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Setup');
    }

    public static function getNavigationLabel(): string
    {
        return __('Farm Settings');
    }

    public function getTitle(): string
    {
        return __('Farm Settings');
    }

    public string $farm_name = '';

    public ?string $tagline = '';

    public ?string $phone = '';

    public ?string $email = '';

    public ?string $address = '';

    public string $currency_symbol = '৳';

    public float $default_milk_price = 70.0;

    public float $default_egg_price = 12.0;

    public bool $sms_enabled = false;

    public string $sms_driver = 'log';

    public ?string $sms_api_url = '';

    public ?string $sms_api_key = '';

    public ?string $sms_sender_id = '';

    public bool $sms_send_on_milk_bill = true;

    public bool $sms_send_on_reminders = false;

    public static function canAccess(): bool
    {
        return RoleAccess::allows(RoleAccess::ADMIN_ONLY);
    }

    public function mount(): void
    {
        $s = FarmSetting::current();
        $this->farm_name = $s->farm_name;
        $this->tagline = $s->tagline;
        $this->phone = $s->phone;
        $this->email = $s->email;
        $this->address = $s->address;
        $this->currency_symbol = $s->currency_symbol;
        $this->default_milk_price = (float) $s->default_milk_price;
        $this->default_egg_price = (float) $s->default_egg_price;
        $this->sms_enabled = (bool) $s->sms_enabled;
        $this->sms_driver = $s->sms_driver ?: 'log';
        $this->sms_api_url = $s->sms_api_url;
        $this->sms_api_key = $s->sms_api_key;
        $this->sms_sender_id = $s->sms_sender_id;
        $this->sms_send_on_milk_bill = (bool) $s->sms_send_on_milk_bill;
        $this->sms_send_on_reminders = (bool) $s->sms_send_on_reminders;
    }

    public function save(): void
    {
        $s = FarmSetting::current();
        $s->update([
            'farm_name' => $this->farm_name,
            'tagline' => $this->tagline,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'currency_symbol' => $this->currency_symbol,
            'default_milk_price' => $this->default_milk_price,
            'default_egg_price' => $this->default_egg_price,
            'sms_enabled' => $this->sms_enabled,
            'sms_driver' => $this->sms_driver,
            'sms_api_url' => $this->sms_api_url ?: null,
            'sms_api_key' => $this->sms_api_key ?: null,
            'sms_sender_id' => $this->sms_sender_id ?: null,
            'sms_send_on_milk_bill' => $this->sms_send_on_milk_bill,
            'sms_send_on_reminders' => $this->sms_send_on_reminders,
        ]);

        Notification::make()->title(__('Farm settings updated'))->success()->send();
    }
}
