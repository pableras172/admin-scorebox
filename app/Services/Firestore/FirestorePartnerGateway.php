<?php

declare(strict_types=1);

namespace App\Services\Firestore;

use App\Models\Partner;
use App\Models\PartnerPromoCode;
use Illuminate\Support\Facades\Log;
use Throwable;

class FirestorePartnerGateway
{
    public const PARTNERS_COLLECTION = 'partners';
    public const PROMO_CODES_COLLECTION = 'promo_codes';
    public const REDEMPTIONS_COLLECTION = 'promo_redemptions';
    public const CONVERSIONS_COLLECTION = 'partner_conversions';

    public function __construct(
        private readonly FirestoreClientFactory $factory,
    ) {}

    /**
     * Sincroniza un partner local en Cloud Firestore (/partners/{partnerId}).
     */
    public function syncPartner(Partner $partner): bool
    {
        try {
            $client = $this->factory->make();
            $data = [
                'partnerId' => $partner->partner_id,
                'name' => $partner->name,
                'logoUrl' => $partner->logo_full_url ?? $partner->logo_url ?? null,
                'contactEmail' => $partner->contact_email,
                'phone' => $partner->phone,
                'website' => $partner->website,
                'address' => $partner->address,
                'city' => $partner->city,
                'postalCode' => $partner->postal_code,
                'country' => $partner->country,
                'commissionRate' => (float) $partner->commission_rate,
                'totalRedemptions' => (int) $partner->total_redemptions,
                'totalConversions' => (int) $partner->total_conversions,
                'totalCommissionEarnedEur' => (float) $partner->total_commission_earned_eur,
                'pendingPayoutEur' => (float) $partner->pending_payout_eur,
                'isActive' => (bool) $partner->is_active,
                'createdAt' => $partner->created_at ? $partner->created_at->getTimestamp() * 1000 : (int) round(microtime(true) * 1000),
            ];

            $client->collection(self::PARTNERS_COLLECTION)
                ->document($partner->partner_id)
                ->set($data, ['merge' => true]);

            Log::info("Partner {$partner->partner_id} sincronizado exitosamente en Firestore.");

            return true;
        } catch (Throwable $e) {
            Log::error("Error sincronizando partner {$partner->partner_id} en Firestore: ".$e->getMessage());

            return false;
        }
    }

    /**
     * Elimina un partner en Firestore.
     */
    public function deletePartner(string $partnerId): bool
    {
        try {
            $client = $this->factory->make();
            $client->collection(self::PARTNERS_COLLECTION)->document($partnerId)->delete();

            return true;
        } catch (Throwable $e) {
            Log::error("Error eliminando partner {$partnerId} en Firestore: ".$e->getMessage());

            return false;
        }
    }

    /**
     * Sincroniza un código promocional en Cloud Firestore (/promo_codes/{code}).
     */
    public function syncPromoCode(PartnerPromoCode $promoCode): bool
    {
        try {
            $client = $this->factory->make();
            $code = strtoupper(trim($promoCode->code));

            $data = [
                'code' => $code,
                'partnerId' => $promoCode->partner_id,
                'partnerName' => $promoCode->partner_name,
                'trialDays' => (int) $promoCode->trial_days,
                'maxUses' => (int) $promoCode->max_uses,
                'currentUses' => (int) $promoCode->current_uses,
                'isActive' => (bool) $promoCode->is_active,
                'expiresAt' => $promoCode->expires_at ? $promoCode->expires_at->getTimestamp() * 1000 : null,
                'createdAt' => $promoCode->created_at ? $promoCode->created_at->getTimestamp() * 1000 : (int) round(microtime(true) * 1000),
            ];

            $client->collection(self::PROMO_CODES_COLLECTION)
                ->document($code)
                ->set($data, ['merge' => true]);

            Log::info("Código {$code} sincronizado exitosamente en Firestore.");

            return true;
        } catch (Throwable $e) {
            Log::error("Error sincronizando código {$promoCode->code} en Firestore: ".$e->getMessage());

            return false;
        }
    }

    /**
     * Elimina un código promocional en Firestore.
     */
    public function deletePromoCode(string $code): bool
    {
        try {
            $client = $this->factory->make();
            $client->collection(self::PROMO_CODES_COLLECTION)->document(strtoupper(trim($code)))->delete();

            return true;
        } catch (Throwable $e) {
            Log::error("Error eliminando código {$code} en Firestore: ".$e->getMessage());

            return false;
        }
    }

