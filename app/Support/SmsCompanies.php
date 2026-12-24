<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * The SMS companies this shop knows. The admin pastes the API address, the company is recognised by
 * it, and only the API key and Sender ID are left to fill in.
 *
 * {key} {sender} {user} come from the settings, {phone} is 8801XXXXXXXXX, {phone_local} is 01XXXXXXXXX,
 * {id} is a new number for every SMS. "good" is [name in the answer, value] of an SMS that was taken.
 */
class SmsCompanies
{
    private const KEY_LONG = ['ApiKey' => '{key}', 'ClientId' => '{user}', 'SenderId' => '{sender}', 'MobileNumbers' => '{phone}', 'Message' => '{message}', 'Is_Unicode' => 'true'];

    private const BEARER = ['recipient' => '{phone}', 'sender_id' => '{sender}', 'type' => 'plain', 'message' => '{message}'];

    private const CONTACTS = ['api_key' => '{key}', 'type' => 'text', 'senderid' => '{sender}', 'contacts' => '{phone}', 'msg' => '{message}'];

    /** domain => [name, address, how, data, good answer, what "user" is called there] */
    private const KNOWN = [
        'bulksmsbd.net' => ['BulkSMSBD', 'https://bulksmsbd.net/api/smsapi', 'form', ['api_key' => '{key}', 'type' => 'text', 'number' => '{phone}', 'senderid' => '{sender}', 'message' => '{message}'], ['response_code', '202']],
        'sms.net.bd' => ['Alpha SMS', 'https://api.sms.net.bd/sendsms', 'form', ['api_key' => '{key}', 'msg' => '{message}', 'to' => '{phone}', 'sender_id' => '{sender}'], ['error', '0']],
        'sms.bd' => ['Alpha SMS', 'https://api.sms.net.bd/sendsms', 'form', ['api_key' => '{key}', 'msg' => '{message}', 'to' => '{phone}', 'sender_id' => '{sender}'], ['error', '0']],
        'alpha.net.bd' => ['Alpha SMS', 'https://api.sms.net.bd/sendsms', 'form', ['api_key' => '{key}', 'msg' => '{message}', 'to' => '{phone}', 'sender_id' => '{sender}'], ['error', '0']],
        'mimsms.com' => ['MiMSMS', 'https://api.mimsms.com/api/SmsSending/SMS', 'json', ['UserName' => '{user}', 'ApiKey' => '{key}', 'MobileNumber' => '{phone}', 'CampaignId' => 'null', 'SenderName' => '{sender}', 'TransactionType' => 'T', 'Message' => '{message}'], ['statusCode', '200'], 'MiMSMS username (your login email)'],
        'sslwireless.com' => ['SSL Wireless', 'https://smsplus.sslwireless.com/api/v3/send-sms', 'json', ['api_token' => '{key}', 'sid' => '{sender}', 'msisdn' => '{phone}', 'sms' => '{message}', 'csms_id' => '{id}'], ['status', 'SUCCESS']],
        'greenweb.com.bd' => ['GreenWeb', 'https://api.greenweb.com.bd/api.php?json', 'form', ['token' => '{key}', 'to' => '{phone}', 'message' => '{message}'], null],
        'adnsms.com' => ['ADN SMS', 'https://portal.adnsms.com/api/v1/secure/send-sms', 'form', ['api_key' => '{key}', 'api_secret' => '{user}', 'request_type' => 'SINGLE_SMS', 'message_type' => 'UNICODE', 'mobile' => '{phone}', 'message_body' => '{message}', 'senderid' => '{sender}'], ['api_response_code', '200'], 'ADN API secret'],
        'esms.com.bd' => ['eSMS', 'https://login.esms.com.bd/api/v3/sms/send', 'bearer', self::BEARER, ['status', 'success']],
        'redmoit.com' => ['Redmo IT SMS', 'https://sms.redmoit.com/api/v3/sms/send', 'bearer', self::BEARER, ['status', 'success']],
        'trubosms.com' => ['TruboSMS', 'https://panel.trubosms.com/api/v3/sms/send', 'bearer', self::BEARER, ['status', 'success']],
        'smsnoc.com' => ['SMSNOC', 'https://smsnoc.com/api/v1/send-sms', 'bearer', ['to' => '{phone}', 'sender_id' => '{sender}', 'message' => '{message}'], null],
        'zendsms.com' => ['ZendSMS', 'https://api.zendsms.com/api/v1/send-sms', 'bearer', ['recipient' => '{phone}', 'sender_id' => '{sender}', 'message' => '{message}'], null],
        'brilliant.com.bd' => ['Brilliant SMS', 'http://sms.brilliant.com.bd:6005/api/v2/SendSMS', 'json', self::KEY_LONG, ['ErrorCode', '0'], 'Client ID'],
        'novocom-bd.com' => ['Novocom', 'https://sms.novocom-bd.com/api/v2/SendSMS', 'json', self::KEY_LONG, ['ErrorCode', '0'], 'Client ID'],
        'dianasms.com' => ['Diana SMS', 'https://q.dianasms.com/api/v2/SendSMS', 'json', self::KEY_LONG, ['ErrorCode', '0'], 'Client ID'],
        'smsq.global' => ['SMSQ', 'https://api.smsq.global/api/v2/SendSMS', 'json', self::KEY_LONG, ['ErrorCode', '0'], 'Client ID'],
        'dianahost.com' => ['DianaHost', 'http://esms.dianahost.com/smsapi', 'form', self::CONTACTS, null],
        'mdlsms.com' => ['MDL SMS', 'http://premium.mdlsms.com/smsapi', 'form', self::CONTACTS, null],
        'quicksms.xyz' => ['QuickSMS', 'https://server1.quicksms.xyz/smsapi', 'form', self::CONTACTS, null],
        'zaman-it.com' => ['Zaman IT SMS', 'https://sms.zaman-it.com/api/sendsms', 'form', ['api_key' => '{key}', 'type' => 'text', 'phone' => '{phone}', 'senderid' => '{sender}', 'message' => '{message}'], null],
        'bulksmsdhaka.net' => ['BulkSMSDhaka', 'https://bulksmsdhaka.net/api/sendtext', 'get', ['api_key' => '{key}', 'callerID' => '{sender}', 'number' => '{phone}', 'message' => '{message}'], null],
        'dhorolasms.net' => ['DhorolaSMS', 'https://api.dhorolasms.net/smsapiv3', 'form', ['apikey' => '{key}', 'sender' => '{sender}', 'msisdn' => '{phone}', 'smstext' => '{message}'], null],
        'sendmysms.net' => ['SendMySMS', 'https://sendmysms.net/api.php', 'form', ['user' => '{user}', 'key' => '{key}', 'to' => '{phone}', 'msg' => '{message}'], null, 'SendMySMS username'],
        'smsinbd.com' => ['SMSinBD', 'https://api.smsinbd.com/sms-api/sendsms', 'form', ['api_token' => '{key}', 'senderid' => '{sender}', 'contact_number' => '{phone}', 'message' => '{message}'], null],
        'muthobarta.com' => ['Muthofun', 'https://sysadmin.muthobarta.com/api/v1/send-sms', 'token', ['sender_id' => '{sender}', 'receiver' => '{phone}', 'message' => '{message}', 'remove_duplicate' => 'true'], null],
    ];

