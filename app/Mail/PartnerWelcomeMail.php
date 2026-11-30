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

class PartnerWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Partner $partner,
        public PartnerUser $partnerUser,
        public PartnerPromoCode $promoCode,
        public string $plainPassword,
        public string $loginUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '¡Bienvenido a ScoreBox Partners! Tus credenciales de acceso',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.partner-welcome',
            with: [
                'partner' => $this->partner,
                'user' => $this->partnerUser,
                'promoCode' => $this->promoCode,
                'plainPassword' => $this->plainPassword,
                'loginUrl' => $this->loginUrl,
            ],
        );
    }
}
