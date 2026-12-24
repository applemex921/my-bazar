<?php

namespace App\Services;

use App\Mail\ShopMail;
use App\Models\PasswordCode;
use App\Models\Setting;
use App\Models\User;
use App\Support\SiteAddress;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Helps a person who forgot the password. The message has a button that opens the page to choose a
 * new password on the phone, and a 6-digit code to write on the page where the person asked.
 */
class PasswordHelp
{
    public const CODE_MINUTES = 15;

    private const TRIES = 5;

    public function __construct(private ShopMailer $mailer, private SmsSender $sms) {}

    /** Null when no safe address for a link is known. The code in the message works without one. */
    public function link(User $user): ?string
    {
        $live = SiteAddress::live();
        $local = in_array(request()->getHost(), ['127.0.0.1', 'localhost', '::1', '[::1]'], true);
        // The address of the request can be forged by a stranger, so a live site always uses its own.
        if ($live && ($local ? app()->isProduction() : true)) {
            $root = $live;
        } elseif (SiteAddress::isPublic(request()->getHost())) {
            return null;
        } else {
            $root = url('/');
        }
        $path = route('password.reset', ['token' => Password::broker()->createToken($user), 'email' => $user->email], false);

        return rtrim($root, '/').preg_replace('~^'.preg_quote(request()->getBaseUrl(), '~').'~', '', $path);
    }

    public function canSend(): bool
    {
        return $this->mailer->configured() || $this->canText();
    }

    /** The code also goes by SMS when the admin turned that on. Each SMS costs money, so it starts off. */
    public function canText(): bool
    {
        return setting('reset_sms') && $this->sms->configured();
    }

    /** False when nothing went out. The person can then ask again at once. */
    public function send(User $user): bool
    {
        $code = (string) random_int(100000, 999999);
        PasswordCode::updateOrCreate(['user_id' => $user->id], ['code' => Hash::make($code), 'attempts' => 0, 'expires_at' => now()->addMinutes(self::CODE_MINUTES), 'created_at' => now()]);

        $sent = false;
        if ($user->email && $this->mailer->configured()) {
            $link = $this->link($user);
            $sent = $this->mailer->send($user->email, new ShopMail(
                'Set a new password',
                ["Hello {$user->name},", 'Someone asked for a new password for your account.'.($link ? ' Press the button to choose one on this phone or computer. The button works for 60 minutes.' : '')],
                $link ? 'Set a new password' : null,
                $link,
                'The code works for '.self::CODE_MINUTES.' minutes. Never give it to anyone. If this was not you, you can ignore this email. Your password stays the same.',
                $code,
            ), 'password');
        }
        if ($user->phone && $this->canText()) {
            $sent = $this->sms->send($user->phone, setting('site_name').": your code for a new password is {$code}. It works for ".self::CODE_MINUTES.' minutes. Do not share it.') || $sent;
        }
        if (! $sent) {
            Password::broker()->deleteToken($user);
            PasswordCode::whereKey($user->id)->delete();
        }

        return $sent;
    }

    public function askedJustNow(User $user): bool
    {
        return PasswordCode::whereKey($user->id)->where('created_at', '>', now()->subMinute())->exists();
    }

    /** True when the code is the newest one, still fresh, and not guessed at too often. A code works once. */
    public function acceptsCode(?User $user, string $code): bool
    {
        $row = $user ? PasswordCode::find($user->id) : null;
        if (! $row || $row->expires_at->isPast()) {
            return false;
        }
        // Counted before the check, and only while tries are left, so many guesses at once cannot slip through.
        if (! PasswordCode::whereKey($user->id)->where('attempts', '<', self::TRIES)->increment('attempts')) {
            return false;
        }
        if (! Hash::check($code, $row->code)) {
            return false;
        }

        return (bool) PasswordCode::whereKey($user->id)->delete();
    }

    public function change(User $user, string $password): void
    {
        $user->forceFill(['password' => $password, 'has_password' => true, 'remember_token' => Str::random(60)])->save();
        Password::broker()->deleteToken($user);
        PasswordCode::whereKey($user->id)->delete();
        if ((string) setting('first_admin') === (string) $user->id) {
            Setting::put(['first_admin' => '']);
        }
        event(new PasswordReset($user));
    }
}
