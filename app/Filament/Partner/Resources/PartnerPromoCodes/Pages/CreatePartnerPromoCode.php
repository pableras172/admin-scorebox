<?php

declare(strict_types=1);

namespace App\Filament\Partner\Resources\PartnerPromoCodes\Pages;

use App\Filament\Partner\Resources\PartnerPromoCodes\PartnerPromoCodeResource;
use App\Models\PartnerUser;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreatePartnerPromoCode extends CreateRecord
{
    protected static string $resource = PartnerPromoCodeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        /** @var PartnerUser $user */
        $user = Auth::guard('partner')->user();
        $partner = $user->partner;

        $data['partner_id'] = $partner->partner_id;
        $data['partner_name'] = $partner->name;
        $data['current_uses'] = 0;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
