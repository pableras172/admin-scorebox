<?php

declare(strict_types=1);

namespace App\Filament\Resources\PartnerPromoCodes\Pages;

use App\Filament\Resources\PartnerPromoCodes\PartnerPromoCodeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPartnerPromoCodes extends ListRecords
{
    protected static string $resource = PartnerPromoCodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
