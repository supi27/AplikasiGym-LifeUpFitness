<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class HasilPembayaranMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $namaLengkap,
        public readonly ?string $username,
        public readonly string $status,
        public readonly string $jenisLabel,
        public readonly string $itemLabel,
        public readonly string $nominalFormatted,
        public readonly string $orderId,
        public readonly ?string $kodeTransaksi,
        public readonly ?string $gatewayRef,
        public readonly string $waktuWita,
        public readonly ?string $catatan = null,
    ) {}

    public function envelope(): Envelope
    {
        $statusText = $this->status === 'berhasil' ? 'Pembayaran Berhasil (Lunas)' : 'Pembayaran Gagal / Kedaluwarsa';

        return new Envelope(
            subject: "[Lifeup Fitness] {$statusText} — {$this->orderId}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.hasil-pembayaran',
        );
    }
}
