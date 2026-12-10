@php
    use Filament\Support\Facades\FilamentView;
    use Filament\View\PanelsRenderHook;

    $farm = \App\Models\FarmSetting::current();
    $heading = $this->getHeading();
@endphp

<div {{ $attributes->class(['fi-simple-page', 'h-auth-split-root']) }}>
    {{ FilamentView::renderHook(PanelsRenderHook::SIMPLE_PAGE_START, scopes: $this->getRenderHookScopes()) }}

    <div class="h-auth-grid">
        <section class="h-auth-visual" aria-label="{{ $farm->farm_name }}">
            <div class="h-auth-visual-frame">
                <img
                    src="{{ asset('images/login-farm-hero.jpg') }}"
                    alt="{{ $farm->farm_name }}"
                    class="h-auth-hero-img"
                />
                <div class="h-auth-hero-overlay"></div>

                <div class="h-auth-hero-content">
                    <div class="h-auth-hero-top">
                        <div class="h-auth-farm-badge">
                            <span class="h-org-dot"></span>
                            <span>{{ $farm->farm_name }}</span>
                        </div>
                    </div>

                    <div class="h-auth-hero-bottom">
                        <span class="h-auth-kicker">{{ __('Dairy & Livestock Management') }}</span>
                        <h2 class="h-auth-hero-title">
                            {{ __('Complete Cow, Goat, Duck & Poultry Accounting') }}
                        </h2>
                        <p class="h-auth-hero-desc">
                            {{ __('Track every animal and flock from purchase and birth through feed, medicine, milk, eggs and profit & loss.') }}
                        </p>
                        <div class="h-auth-species-row">
                            <span class="h-auth-species-pill">{{ __('Cow') }}</span>
                            <span class="h-auth-species-pill">{{ __('Goat') }}</span>
                            <span class="h-auth-species-pill">{{ __('Duck') }}</span>
                            <span class="h-auth-species-pill">{{ __('Chicken') }}</span>
                            <span class="h-auth-species-pill">{{ __('Milk & Eggs') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="h-auth-form-pane">
            <div class="h-auth-top-bar">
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

            <div class="h-auth-card-center">
                <div class="h-auth-card">
                    <div class="h-auth-brand">
                        <span class="h-auth-logo-box">
                            <img
                                src="{{ asset('images/dairyfarm-logo.png') }}"
                                alt="{{ __('Dairy Farm') }}"
                                class="h-auth-logo-img"
                            />
                        </span>
                        <div class="h-auth-brand-meta">
                            <span class="h-auth-brand-name">{{ __('Dairy Farm') }}</span>
                            <span class="h-auth-brand-sub">{{ __('Farm Operations Portal') }}</span>
                        </div>
                    </div>

                    <div class="h-auth-header">
                        @if (filled($heading))
                            <h1 class="h-auth-heading">{{ $heading }}</h1>
                        @endif
                        <p class="h-auth-subheading">
                            {{ __('Sign in to manage livestock, feed, milk & cashflow') }}
                        </p>
                    </div>

                    <div class="h-auth-form-body">
                        {{ $this->content }}
                    </div>

                    <div class="h-auth-footer">
                        <span>{{ $farm->farm_name }}</span>
                        <span>&middot;</span>
                        <span>{{ __('Feed & Health') }} &middot; {{ __('Profit & Loss') }}</span>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <x-filament-actions::modals />

    {{ FilamentView::renderHook(PanelsRenderHook::SIMPLE_PAGE_END, scopes: $this->getRenderHookScopes()) }}
</div>
