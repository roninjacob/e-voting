<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VoteConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $electionTitle,
        public string $receiptReference,
        public string $submittedAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.evoting.from_address'), 'CICS E-Voting System'),
            subject: 'Confirmation of Your Vote | CICS E-Voting',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.vote-confirmation',
            text: 'emails.vote-confirmation-text',
            with: [
                'electionTitle' => $this->electionTitle,
                'receiptReference' => $this->receiptReference,
                'submittedAt' => $this->submittedAt,
            ],
        );
    }
}
