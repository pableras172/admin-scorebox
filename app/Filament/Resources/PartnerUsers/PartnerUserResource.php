<?php

declare(strict_types=1);

namespace App\Filament\Resources\PartnerUsers;

use App\Filament\Resources\PartnerUsers\Pages\CreatePartnerUser;
use App\Filament\Resources\PartnerUsers\Pages\EditPartnerUser;
use App\Filament\Resources\PartnerUsers\Pages\ListPartnerUsers;
use App\Filament\Resources\PartnerUsers\Schemas\PartnerUserForm;
use App\Filament\Resources\PartnerUsers\Tables\PartnerUsersTable;
use App\Models\PartnerUser;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class PartnerUserResource extends Resource
{
    protected static ?string $model = PartnerUser::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    public static function getNavigationGroup(): ?string
    {
        return 'Afiliación y Partners';
    }

    public static function getNavigationLabel(): string
    {
        return 'Usuarios de Partners';
    }

    public static function getModelLabel(): string
    {
        return 'usuario de partner';
    }

    public static function getPluralModelLabel(): string
    {
        return 'usuarios de partners';
    }

    public static function getNavigationSort(): ?int
    {
        return 3;
    }

    public static function form(Schema $schema): Schema
    {
        return PartnerUserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PartnerUsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartnerUsers::route('/'),
            'create' => CreatePartnerUser::route('/create'),
            'edit' => EditPartnerUser::route('/{record}/edit'),
        ];
    }
}
