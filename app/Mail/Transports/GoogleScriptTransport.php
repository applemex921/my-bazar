<?php

namespace App\Mail\Transports;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;

/** Sends through a small script in the shop owner's own Google account. It goes over HTTPS, so no SMTP port is needed. */
class GoogleScriptTransport extends AbstractTransport
{
    public function __construct(private string $url, private string $secret)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        foreach ($message->getEnvelope()->getRecipients() as $recipient) {
            $response = Http::timeout(25)->post($this->url, [
                'secret' => $this->secret,
                'to' => $recipient->getAddress(),
                'subject' => (string) $email->getSubject(),
                'text' => (string) $email->getTextBody(),
                'html' => (string) $email->getHtmlBody(),
                'name' => ($email->getFrom()[0] ?? null)?->getName() ?? '',
                'reply_to' => ($email->getReplyTo()[0] ?? null)?->getAddress() ?? '',
            ]);
            if ($response->json('ok') !== true) {
                throw new TransportException('Google script: '.($response->json('error') ?: 'it did not answer like our script (HTTP '.$response->status().'). Check that "Who has access" is Anyone.'));
            }
        }
    }

    public function __toString(): string
    {
        return 'google-script';
    }
}