    /** @return object{name: string, known: bool, url: string, how: string, data: array<string, string>, good: ?array, user: ?string} */
    public static function find(string $url): object
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        foreach (self::KNOWN as $domain => $row) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return (object) ['name' => $row[0], 'known' => true, 'url' => $row[1], 'how' => $row[2], 'data' => $row[3], 'good' => $row[4], 'user' => $row[5] ?? null];
            }
        }

        // Many companies rent the same three systems under their own domain, and the end of the address tells which one.
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));
        [$known, $how, $data, $good, $user] = match (true) {
            str_ends_with($path, '/v2/sendsms') => [true, 'json', self::KEY_LONG, ['ErrorCode', '0'], 'Client ID'],
            str_ends_with($path, '/v3/sms/send') => [true, 'bearer', self::BEARER, ['status', 'success'], null],
            $path === '/smsapi' => [true, 'form', self::CONTACTS, null, null],
            default => [false, 'form', [
                'api_key' => '{key}', 'apikey' => '{key}', 'token' => '{key}', 'username' => '{user}', 'senderid' => '{sender}', 'sender_id' => '{sender}', 'type' => 'text',
                'number' => '{phone}', 'to' => '{phone}', 'contacts' => '{phone}', 'mobile' => '{phone}', 'message' => '{message}', 'msg' => '{message}', 'text' => '{message}',
            ], null, 'Username or client ID'],
        };

        return (object) ['name' => self::nameFrom($host), 'known' => $known, 'url' => strtok($url, '?'), 'how' => $how, 'data' => $data, 'good' => $good, 'user' => $user];
    }

    /** For the settings page, which shows the name while the address is typed. */
    public static function names(): array
    {
        return array_map(fn ($row) => ['name' => $row[0], 'user' => $row[5] ?? null], self::KNOWN);
    }

    /** "api.my-sms.com.bd" becomes "My Sms". */
    public static function nameFrom(string $host): string
    {
        $parts = array_values(array_filter(explode('.', $host), fn ($part) => ! in_array($part, ['www', 'api', 'sms', 'portal', 'panel', 'login', 'app', 'pay', 'payment', 'secure', 'sandbox', 'com', 'net', 'org', 'bd', 'xyz', 'co', 'io', 'info', 'top'], true)));

        return Str::headline($parts[0] ?? $host) ?: 'Unknown company';
    }
}
