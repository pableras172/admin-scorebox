<?php

declare(strict_types=1);

namespace App\Filament\Partner\Resources\PartnerPromoCodes\Tables;

use App\Models\PartnerPromoCode;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PartnerPromoCodesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Código')
                    ->badge()
                    ->color('primary')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage('Código copiado al portapapeles')
                    ->description('Toca para copiar'),

                TextColumn::make('trial_days')
                    ->label('Beneficio')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (int $state): string => "{$state} días PRO gratis")
                    ->sortable(),

                TextColumn::make('usage')
                    ->label('Canjes / Límite')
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
                        ? "{$record->current_uses} / {$record->max_uses}"
                        : "{$record->current_uses} (Ilimitado)"),

                TextColumn::make('expires_at')
                    ->label('Caducidad')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Permanente / Sin caducidad')
                    ->sortable(),

                ToggleColumn::make('is_active')
                    ->label('Activo')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Estado')
                    ->placeholder('Todos')
                    ->trueLabel('Activos')
                    ->falseLabel('Pausados'),
            ])
            ->actions([
                Action::make('qr')
                    ->label('Cartel / QR')
                    ->icon('heroicon-o-qr-code')
                    ->color('info')
                    ->url(fn (PartnerPromoCode $record): string => route('filament.partner.pages.cartel-qr', ['selectedPromoCode' => $record->code])),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
