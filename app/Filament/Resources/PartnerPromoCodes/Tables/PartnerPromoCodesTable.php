<?php

declare(strict_types=1);

namespace App\Filament\Resources\PartnerPromoCodes\Tables;

use App\Models\Partner;
use App\Models\PartnerPromoCode;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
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
                    ->copyMessage('Código copiado al portapapeles'),

                TextColumn::make('partner_name')
                    ->label('Partner')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('trial_days')
                    ->label('Duración PRO')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (int $state): string => "{$state} días PRO")
                    ->sortable(),

                TextColumn::make('usage')
                    ->label('Usos / Límite')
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
                    ->placeholder('Sin caducidad')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('partner_id')
                    ->label('Filtrar por Partner')
                    ->options(fn () => Partner::pluck('name', 'partner_id'))
                    ->placeholder('Todos los partners'),

                TernaryFilter::make('is_active')
                    ->label('Estado')
                    ->placeholder('Todos')
                    ->trueLabel('Activos')
                    ->falseLabel('Pausados'),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
