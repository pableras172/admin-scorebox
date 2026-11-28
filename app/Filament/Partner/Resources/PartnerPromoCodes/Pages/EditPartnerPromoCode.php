<?php

declare(strict_types=1);

namespace App\Filament\Partner\Resources\PartnerPromoCodes\Pages;

use App\Filament\Partner\Resources\PartnerPromoCodes\PartnerPromoCodeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPartnerPromoCode extends EditRecord
{
    protected static string $resource = PartnerPromoCodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
