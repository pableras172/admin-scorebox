<?php

declare(strict_types=1);

namespace App\Filament\Resources\PartnerUsers\Pages;

use App\Filament\Resources\PartnerUsers\PartnerUserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPartnerUser extends EditRecord
{
    protected static string $resource = PartnerUserResource::class;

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
