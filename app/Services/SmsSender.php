<?php

namespace App\Services;

use App\Support\SmsCompanies;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Sends SMS through the company from Settings > Login, OTP & SMS. Its address tells which company it
 * is and how it wants the data. An admin who writes {message} into the address or the data decides
 * the format alone.
 */
class SmsSender
{
    /** What the gateway said last, shown to the admin after a test. */
    public string $answer = '';

    public function configured(): bool
    {
        return (bool) setting('sms_url');
    }

    /** Null while no address is saved. */
    public function company(): ?object
    {
        return $this->configured() ? SmsCompanies::find(setting('sms_url')) : null;
    }

    public function isCustom(): bool
    {
        return str_contains(setting('sms_url', '').setting('sms_body', ''), '{message}');
    }

    public function send(string $phone, string $message): bool
    {
        if (! $this->configured()) {
            $this->answer = 'No SMS gateway address is saved yet.';

            return false;
        }
        try {
            $values = [
                '{phone}' => '88'.$phone, '{phone_local}' => $phone, '{message}' => $message, '{id}' => (string) hrtime(true),
                '{key}' => setting('sms_key') ? Crypt::decryptString(setting('sms_key')) : '', '{sender}' => (string) setting('sms_sender'), '{user}' => (string) setting('sms_user'),
            ];
            $sent = $this->isCustom() ? $this->sendCustom($values) : $this->sendKnown($values);
        } catch (\Throwable $e) {
            $this->answer = Str::limit($e->getMessage(), 200);
            $sent = false;
        }
        if (! $sent) {
            Log::error('SMS failed: '.$this->answer);
        }

        return $sent;
    }

    private function sendKnown(array $values): bool
    {
        $company = $this->company();
        // Empty values are left out, so a shop without a Sender ID uses the normal one of the company.
        $data = array_filter(array_map(fn ($value) => strtr($value, $values), $company->data), fn ($value) => $value !== '');
        $http = Http::timeout(12)->acceptJson();
        $response = match ($company->how) {
            'get' => $http->get($company->url, $data),
            'json' => $http->post($company->url, $data),
            'bearer' => $http->withToken($values['{key}'])->post($company->url, $data),
            'token' => $http->withHeaders(['Authorization' => $values['{key}']])->post($company->url, $data),
            default => $http->asForm()->post($company->url, $data),
        };
        $this->listen($response);
        if (! $response->successful()) {
            return false;
        }
        if ($company->good) {
            return strcasecmp((string) $response->json($company->good[0]), $company->good[1]) === 0;
        }

        // "error": null or "ErrorCode": 0 means that all is well.
        $body = (string) preg_replace('/"error\w*"\s*:\s*(null|false|0|""|"0")/i', '', $response->body());

        return ! preg_match('/error|fail|invalid|denied|insufficient|unauthor|not found|"status"\s*:\s*false/i', $body);
    }

    private function sendCustom(array $values): bool
    {
        $inAddress = array_map(rawurlencode(...), $values);
        $url = strtr(setting('sms_url'), $inAddress);
        $body = (string) setting('sms_body');
        $http = Http::timeout(12);
        if (setting('sms_auth')) {
            $http = $http->withHeaders(['Authorization' => Crypt::decryptString(setting('sms_auth'))]);
        }
        $response = match (setting('sms_method', 'get')) {
            'form' => $http->withBody(strtr($body, $inAddress), 'application/x-www-form-urlencoded')->post($url),
            'json' => $http->withBody(strtr($body, array_map(fn ($value) => substr(json_encode($value, JSON_UNESCAPED_UNICODE), 1, -1), $values)), 'application/json')->acceptJson()->post($url),
            default => $http->get($url),
        };
        $this->listen($response);
        $good = (string) setting('sms_success');

        return $response->successful() && ($good === '' || Str::contains($response->body(), $good, true));
    }

    private function listen(Response $response): void
    {
        $this->answer = Str::limit(trim(strip_tags($response->body())), 200) ?: 'HTTP '.$response->status();
    }
}
