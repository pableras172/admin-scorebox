<?php

declare(strict_types=1);

namespace App\Filament\Resources\PartnerPromoCodes;

use App\Filament\Resources\PartnerPromoCodes\Pages\CreatePartnerPromoCode;
use App\Filament\Resources\PartnerPromoCodes\Pages\EditPartnerPromoCode;
use App\Filament\Resources\PartnerPromoCodes\Pages\ListPartnerPromoCodes;
use App\Filament\Resources\PartnerPromoCodes\Schemas\PartnerPromoCodeForm;
use App\Filament\Resources\PartnerPromoCodes\Tables\PartnerPromoCodesTable;
use App\Models\PartnerPromoCode;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class PartnerPromoCodeResource extends Resource
{
    protected static ?string $model = PartnerPromoCode::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-ticket';

    public static function getNavigationGroup(): ?string
    {
        return 'Afiliación y Partners';
    }

    public static function getNavigationLabel(): string
    {
        return 'Códigos Promocionales';
    }

    public static function getModelLabel(): string
    {
        return 'código promocional de partner';
    }

    public static function getPluralModelLabel(): string
    {
        return 'códigos promocionales de partners';
    }

    public static function getNavigationSort(): ?int
    {
        return 2;
    }

    public static function form(Schema $schema): Schema
    {
        return PartnerPromoCodeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PartnerPromoCodesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartnerPromoCodes::route('/'),
            'create' => CreatePartnerPromoCode::route('/create'),
            'edit' => EditPartnerPromoCode::route('/{record}/edit'),
        ];
    }
}
