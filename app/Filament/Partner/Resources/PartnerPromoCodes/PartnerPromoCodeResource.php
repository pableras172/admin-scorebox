<?php

declare(strict_types=1);

namespace App\Filament\Partner\Resources\PartnerPromoCodes;

use App\Filament\Partner\Resources\PartnerPromoCodes\Pages\CreatePartnerPromoCode;
use App\Filament\Partner\Resources\PartnerPromoCodes\Pages\EditPartnerPromoCode;
use App\Filament\Partner\Resources\PartnerPromoCodes\Pages\ListPartnerPromoCodes;
use App\Filament\Partner\Resources\PartnerPromoCodes\Schemas\PartnerPromoCodeForm;
use App\Filament\Partner\Resources\PartnerPromoCodes\Tables\PartnerPromoCodesTable;
use App\Models\PartnerPromoCode;
use App\Models\PartnerUser;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class PartnerPromoCodeResource extends Resource
{
    protected static ?string $model = PartnerPromoCode::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-ticket';

    public static function getNavigationLabel(): string
    {
        return 'Mis Códigos';
    }

    public static function getModelLabel(): string
    {
        return 'código promocional';
    }

    public static function getPluralModelLabel(): string
    {
        return 'mis códigos promocionales';
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public static function getEloquentQuery(): Builder
    {
        /** @var PartnerUser|null $user */
        $user = Auth::guard('partner')->user();
        $partnerId = $user?->partner_id ?? '___NONE___';

        return parent::getEloquentQuery()->where('partner_id', $partnerId);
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
