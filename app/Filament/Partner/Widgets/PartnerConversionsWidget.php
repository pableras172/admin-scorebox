<?php

declare(strict_types=1);

namespace App\Filament\Partner\Widgets;

use App\Models\PartnerUser;
use App\Services\Firestore\FirestorePartnerGateway;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class PartnerConversionsWidget extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 1;

    protected static ?string $heading = 'Suscripciones PRO y Comisiones Generadas';

    public function table(Table $table): Table
    {
        return $table
            ->records(function (): LengthAwarePaginator {
                /** @var PartnerUser|null $user */
                $user = Auth::guard('partner')->user();
                $partnerId = $user?->partner_id ?? '';

                if (empty($partnerId)) {
                    return new LengthAwarePaginator(collect(), 0, 10, 1);
                }

                $gateway = app(FirestorePartnerGateway::class);
                $items = collect($gateway->getConversionsForPartner($partnerId, 15))
                    ->map(function (array $item): object {
                        $platform = strtolower(trim((string) ($item['platform'] ?? 'android')));

                        return (object) [
                            'id' => (string) ($item['conversionId'] ?? uniqid()),
                            'platform' => match ($platform) {
                                'ios' => 'iOS (App Store)',
                                default => 'Android (Google Play)',
                            },
                            'commission' => number_format((float) ($item['commissionAmountEur'] ?? 0.0), 2, ',', '.').' €',
                            'settled' => (bool) ($item['payoutSettled'] ?? false),
                            'date' => (string) ($item['timestampFormatted'] ?? '-'),
                        ];
                    });

                return new LengthAwarePaginator($items, $items->count(), max(1, $items->count()), 1);
            })
            ->columns([
                TextColumn::make('commission')
                    ->label('Tu Comisión')
                    ->badge()
                    ->color('success')
                    ->weight('bold'),

                TextColumn::make('platform')
                    ->label('Tienda')
                    ->badge()
                    ->color('info'),

                TextColumn::make('settled')
                    ->label('Estado Pago')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Liquidado' : 'Pendiente')
                    ->color(fn (bool $state): string => $state ? 'success' : 'warning'),

                TextColumn::make('date')
                    ->label('Fecha')
                    ->badge()
                    ->color('gray'),
            ])
            ->emptyStateHeading('Sin suscripciones PRO aún')
            ->emptyStateDescription('Cuando un usuario que canjeó tu código adquiera ScoreBox PRO, se registrará aquí tu comisión correspondiente.')
            ->paginated(false);
    }
}
