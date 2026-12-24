<?php

namespace App\Mail\Transports;

use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

/** The mail program of the hosting server, through PHP's own mail(). Needs no account and no password. */
class ServerMailTransport extends AbstractTransport
{
    protected function doSend(SentMessage $message): void
    {
        /** @var Email $email */
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        [$head, $body] = explode("\r\n\r\n", $email->toString(), 2);
        $head = (string) preg_replace('/\r\n[ \t]+/', ' ', $head);
        $subject = preg_match('/^Subject: (.*)$/mi', $head, $found) ? trim($found[1]) : '';
        // mail() writes To and Subject itself.
        $lines = array_filter(explode("\r\n", $head), fn ($line) => ! preg_match('/^(To|Subject|Bcc):/i', $line));
        $to = implode(', ', array_map(fn ($address) => $address->getAddress(), $message->getEnvelope()->getRecipients()));
        $sender = $message->getEnvelope()->getSender()->getAddress();

        $problem = '';
        set_error_handler(function (int $level, string $text) use (&$problem) {
            $problem = $text;

            return true;
        });
        try {
            $sent = $this->hand($to, $subject, $body, implode("\r\n", $lines), '-f'.$sender);
        } finally {
            restore_error_handler();
        }
        if (! $sent) {
            throw new TransportException('The mail program of the server refused the email. '.$problem);
        }
    }

    protected function hand(string $to, string $subject, string $body, string $headers, string $options): bool
    {
        return mail($to, $subject, $body, $headers, $options);
    }

    public function __toString(): string
    {
        return 'server';
    }
}
