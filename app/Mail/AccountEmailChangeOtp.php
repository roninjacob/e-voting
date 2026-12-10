<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountEmailChangeOtp extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.evoting.from_address') ?: config('mail.from.address'), 'CICS E-Voting System'),
            subject: 'Verify your new CICS E-Voting email',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.account-email-change-otp',
            text: 'emails.account-email-change-otp-text',
            with: ['code' => $this->code],
        );
    }
}
