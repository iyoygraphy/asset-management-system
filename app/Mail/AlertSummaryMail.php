<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class AlertSummaryMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Collection $alerts, public array $business) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '['.$this->business['name'].'] Pengingat Aset & Jatuh Tempo ('.$this->alerts->count().' item)',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.alert-summary',
        );
    }
}
