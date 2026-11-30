<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Partner;
use App\Models\PartnerPromoCode;
use App\Models\PartnerUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PartnerEmailVerificationController extends Controller
{
    public function verify(Request $request, string $id, string $hash): View
    {
        $partnerUser = PartnerUser::findOrFail($id);

        if (! hash_equals(sha1($partnerUser->email), (string) $hash)) {
            abort(403, 'El enlace de validación no es válido o ha expirado.');
        }

        $partner = $partnerUser->partner;

        // Activar usuario, partner y código si aún no lo están
        if (! $partnerUser->is_active) {
            $partnerUser->update(['is_active' => true]);

            if ($partner) {
                $partner->update(['is_active' => true]);
            }

            PartnerPromoCode::where('partner_id', $partnerUser->partner_id)
                ->update(['is_active' => true]);

            Log::info("Cuenta de Partner activada con éxito tras validar correo: {$partnerUser->email} (Partner ID: {$partnerUser->partner_id})");
        }

        $promoCode = PartnerPromoCode::where('partner_id', $partnerUser->partner_id)->first();

        return view('partner.email-verified', [
            'partner' => $partner,
            'user' => $partnerUser,
            'promoCode' => $promoCode,
            'loginUrl' => 'https://admin.scorebox.pro/partner/login',
        ]);
    }
}
