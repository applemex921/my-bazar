<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ShopMail;
use App\Models\BankAccount;
use App\Models\CustomGateway;
use App\Models\MailLog;
use App\Models\Setting;
use App\Services\Payments\Bkash;
use App\Services\Payments\Eps;
use App\Services\Payments\Gateways;
use App\Services\Payments\ShurjoPay;
use App\Services\SearchConsole;
use App\Services\ShopMailer;
use App\Services\SmsSender;
use App\Services\SslCommerz;
use App\Support\PaymentCompanies;
use App\Support\SettingFields;
use App\Support\SiteAddress;
use App\Support\SmsCompanies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SettingController extends Controller
{
    public function edit(string $tab = 'general')
    {
        $tabs = SettingFields::tabs();
        abort_unless(isset($tabs[$tab]), 404);

        return view('admin.settings', compact('tabs', 'tab') + ['groups' => SettingFields::groups($tab)] + match ($tab) {
            'mail' => $this->mailPage(),
            'login' => ['company' => app(SmsSender::class)->company(), 'customSms' => app(SmsSender::class)->isCustom()],
            'gateways' => ['ready' => $this->readyGateways(), 'customs' => CustomGateway::orderBy('sort')->orderBy('id')->get()],
            'payment' => ['accounts' => BankAccount::orderBy('sort')->orderBy('id')->get()],
            default => [],
        });
    }

    private function mailPage(): array
    {
        if (! setting('mail_google_secret')) {
            Setting::put(['mail_google_secret' => Crypt::encryptString(Str::random(40))]);
        }
        $mailer = app(ShopMailer::class);

        return [
            'mails' => MailLog::latest('id')->limit(15)->get(),
            'ways' => $mailer->ways(),
            'domain' => SiteAddress::domain(),
            'serverSender' => $mailer->serverSender(),
            'script' => view('admin.parts.gmail-script', ['secret' => Crypt::decryptString(setting('mail_google_secret'))])->render(),
        ];
    }

    /** @return array<string, bool> company => every key is saved and it is switched on */
    private function readyGateways(): array
    {
        $ready = ['ssl' => setting('online_enabled', '1') && app(SslCommerz::class)->configured()];
        foreach (Gateways::ALL as $key => [$class, , $switch]) {
            $ready[$key] = setting($switch) && app($class)->configured();
        }

        return $ready;
    }

    /** Tells which payment company an API address belongs to. */
    public function company(Request $request)
    {
        $url = $request->validate(['url' => ['required', 'string', 'max:500']])['url'];

        return response()->json(PaymentCompanies::find($url));
    }

    public function update(Request $request, string $tab, SearchConsole $google)
    {
        $fields = array_filter(SettingFields::tabs()[$tab][2] ?? abort(404), fn ($field) => $field[2] !== 'heading');
        $rules = [];
        foreach ($fields as [$key, , $type, $rule]) {
            $rules[$key] = $type === 'image' ? ['nullable', 'mimes:jpg,jpeg,png,webp,gif', 'max:3072'] : ($type === 'checkbox' ? ['nullable'] : $rule);
        }
        if ($tab === 'seo') {
            $this->takeCodes($request);
        } elseif ($tab === 'login') {
            $this->readSmsAddress($request);
        }
        $data = $request->validate($rules, ['*.regex' => 'This is not written in the right way: :attribute.']);
        $values = [];
        foreach ($fields as [$key, , $type]) {
            $value = $data[$key] ?? null;
            if ($type === 'image') {
                if ($request->hasFile($key)) {
                    $values[$key] = 'uploads/'.$request->file($key)->store('site', 'uploads');
                } elseif ($request->boolean("remove_{$key}")) {
                    $values[$key] = null;
                }
            } elseif ($type === 'checkbox') {
                $values[$key] = $request->boolean($key) ? '1' : '0';
            } elseif (str_starts_with($type, 'secret')) {
                if ($type === 'secret-json' && $value) {
                    $account = json_decode($value, true);
                    if (empty($account['client_email']) || empty($account['private_key'])) {
                        throw ValidationException::withMessages([$key => 'This is not a service account file. It needs client_email and private_key.']);
                    }
                }
                if ($value) {
                    $values[$key] = Crypt::encryptString($value);
                } elseif ($request->boolean("remove_{$key}")) {
                    $values[$key] = null;
                }
            } else {
                $values[$key] = $value;
            }
        }
        Setting::put($values);
        if ($tab === 'seo') {
            $google->forget();
        }

        return redirect()->route('admin.settings', $tab)->with('ok', 'Settings saved');
    }

    /** People copy the whole <meta> line from Google or Bing. Only the code inside is kept. */
    private function takeCodes(Request $request): void
    {
        foreach (['google', 'bing', 'yandex', 'pinterest', 'facebook'] as $company) {
            $text = trim((string) $request->string("{$company}_verification"));
            $request->merge(["{$company}_verification" => preg_match('/content=["\']([^"\']+)["\']/i', $text, $found) ? $found[1] : ($text ?: null)]);
        }
    }

    /** Many SMS companies show an example address with the key already in it. The key then goes to its own, hidden place. */
    private function readSmsAddress(Request $request): void
    {
        $url = trim((string) $request->string('sms_url'));
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        if ($query === [] || str_contains($url, '{message}') || ! SmsCompanies::find($url)->known) {
            return;
        }
        $pick = fn (array $names) => collect($names)->map(fn ($name) => $query[$name] ?? null)->first(fn ($value) => is_string($value) && preg_match('/^[^\s{}<>\[\]]{4,}$/', $value));
        $request->merge([
            'sms_url' => strtok($url, '?'),
            'sms_key' => $request->input('sms_key') ?: $pick(['api_key', 'apikey', 'ApiKey', 'token', 'api_token']),
            'sms_sender' => $request->input('sms_sender') ?: $pick(['senderid', 'sender_id', 'SenderId', 'callerID', 'sid']),
        ]);
    }

    /** Tries the saved settings for real, so a wrong key is found here and not by a customer. */
    public function test(Request $request, string $what, ShopMailer $mailer, SmsSender $sms)
    {
        if ($what === 'mail') {
            $to = $request->validate(['to' => ['required', 'email', 'max:150']])['to'];
            $way = in_array($request->input('way'), $mailer->ways(), true) ? $request->input('way') : null;
            $sent = $mailer->send($to, new ShopMail('Your email settings work', ['This is a test from '.setting('site_name').'. Links for a new password and your messages to customers will arrive like this.']), 'test', $way);

            return $sent
                ? back()->with('ok', "Test email sent to {$to} through: ".ShopMailer::WAYS[$mailer->via].'. Look in the inbox, and in Spam too.')
                : back()->withInput()->with('error', $mailer->advice().' ('.$mailer->error.')');
        }
        if ($what === 'sms') {
            $phone = bd_phone((string) $request->string('phone'));
            if (! $phone) {
                return back()->withInput()->with('error', 'Please write a correct mobile number');
            }

            return $sms->send($phone, 'Test SMS from '.setting('site_name'))
                ? back()->with('ok', 'The gateway took the SMS. Answer: '.$sms->answer)
                : back()->withInput()->with('error', 'The SMS was not sent. Answer: '.$sms->answer);
        }
        $try = ['eps' => fn () => app(Eps::class)->token(), 'bkash_online' => fn () => app(Bkash::class)->token(true), 'shurjopay' => fn () => app(ShurjoPay::class)->login()][$what] ?? abort(404);
        $name = Gateways::ALL[$what][1];
        if (! app(Gateways::ALL[$what][0])->configured()) {
            return back()->with('error', "Fill in and save every {$name} value first.");
        }
        try {
            $try();
        } catch (\Throwable $e) {
            return back()->with('error', "{$name} did not accept the keys: ".Str::limit($e->getMessage(), 200));
        }

        return back()->with('ok', "{$name} accepted the keys.");
    }
}
