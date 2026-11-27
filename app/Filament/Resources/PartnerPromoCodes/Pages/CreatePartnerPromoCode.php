<?php

declare(strict_types=1);

namespace App\Filament\Resources\PartnerPromoCodes\Pages;

use App\Filament\Resources\PartnerPromoCodes\PartnerPromoCodeResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePartnerPromoCode extends CreateRecord
{
    protected static string $resource = PartnerPromoCodeResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
