<?php

declare(strict_types=1);

namespace App\Filament\Partner\Widgets;

use App\Models\PartnerPromoCode;
use App\Models\PartnerUser;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class PartnerPromoCodesWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Mis Códigos Promocionales';

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                /** @var PartnerUser|null $user */
                $user = Auth::guard('partner')->user();
                $partnerId = $user?->partner_id ?? '__none__';

                return PartnerPromoCode::query()->where('partner_id', $partnerId);
            })
            ->columns([
                TextColumn::make('code')
                    ->label('Código')
                    ->badge()
                    ->color('primary')
                    ->weight('bold')
                    ->copyable()
                    ->copyMessage('Código copiado')
                    ->description('Toca para copiar y compartir'),

                TextColumn::make('trial_days')
                    ->label('Beneficio para el Músico')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (int $state): string => "{$state} días PRO gratis"),

                TextColumn::make('usage')
                    ->label('Canjes Realizados')
                    ->badge()
                    ->color(function (PartnerPromoCode $record): string {
                        if ($record->max_uses <= 0) {
                            return 'gray';
                        }
                        $ratio = $record->current_uses / $record->max_uses;

                        return match (true) {
                            $ratio >= 1.0 => 'danger',
                            $ratio >= 0.8 => 'warning',
                            default => 'success',
                        };
                    })
                    ->state(fn (PartnerPromoCode $record): string => $record->max_uses > 0
                        ? "{$record->current_uses} de {$record->max_uses} permitidos"
                        : "{$record->current_uses} (Ilimitado)"),

                TextColumn::make('expires_at')
                    ->label('Vigencia')
                    ->dateTime('d/m/Y')
                    ->placeholder('Permanente / Sin caducidad'),

                ToggleColumn::make('is_active')
                    ->label('Activo'),
            ])
            ->actions([
                Action::make('qr')
                    ->label('Cartel / QR')
                    ->icon('heroicon-o-qr-code')
                    ->color('info')
                    ->url(fn (PartnerPromoCode $record): string => route('filament.partner.pages.cartel-qr', ['selectedPromoCode' => $record->code])),
            ])
            ->paginated(false);
    }
}
