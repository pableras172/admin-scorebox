<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\PartnerWelcomeMail;
use App\Models\Partner;
use App\Models\PartnerPromoCode;
use App\Models\PartnerUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PartnerOnboardingApiController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'partner_type' => ['nullable', 'string', 'max:100'],
            'desired_code' => ['required', 'string', 'min:3', 'max:30'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
        ]);

        $email = strtolower(trim($validated['email']));
        $code = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $validated['desired_code']));
        if (empty($code)) {
            $code = 'PARTNER_' . strtoupper(Str::random(4));
        }

        // Verificar si el usuario ya existe en partner_users
        if (PartnerUser::where('email', $email)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe una cuenta de colaborador registrada con este correo electrónico. Puedes iniciar sesión directamente en tu panel.',
                'error_code' => 'EMAIL_ALREADY_EXISTS',
                'login_url' => 'https://admin.scorebox.pro/partner/login',
            ], 422);
        }

        // Si el código deseado ya está en uso, añadir sufijo para evitar conflicto
        if (PartnerPromoCode::where('code', $code)->exists()) {
            $code = $code . '_' . strtoupper(Str::random(3));
        }

        $baseId = Str::slug($validated['name'], '_');
        if (empty($baseId)) {
            $baseId = 'partner';
        }
        $partnerId = $baseId . '_' . Str::lower(Str::random(4));
        while (Partner::where('partner_id', $partnerId)->exists()) {
            $partnerId = $baseId . '_' . Str::lower(Str::random(4));
        }

        $plainPassword = 'SB-' . strtoupper(Str::random(4)) . '@' . rand(100, 999);
        $loginUrl = 'https://admin.scorebox.pro/partner/login';

        try {
            DB::beginTransaction();

            $partner = Partner::create([
                'partner_id' => $partnerId,
                'name' => trim($validated['name']),
                'contact_email' => $email,
                'phone' => trim($validated['phone']),
                'city' => isset($validated['city']) ? trim($validated['city']) : null,
                'country' => isset($validated['country']) ? trim($validated['country']) : 'España',
                'commission_rate' => 0.2500,
                'is_active' => true,
                'notes' => 'Alta online desde scorebox.pro. Tipo: ' . ($validated['partner_type'] ?? 'No especificado'),
            ]);

            $promoCode = PartnerPromoCode::create([
                'code' => $code,
                'partner_id' => $partnerId,
                'partner_name' => $partner->name,
                'trial_days' => 90,
                'max_uses' => 500,
                'current_uses' => 0,
                'is_active' => true,
            ]);

            $partnerUser = PartnerUser::create([
                'partner_id' => $partnerId,
                'name' => trim($validated['contact_person']),
                'email' => $email,
                'password' => $plainPassword,
                'is_active' => true,
            ]);

            DB::commit();

            // Enviar email con credenciales
            try {
                Mail::to($partnerUser->email)->send(
                    new PartnerWelcomeMail($partner, $partnerUser, $promoCode, $plainPassword, $loginUrl)
                );
            } catch (\Throwable $mailError) {
                Log::warning('No se pudo enviar el correo de bienvenida al partner: ' . $mailError->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => 'Partner registrado correctamente. Se ha enviado un email con las credenciales.',
                'partner' => [
                    'partner_id' => $partner->partner_id,
                    'name' => $partner->name,
                    'email' => $partnerUser->email,
                    'code' => $promoCode->code,
                    'temp_password' => $plainPassword,
                    'login_url' => $loginUrl,
                ],
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error registrando nuevo partner: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al registrar el partner en el servidor: ' . $e->getMessage(),
            ], 500);
        }
    }
}
