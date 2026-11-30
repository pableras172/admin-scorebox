<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Partner extends Model
{
    use HasFactory;

    protected $fillable = [
        'partner_id',
        'name',
        'logo_url',
        'contact_email',
        'phone',
        'website',
        'instagram',
        'address',
        'city',
        'postal_code',
        'country',
        'commission_rate',
        'total_redemptions',
        'total_conversions',
        'total_commission_earned_eur',
        'pending_payout_eur',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'commission_rate' => 'float',
        'total_redemptions' => 'integer',
        'total_conversions' => 'integer',
        'total_commission_earned_eur' => 'float',
        'pending_payout_eur' => 'float',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(function (Partner $partner) {
            try {
                app(\App\Services\Firestore\FirestorePartnerGateway::class)->syncPartner($partner);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Error en hook FirestorePartnerGateway::syncPartner: '.$e->getMessage());
            }
        });

        static::deleted(function (Partner $partner) {
            try {
                app(\App\Services\Firestore\FirestorePartnerGateway::class)->deletePartner($partner->partner_id);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Error en hook FirestorePartnerGateway::deletePartner: '.$e->getMessage());
            }
        });
    }

    public function promoCodes(): HasMany
    {
        return $this->hasMany(PartnerPromoCode::class, 'partner_id', 'partner_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(PartnerUser::class, 'partner_id', 'partner_id');
    }

    public function getCommissionPercentAttribute(): string
    {
        return round($this->commission_rate * 100, 1).'%';
    }

    public function getConversionRateAttribute(): float
    {
        if ($this->total_redemptions <= 0) {
            return 0.0;
        }

        return round(($this->total_conversions / $this->total_redemptions) * 100, 1);
    }

    public function getLogoFullUrlAttribute(): ?string
    {
        if (! $this->logo_url) {
            return null;
        }

        if (str_starts_with($this->logo_url, 'http://') || str_starts_with($this->logo_url, 'https://')) {
            return $this->logo_url;
        }

        return Storage::disk('public')->url($this->logo_url);
    }
}
