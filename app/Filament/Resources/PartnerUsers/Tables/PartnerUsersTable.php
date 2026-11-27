<?php

declare(strict_types=1);

namespace App\Filament\Resources\PartnerUsers\Tables;

use App\Models\Partner;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PartnerUsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('email')
                    ->label('Email / Usuario')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage('Email copiado al portapapeles'),

                TextColumn::make('partner.name')
                    ->label('Partner Asociado')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Fecha de Creación')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: false),
            ])
            ->filters([
                SelectFilter::make('partner_id')
                    ->label('Filtrar por Partner')
                    ->options(fn () => Partner::pluck('name', 'partner_id'))
                    ->placeholder('Todos los partners'),

                TernaryFilter::make('is_active')
                    ->label('Estado de Acceso')
                    ->placeholder('Todos')
                    ->trueLabel('Habilitados')
                    ->falseLabel('Bloqueados'),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
