<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Partner;
use App\Models\PartnerPromoCode;
use App\Models\PartnerUser;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PartnerDemoSeeder extends Seeder
{
    public function run(): void
    {
        $partnerId = 'partner_demo_harmoniamusic';

        // 1. Crear o actualizar la entidad Partner completa para demos
        /** @var Partner $partner */
        $partner = Partner::withoutEvents(function () use ($partnerId) {
            return Partner::updateOrCreate(
                ['partner_id' => $partnerId],
                [
                    'name' => 'Harmonía Instrumentos y Escuela de Música',
                    'contact_email' => 'demo-partner@scorebox.pro',
                    'phone' => '+34 912 345 678',
                    'website' => 'https://harmoniamusica.com',
                    'instagram' => 'harmoniamusica',
                    'address' => 'Calle de la Música, 14',
                    'city' => 'Madrid',
                    'postal_code' => '28013',
                    'country' => 'España',
                    'logo_url' => 'https://scorebox.pro/images/logo.png',
                    'commission_rate' => 0.2500, // 25% de comisión
                    'total_redemptions' => 148,
                    'total_conversions' => 37,
                    'total_commission_earned_eur' => 462.50,
                    'pending_payout_eur' => 112.50,
                    'is_active' => true,
                    'notes' => 'Partner oficial de demostración con datos de perfil completos, métricas y cupones configurados para presentaciones comerciales.',
                ]
            );
        });

        // 2. Crear o actualizar el usuario de acceso al panel de partner
        PartnerUser::withoutEvents(function () use ($partnerId) {
            PartnerUser::updateOrCreate(
                ['email' => 'demo-partner@scorebox.pro'],
                [
                    'partner_id' => $partnerId,
                    'name' => 'Carlos Martínez (Director Harmonía)',
                    'password' => Hash::make('demo1234'),
                    'is_active' => true,
                ]
            );
        });

        // 3. Crear códigos promocionales de demostración con diferentes estados
        $promoCodes = [
            [
                'code' => 'HARMONIA2026',
                'trial_days' => 90,
                'max_uses' => 500,
                'current_uses' => 112,
                'is_active' => true,
                'expires_at' => Carbon::now()->addMonths(6),
            ],
            [
                'code' => 'ALUMNOS-PRO',
                'trial_days' => 60,
                'max_uses' => 250,
                'current_uses' => 36,
                'is_active' => true,
                'expires_at' => Carbon::now()->addYear(),
            ],
            [
                'code' => 'CONCIERTO-VERANO',
                'trial_days' => 30,
                'max_uses' => 100,
                'current_uses' => 100,
                'is_active' => false,
                'expires_at' => Carbon::now()->subDays(15),
            ],
        ];

        foreach ($promoCodes as $codeData) {
            PartnerPromoCode::withoutEvents(function () use ($partner, $codeData) {
                PartnerPromoCode::updateOrCreate(
                    ['code' => $codeData['code']],
                    [
                        'partner_id' => $partner->partner_id,
                        'partner_name' => $partner->name,
                        'trial_days' => $codeData['trial_days'],
                        'max_uses' => $codeData['max_uses'],
                        'current_uses' => $codeData['current_uses'],
                        'is_active' => $codeData['is_active'],
                        'expires_at' => $codeData['expires_at'],
                    ]
                );
            });
        }

        $this->command?->info('✅ PartnerDemoSeeder ejecutado con éxito.');
        $this->command?->line('   Login: demo-partner@scorebox.pro / demo1234');
        $this->command?->line('   Entidad: ' . $partner->name);
        $this->command?->line('   Códigos demo: HARMONIA2026, ALUMNOS-PRO, CONCIERTO-VERANO');
    }
}
