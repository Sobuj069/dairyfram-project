<div class="flex items-center gap-2 px-2 text-xs">
    <x-filament-panels::theme-switcher />
    <div class="flex items-center gap-1">
        <a href="{{ route('locale.switch', 'en') }}"
           class="rounded px-2 py-1 {{ app()->getLocale() === 'en' ? 'bg-emerald-600 text-white font-semibold' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800' }}">
            EN
        </a>
        <a href="{{ route('locale.switch', 'bn') }}"
           class="rounded px-2 py-1 {{ app()->getLocale() === 'bn' ? 'bg-emerald-600 text-white font-semibold' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800' }}">
            বাংলা
        </a>
    </div>
</div>
