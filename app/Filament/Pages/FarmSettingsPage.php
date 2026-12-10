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

    protected static string|UnitEnum|null $navigationGroup = 'Setup';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Farm Settings';

    protected static ?string $title = 'Farm Settings (ফার্ম সেটিংস)';

    protected string $view = 'filament.pages.farm-settings';

    public string $farm_name = '';

    public ?string $tagline = '';

    public ?string $phone = '';

    public ?string $email = '';

    public ?string $address = '';

    public string $currency_symbol = '৳';

    public float $default_milk_price = 70.0;

    public float $default_egg_price = 12.0;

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
        ]);

        Notification::make()->title('Farm settings updated')->success()->send();
    }
}
