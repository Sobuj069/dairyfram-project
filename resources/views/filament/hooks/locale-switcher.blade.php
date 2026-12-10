<div class="h-topbar-controls">
    <x-filament-panels::theme-switcher />
    <div class="h-locale-group">
        <a href="{{ route('locale.switch', 'en') }}"
           class="h-locale-btn {{ app()->getLocale() === 'en' ? 'active' : '' }}">
            EN
        </a>
        <a href="{{ route('locale.switch', 'bn') }}"
           class="h-locale-btn {{ app()->getLocale() === 'bn' ? 'active' : '' }}">
            বাংলা
        </a>
    </div>
</div>
