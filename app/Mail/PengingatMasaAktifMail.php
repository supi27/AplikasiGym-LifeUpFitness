<?php

namespace App\Mail;

use App\Models\Member;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PengingatMasaAktifMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Member $member,
        public readonly int $sisaHari,
        public readonly bool $isExpired = false,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->isExpired
            ? 'Masa Aktif Keanggotaan Telah Habis — Lifeup Fitness'
            : "Pengingat: Masa Aktif Tersisa {$this->sisaHari} Hari — Lifeup Fitness";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.pengingat-masa-aktif',
        );
    }
}
