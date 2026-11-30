<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Partner;
use App\Models\PartnerPromoCode;
use App\Models\PartnerUser;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PartnerEmailVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Partner $partner,
        public PartnerUser $partnerUser,
        public PartnerPromoCode $promoCode,
        public string $plainPassword,
        public string $verificationUrl,
        public string $loginUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '¡Activa tu cuenta de Partner en ScoreBox! Valida tu dirección de correo',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.partner-email-verification',
            with: [
                'partner' => $this->partner,
                'user' => $this->partnerUser,
                'promoCode' => $this->promoCode,
                'plainPassword' => $this->plainPassword,
                'verificationUrl' => $this->verificationUrl,
                'loginUrl' => $this->loginUrl,
            ],
        );
    }
}
