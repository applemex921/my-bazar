<?php

namespace App\Mail\Transports;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;

/** The Brevo email API: one key, sent over HTTPS. */
class BrevoTransport extends AbstractTransport
{
    public function __construct(private string $key)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $from = $email->getFrom()[0];
        $reply = $email->getReplyTo()[0] ?? null;
        $response = Http::timeout(20)->withHeaders(['api-key' => $this->key])->acceptJson()->post('https://api.brevo.com/v3/smtp/email', array_filter([
            'sender' => array_filter(['email' => $from->getAddress(), 'name' => $from->getName()]),
            'to' => array_map(fn ($person) => ['email' => $person->getAddress()], $message->getEnvelope()->getRecipients()),
            'subject' => (string) $email->getSubject(),
            'htmlContent' => (string) $email->getHtmlBody(),
            'replyTo' => $reply ? ['email' => $reply->getAddress()] : null,
        ]));
        if (! $response->successful()) {
            throw new TransportException('Brevo: '.($response->json('message') ?: 'HTTP '.$response->status()));
        }
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
