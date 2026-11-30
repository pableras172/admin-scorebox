<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class PartnerPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('partner')
            ->path('partner')
            ->authGuard('partner')
            ->login()
            ->passwordReset()
            ->profile(\App\Filament\Partner\Pages\EditPartnerProfile::class, isSimple: false)
            ->navigationItems([
                NavigationItem::make('Perfil de la Entidad')
                    ->url(fn (): string => route('filament.partner.auth.profile'))
                    ->icon('heroicon-o-building-storefront')
                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.partner.auth.profile'))
                    ->sort(10),
            ])
            ->brandName('ScoreBox Partners')
            ->brandLogo(function () {
                /** @var \App\Models\PartnerUser|null $user */
                $user = \Illuminate\Support\Facades\Auth::guard('partner')->user();
                $partner = $user?->partner;

                return view('filament.partner.logo', [
                    'logoUrl' => $partner?->logo_full_url,
                    'partnerName' => $partner?->name ?? 'ScoreBox Partners',
                ]);
            })
            ->brandLogoHeight('2.5rem')
            ->favicon(fn () => asset('images/logo.png'))
            ->colors([
                'primary' => '#0288D1',
            ])
            ->discoverResources(in: app_path('Filament/Partner/Resources'), for: 'App\Filament\Partner\Resources')
            ->discoverPages(in: app_path('Filament/Partner/Pages'), for: 'App\Filament\Partner\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Partner/Widgets'), for: 'App\Filament\Partner\Widgets')
            ->widgets([
                \App\Filament\Partner\Widgets\PartnerPendingTasksWidget::class,
                \App\Filament\Partner\Widgets\PartnerStatsOverviewWidget::class,
                \App\Filament\Partner\Widgets\PartnerPromoCodesWidget::class,
                \App\Filament\Partner\Widgets\PartnerRecentRedemptionsWidget::class,
                \App\Filament\Partner\Widgets\PartnerConversionsWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
