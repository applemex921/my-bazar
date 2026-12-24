<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The one look every email from the shop has: a heading, some lines and maybe a button. */
class ShopMail extends Mailable
{
    /** @param  list<string>  $lines */
    public function __construct(
        public string $title,
        public array $lines,
        public ?string $buttonText = null,
        public ?string $buttonUrl = null,
        public ?string $foot = null,
        public ?string $code = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.shop', text: 'mail.shop-text');
    }
}
