<?php

declare(strict_types=1);

namespace App\Filament\Partner\Pages;

use App\Models\Partner;
use App\Models\PartnerUser;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class PartnerQrPosterPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-qr-code';

    protected static ?string $navigationLabel = 'Cartel y Código QR';

    protected static ?string $title = 'Carteles y Códigos QR para Difusión';

    protected static ?string $slug = 'cartel-qr';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.partner.pages.partner-qr-poster-page';

    public ?string $selectedPromoCode = null;

    public function mount(): void
    {
        $codeParam = request()->query('selectedPromoCode');
        /** @var PartnerUser|null $user */
        $user = Auth::guard('partner')->user();
        $partner = $user?->partner;

        if ($codeParam) {
            $this->selectedPromoCode = $codeParam;
        } elseif ($partner) {
            $activeCode = $partner->promoCodes()->where('is_active', true)->first();
            $this->selectedPromoCode = $activeCode?->code ?? $partner->promoCodes()->first()?->code ?? 'SCOREBOX';
        } else {
            $this->selectedPromoCode = 'SCOREBOX';
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var PartnerUser|null $user */
        $user = Auth::guard('partner')->user();
        $partner = $user?->partner;

        /** @var Collection $promoCodes */
        $promoCodes = $partner ? $partner->promoCodes()->orderBy('is_active', 'desc')->get() : collect();

        $selected = $this->selectedPromoCode ?: ($promoCodes->first()?->code ?? 'SCOREBOX');

        return [
            'partner' => $partner,
            'promoCodes' => $promoCodes,
            'selectedCode' => $selected,
            'qrUrl' => "https://scorebox.pro/r/{$selected}",
        ];
    }
}
