<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerPromoCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'partner_id',
        'partner_name',
        'trial_days',
        'max_uses',
        'current_uses',
        'is_active',
        'expires_at',
    ];

    protected $casts = [
        'trial_days' => 'integer',
        'max_uses' => 'integer',
        'current_uses' => 'integer',
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(function (PartnerPromoCode $code) {
            try {
                app(\App\Services\Firestore\FirestorePartnerGateway::class)->syncPromoCode($code);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Error en hook FirestorePartnerGateway::syncPromoCode: '.$e->getMessage());
            }
        });

        static::deleted(function (PartnerPromoCode $code) {
            try {
                app(\App\Services\Firestore\FirestorePartnerGateway::class)->deletePromoCode($code->code);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Error en hook FirestorePartnerGateway::deletePromoCode: '.$e->getMessage());
            }
        });
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id', 'partner_id');
    }

    public function setCodeAttribute(string $value): void
    {
        $this->attributes['code'] = strtoupper(trim($value));
    }

    public function isExpired(): bool
    {
        if ($this->expires_at === null) {
            return false;
        }

        return Carbon::now()->isAfter($this->expires_at);
    }

    public function hasReachedMaxUses(): bool
    {
        if ($this->max_uses <= 0) {
            return false;
        }

        return $this->current_uses >= $this->max_uses;
    }

    public function isValid(): bool
    {
        return $this->is_active && ! $this->isExpired() && ! $this->hasReachedMaxUses();
    }
}
