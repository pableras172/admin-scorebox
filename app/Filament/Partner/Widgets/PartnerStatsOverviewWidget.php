<?php

declare(strict_types=1);

namespace App\Filament\Partner\Widgets;

use App\Models\PartnerUser;
use App\Services\Firestore\FirestorePartnerGateway;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class PartnerStatsOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public function getStats(): array
    {
        /** @var PartnerUser|null $user */
        $user = Auth::guard('partner')->user();
        $partner = $user?->partner;

        if (! $partner) {
            return [];
        }

        // Refrescar métricas desde Firestore si es posible
        try {
            app(FirestorePartnerGateway::class)->refreshPartnerAggregates($partner);
            $partner->refresh();
        } catch (\Throwable $e) {
            // Continuar con los datos cacheados
        }

        $redemptions = number_format($partner->total_redemptions, 0, ',', '.');
        $conversions = number_format($partner->total_conversions, 0, ',', '.');
        $conversionRate = $partner->conversion_rate.'%';
        $commissionEarned = number_format($partner->total_commission_earned_eur, 2, ',', '.').' €';
        $pendingPayout = number_format($partner->pending_payout_eur, 2, ',', '.').' €';

        return [
            Stat::make('Cupones Canjeados', $redemptions)
                ->description('Veces que se han usado tus códigos')
                ->descriptionIcon('heroicon-m-ticket')
                ->icon('heroicon-o-ticket')
                ->color('info'),

            Stat::make('Usuarios Convertidos a PRO', $conversions)
                ->description("Tasa de conversión: {$conversionRate}")
                ->descriptionIcon('heroicon-m-check-badge')
                ->icon('heroicon-o-check-badge')
                ->color('success'),

            Stat::make('Comisión Acumulada', $commissionEarned)
                ->description("{$pendingPayout} pendientes de liquidar")
                ->descriptionIcon('heroicon-m-banknotes')
                ->icon('heroicon-o-banknotes')
                ->color($partner->pending_payout_eur > 0 ? 'warning' : 'success'),

            Stat::make('Tu Tasa de Comisión', $partner->commission_percent)
                ->description('Por cada suscripción PRO generada')
                ->descriptionIcon('heroicon-m-chart-pie')
                ->icon('heroicon-o-chart-pie')
                ->color('primary'),
        ];
    }
}
