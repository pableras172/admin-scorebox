<?php

declare(strict_types=1);

namespace App\Filament\Resources\PartnerUsers\Pages;

use App\Filament\Resources\PartnerUsers\PartnerUserResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePartnerUser extends CreateRecord
{
    protected static string $resource = PartnerUserResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
