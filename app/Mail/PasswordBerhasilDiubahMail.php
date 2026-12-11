<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordBerhasilDiubahMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $namaLengkap,
        public readonly string $username,
        public readonly string $metode,
        public readonly string $waktuWita,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[Lifeup Fitness] Password Akun {$this->username} Berhasil Diubah",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.password-berhasil-diubah',
        );
    }
}
