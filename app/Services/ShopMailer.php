<?php

namespace App\Services;

use App\Mail\ShopMail;
use App\Models\MailLog;
use App\Support\SiteAddress;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Sends every email of the shop. It knows several ways to send and tries each one that is ready,
 * one after the other, until the email is out. On a live site the mail program of the hosting
 * server is always one of them, so email works there before anything is set up.
 * Every email is written down, so the admin can see a problem at once.
 */
class ShopMailer
{
    /** In the order they are tried. */
    public const WAYS = [
        'smtp' => 'SMTP mailbox',
        'google' => 'Gmail script',
        'brevo' => 'Brevo API',
        'server' => 'Hosting server',
        'env' => '.env file',
    ];

    public ?string $error = null;

    /** The way the last email went out. */
    public ?string $via = null;

    public function configured(): bool
    {
        return $this->ways() !== [];
    }

    /** @return list<string> the ways that are ready, best first */
    public function ways(): array
    {
        $ready = [
            'smtp' => (bool) setting('mail_host'),
            'google' => setting('mail_google_url') && setting('mail_google_secret'),
            'brevo' => setting('mail_brevo_key') && setting('mail_from'),
            'server' => $this->serverCanSend(),
            'env' => ! setting('mail_host') && ! in_array(config('mail.default'), ['log', 'array', 'shop', null], true),
        ];

        return array_keys(array_filter($ready));
    }

    /** @param  ?string  $only  one way, to test it alone */
    public function send(string $to, ShopMail $mail, string $kind, ?string $only = null): bool
    {
        $this->error = $this->via = null;
        $problems = [];
        foreach ($only ? array_intersect($this->ways(), [$only]) : $this->ways() as $way) {
            $problem = $this->tryWay($way, $to, $mail);
            if ($problem === null) {
                $this->via = $way;
                break;
            }
            $problems[] = $problem;
        }
        if (! $this->via) {
            $this->error = $problems ? Str::limit(implode(' | ', $problems), 480) : 'Email is not set up yet.';
            Log::error("Email to {$to} failed: {$this->error}");
        }
        MailLog::create([
            'to' => $to, 'subject' => Str::limit($mail->title, 250), 'kind' => $kind,
            'is_sent' => (bool) $this->via, 'via' => $this->via ? self::WAYS[$this->via] : null, 'error' => $this->error,
        ]);
        MailLog::where('created_at', '<', now()->subDays(60))->delete();

        return (bool) $this->via;
    }

    /** What to do about the last error, in plain words. */
    public function advice(): ?string
    {
        return match (true) {
            ! $this->error => null,
            ! $this->configured() => 'Set up one of the ways on this page and save it first.',
            (bool) preg_match('/payload|MAC is invalid/i', $this->error) => 'A saved password or key cannot be read, because the .env file was changed. Write it again and save.',
            str_contains($this->error, 'Google script') => 'The Gmail script did not send it. Check the address ends with /exec, that the script holds the newest code from this page, and that "Who has access" is Anyone.',
            str_contains($this->error, 'Brevo') => 'Brevo refused it. Check the API key, and that the "Send from" address is verified in Brevo, Senders.',
            str_contains($this->error, 'mail program') => 'The hosting server could not send it. Use the Gmail script or Brevo on this page, or ask your hosting company to turn on PHP mail.',
            (bool) preg_match('/535|534|authenticat|username|password/i', $this->error) => 'The email or password was refused. For Gmail, use a 16-letter App Password and not your normal password.',
            (bool) preg_match('/could not be established|timed out|refused|getaddrinfo|network|resolve/i', $this->error) => 'The mail server could not be reached. Check the server name and port. Some hosting companies close port 587 or 465. The Gmail script and Brevo do not need those ports.',
            (bool) preg_match('/certificate|ssl|tls/i', $this->error) => 'The secure connection failed. Use port 587 with TLS, or port 465 with SSL.',
            default => 'Please check every field and try again.',
        };
    }

    /** Null when the email went out, or else what went wrong. */
    private function tryWay(string $way, string $to, ShopMail $mail): ?string
    {
        $problem = null;
        for ($try = 1; $try <= 2; $try++) {
            try {
                $this->prepare($way);
                Mail::to($to)->send(clone $mail);

                return null;
            } catch (\Throwable $e) {
                $problem = trim((string) preg_replace('/\s+/', ' ', $e->getMessage()));
                // A wrong password stays wrong, so trying again would only lock the mailbox.
                if (! in_array($way, ['smtp', 'env'], true) || preg_match('/\b(535|534|550|553)\b|authenticat/i', $problem)) {
                    break;
                }
            }
        }

        return $problem;
    }

    private function prepare(string $way): void
    {
        if ($way === 'env') {
            return;
        }
        $name = setting('mail_from_name') ?: setting('site_name');
        $wanted = setting('mail_from') ?: setting('mail_username');
        $reply = $wanted ?: setting('email');
        if ($way === 'smtp') {
            $security = setting('mail_security', 'tls');
            $mailer = [
                'transport' => 'smtp',
                'scheme' => $security === 'ssl' ? 'smtps' : 'smtp',
                'host' => setting('mail_host'),
                'port' => (int) setting('mail_port', $security === 'ssl' ? 465 : 587),
                'username' => setting('mail_username'),
                'password' => setting('mail_password') ? Crypt::decryptString(setting('mail_password')) : null,
                'timeout' => 12,
                'local_domain' => parse_url(url('/'), PHP_URL_HOST) ?: null,
                'auto_tls' => $security !== 'none',
                'require_tls' => $security === 'tls',
            ];
        } else {
            $mailer = ['transport' => "shop-{$way}"];
        }
        $from = $way === 'server' ? $this->serverSender() : ($wanted ?: 'shop@'.(SiteAddress::domain() ?? 'example.com'));
        $box = $way === 'smtp' ? 'smtp' : 'shop';
        config([
            'mail.default' => $box,
            "mail.mailers.{$box}" => $mailer,
            'mail.from' => ['address' => $from, 'name' => $name],
            'mail.reply_to' => $reply && $reply !== $from && filter_var($reply, FILTER_VALIDATE_EMAIL) ? ['address' => $reply, 'name' => $name] : null,
        ]);
        Mail::purge($box);
    }

    /** Mail boxes only trust a server that writes from its own domain, so that domain is always used. */
    public function serverSender(): string
    {
        $domain = (string) SiteAddress::domain();
        $wanted = (string) setting('mail_from');

        return $domain !== '' && str_ends_with(strtolower($wanted), '@'.$domain) ? $wanted : 'no-reply@'.$domain;
    }

    /** Only a live site can send by itself. A home computer has no mail program and mail boxes refuse it. */
    public function serverCanSend(): bool
    {
        return setting('mail_server', '1') && SiteAddress::domain() !== null && PHP_OS_FAMILY !== 'Windows' && function_exists('mail') && ini_get('sendmail_path');
    }
}