    /**
     * Obtiene los canjes de cupones registrados para un partner en Firestore (/promo_redemptions).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRedemptionsForPartner(string $partnerId, ?int $limit = 50): array
    {
        $redemptions = [];

        try {
            $client = $this->factory->make();
            $query = $client->collection(self::REDEMPTIONS_COLLECTION)
                ->where('partnerId', '=', $partnerId);

            if ($limit !== null && $limit > 0 && method_exists($query, 'limit')) {
                $query = $query->limit($limit);
            }

            foreach ($query->documents() as $doc) {
                if ($doc === null || ! method_exists($doc, 'data')) {
                    continue;
                }

                $data = (array) $doc->data();
                $redeemedAt = $data['redeemedAt'] ?? 0;

                $redemptions[] = [
                    'redemptionId' => $data['redemptionId'] ?? (method_exists($doc, 'id') ? $doc->id() : ''),
                    'userUid' => $data['userUid'] ?? '',
                    'userEmail' => $data['userEmail'] ?? '',
                    'promoCode' => $data['promoCode'] ?? '',
                    'partnerId' => $data['partnerId'] ?? '',
                    'trialDaysGranted' => (int) ($data['trialDaysGranted'] ?? 0),
                    'redeemedAt' => $redeemedAt,
                    'redeemedAtFormatted' => $redeemedAt > 0 ? date('d/m/Y H:i', (int) ($redeemedAt / 1000)) : '-',
                ];
            }

            // Ordenar descendentemente por fecha
            usort($redemptions, fn ($a, $b) => ($b['redeemedAt'] ?? 0) <=> ($a['redeemedAt'] ?? 0));
        } catch (Throwable $e) {
            Log::warning("Error leyendo canjes de Firestore para partner {$partnerId}: ".$e->getMessage());
        }

        return $redemptions;
    }

    /**
     * Obtiene las conversiones a PRO registradas para un partner en Firestore (/partner_conversions).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getConversionsForPartner(string $partnerId, ?int $limit = 50): array
    {
        $conversions = [];

        try {
            $client = $this->factory->make();
            $query = $client->collection(self::CONVERSIONS_COLLECTION)
                ->where('partnerId', '=', $partnerId);

            if ($limit !== null && $limit > 0 && method_exists($query, 'limit')) {
                $query = $query->limit($limit);
            }

            foreach ($query->documents() as $doc) {
                if ($doc === null || ! method_exists($doc, 'data')) {
                    continue;
                }

                $data = (array) $doc->data();
                $ts = $data['timestamp'] ?? 0;

                $conversions[] = [
                    'conversionId' => $data['conversionId'] ?? (method_exists($doc, 'id') ? $doc->id() : ''),
                    'partnerId' => $data['partnerId'] ?? '',
                    'userUid' => $data['userUid'] ?? '',
                    'storeOrderId' => $data['storeOrderId'] ?? '',
                    'platform' => $data['platform'] ?? 'android',
                    'orderAmountEur' => (float) ($data['orderAmountEur'] ?? 14.99),
                    'commissionAmountEur' => (float) ($data['commissionAmountEur'] ?? 3.75),
                    'payoutSettled' => (bool) ($data['payoutSettled'] ?? false),
                    'timestamp' => $ts,
                    'timestampFormatted' => $ts > 0 ? date('d/m/Y H:i', (int) ($ts / 1000)) : '-',
                ];
            }

            usort($conversions, fn ($a, $b) => ($b['timestamp'] ?? 0) <=> ($a['timestamp'] ?? 0));
        } catch (Throwable $e) {
            Log::warning("Error leyendo conversiones de Firestore para partner {$partnerId}: ".$e->getMessage());
        }

        return $conversions;
    }

    /**
     * Recalcula y actualiza los agregados del partner leyendo canjes y conversiones de Firestore.
     */
    public function refreshPartnerAggregates(Partner $partner): Partner
    {
        $redemptions = $this->getRedemptionsForPartner($partner->partner_id, null);
        $conversions = $this->getConversionsForPartner($partner->partner_id, null);

        $totalRedemptions = count($redemptions);
        $totalConversions = count($conversions);

        $totalCommissionEarned = 0.0;
        $pendingPayout = 0.0;

        foreach ($conversions as $conversion) {
            $commission = (float) ($conversion['commissionAmountEur'] ?? 0.0);
            $totalCommissionEarned += $commission;
            if (! ($conversion['payoutSettled'] ?? false)) {
                $pendingPayout += $commission;
            }
        }

        $partner->update([
            'total_redemptions' => $totalRedemptions,
            'total_conversions' => $totalConversions,
            'total_commission_earned_eur' => $totalCommissionEarned,
            'pending_payout_eur' => $pendingPayout,
        ]);

        $this->syncPartner($partner);

        // Actualizar usos actuales de los códigos del partner
        foreach ($partner->promoCodes as $codeModel) {
            $codeUpper = strtoupper(trim($codeModel->code));
            $codeUses = count(array_filter($redemptions, fn ($r) => strtoupper(trim((string) ($r['promoCode'] ?? ''))) === $codeUpper));
            if ($codeModel->current_uses !== $codeUses) {
                $codeModel->update(['current_uses' => $codeUses]);
                $this->syncPromoCode($codeModel);
            }
        }

        return $partner;
    }
}
