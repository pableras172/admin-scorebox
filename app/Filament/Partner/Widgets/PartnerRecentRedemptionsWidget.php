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

class PartnerRecentRedemptionsWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 1;

    protected static ?string $heading = 'Últimos Canjes de Tus Códigos';

    public static function obfuscateEmail(?string $email): string
    {
        if (blank($email) || ! str_contains((string) $email, '@')) {
            return 'Músico ScoreBox';
        }

        [$name, $domain] = explode('@', (string) $email, 2);
        $len = strlen($name);
        if ($len <= 2) {
            $obfuscated = substr($name, 0, 1).'*';
        } else {
            $obfuscated = substr($name, 0, 1).str_repeat('*', max(1, $len - 2)).substr($name, -1);
        }

        return "{$obfuscated}@{$domain}";
    }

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
                $items = collect($gateway->getRedemptionsForPartner($partnerId, 15))
                    ->map(function (array $item): object {
                        return (object) [
                            'id' => (string) ($item['redemptionId'] ?? uniqid()),
                            'code' => (string) ($item['promoCode'] ?? ''),
                            'user' => self::obfuscateEmail($item['userEmail'] ?? null),
                            'days' => (int) ($item['trialDaysGranted'] ?? 0),
                            'date' => (string) ($item['redeemedAtFormatted'] ?? '-'),
                        ];
                    });

                return new LengthAwarePaginator($items, $items->count(), max(1, $items->count()), 1);
            })
            ->columns([
                TextColumn::make('code')
                    ->label('Código')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('user')
                    ->label('Usuario')
                    ->placeholder('Anónimo'),

                TextColumn::make('days')
                    ->label('Periodo')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (int $state): string => "+{$state}d PRO"),

                TextColumn::make('date')
                    ->label('Fecha')
                    ->badge()
                    ->color('gray'),
            ])
            ->emptyStateHeading('Aún no hay canjes registrados')
            ->emptyStateDescription('Cuando tus alumnos o clientes canjeen tu cupón en ScoreBox, aparecerán aquí en tiempo real.')
            ->paginated(false);
    }
}
