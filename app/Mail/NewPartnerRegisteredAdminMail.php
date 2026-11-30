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

class NewPartnerRegisteredAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Partner $partner,
        public PartnerUser $partnerUser,
        public PartnerPromoCode $promoCode,
        public string $verificationUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[ScoreBox Partners] Nueva alta de colaborador: {$this->partner->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.new-partner-registered-admin',
            with: [
                'partner' => $this->partner,
                'user' => $this->partnerUser,
                'promoCode' => $this->promoCode,
                'verificationUrl' => $this->verificationUrl,
                'adminPartnersUrl' => 'https://admin.scorebox.pro/admin/partners',
            ],
        );
    }
}
