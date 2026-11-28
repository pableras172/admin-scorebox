<?php

declare(strict_types=1);

namespace App\Filament\Partner\Resources\PartnerPromoCodes\Pages;

use App\Filament\Partner\Resources\PartnerPromoCodes\PartnerPromoCodeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPartnerPromoCodes extends ListRecords
{
    protected static string $resource = PartnerPromoCodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Crear Código Promocional')
                ->icon('heroicon-o-plus'),
        ];
    }
}
