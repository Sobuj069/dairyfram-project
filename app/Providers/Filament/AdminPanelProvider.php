<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Http\Middleware\SetLocale;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->brandName(fn (): string => __('Dairy Farm'))
            ->brandLogo(fn () => view('filament.hooks.brand-logo'))
            ->brandLogoHeight('2.125rem')
            ->favicon(asset('images/dairyfarm-logo.png'))
            ->defaultThemeMode(ThemeMode::Light)
            ->darkMode(true)
            ->themeSwitcher(true)
            ->databaseNotifications()
            ->colors([
                'primary' => [
                    50 => '#f1f6f3',
                    100 => '#e6efea',
                    200 => '#c7d8d0',
                    300 => '#9fbcb1',
                    400 => '#5b8a7a',
                    500 => '#285446',
                    600 => '#1d4338',
                    700 => '#16332c',
                    800 => '#132d27',
                    900 => '#0f2722',
                    950 => '#081411',
                ],
                'info' => Color::Sky,
                'success' => Color::Green,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'gray' => Color::Slate,
            ])
            ->sidebarWidth('16.25rem')
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString(
                    '<link rel="stylesheet" href="'.asset('css/dairy-theme.css').'?v=16">'
                    .'<link rel="manifest" href="'.asset('manifest.webmanifest').'">'
                    .'<meta name="theme-color" content="#285446">'
                    .'<meta name="mobile-web-app-capable" content="yes">'
                    .'<meta name="apple-mobile-web-app-capable" content="yes">'
                    .'<link rel="apple-touch-icon" href="'.asset('images/dairyfarm-logo.png').'">'
                    ."<script>if('serviceWorker' in navigator){navigator.serviceWorker.register('/sw.js').catch(function(){});}</script>"
                ),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn () => view('filament.hooks.sidebar-footer-card'),
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn () => view('filament.hooks.locale-switcher'),
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_PROFILE_AFTER,
                fn () => view('filament.hooks.user-menu-farm-card'),
            )
            ->navigationGroups([
                NavigationGroup::make(fn (): string => __('Livestock')),
                NavigationGroup::make(fn (): string => __('Feed & Inventory')),
                NavigationGroup::make(fn (): string => __('Health')),
                NavigationGroup::make(fn (): string => __('Breeding & Production')),
                NavigationGroup::make(fn (): string => __('Sales & Finance')),
                NavigationGroup::make(fn (): string => __('HR & Payroll')),
                NavigationGroup::make(fn (): string => __('Reports')),
                NavigationGroup::make(fn (): string => __('Contacts')),
                NavigationGroup::make(fn (): string => __('Accounts')),
                NavigationGroup::make(fn (): string => __('Setup')),
                NavigationGroup::make(fn (): string => __('System')),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                SetLocale::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
