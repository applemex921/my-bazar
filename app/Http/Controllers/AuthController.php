<?php

namespace App\Http\Controllers;

use App\Models\Otp;
use App\Models\User;
use App\Services\PasswordHelp;
use App\Services\SmsSender;
use App\Support\AfterLogin;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister(Request $request)
    {
        if (is_string($request->query('ref'))) {
            session(['ref' => $request->query('ref')]);
        }

        return view('auth.register');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['login' => ['required', 'string', 'max:150'], 'password' => ['required', 'string', 'max:200']], [
            'login.required' => __('Please write your email'),
            'password.required' => __('Please write your password'),
        ]);
        $this->attempt($request, $data['login'], $data['password']);

        return $this->onward($request);
    }

    public function adminLogin(Request $request)
    {
        $data = $request->validate(['login' => ['required', 'string', 'max:150'], 'password' => ['required', 'string', 'max:200']]);
        $this->attempt($request, $data['login'], $data['password'], true);

        return $this->onward($request);
    }

    public function register(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->string('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users'],
            'password' => ['required', PasswordRule::min(8)],
            'address' => ['nullable', 'string', 'max:250'],
        ]);
        $this->enter($request, $this->createUser($data));

        return $this->onward($request);
    }

    public function logout(Request $request)
    {
        $staff = $request->user()?->isStaff();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($staff ? 'admin.login' : 'home');
    }

    public function sendOtp(Request $request, SmsSender $sms)
    {
        if (! setting('otp_enabled')) {
            return redirect()->route('login')->with('error', __('Please log in with your email and password.'));
        }
        $phone = bd_phone((string) $request->string('phone'));
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => __('Please write a valid mobile number, like 017XXXXXXXX')]);
        }
        $demo = ! $sms->configured() && $this->isOwnComputer($request);
        if (! $sms->configured() && ! $demo) {
            throw ValidationException::withMessages(['phone' => __('Login by SMS is not set up yet. Please use email and password.')]);
        }
        if (User::where('phone', $phone)->where('role', '!=', 'customer')->exists()) {
            throw ValidationException::withMessages(['phone' => __('People who work in the shop log in with a password.')]);
        }
        foreach (["otp:{$phone}", 'otp-ip:'.$request->ip()] as $index => $key) {
            if (RateLimiter::tooManyAttempts($key, $index ? 10 : 3)) {
                throw ValidationException::withMessages(['phone' => __('Too many codes. Please try again in a few minutes.')]);
            }
            RateLimiter::hit($key, 600);
        }

        $code = (string) random_int(100000, 999999);
        Otp::where('phone', $phone)->delete();
        Otp::create(['phone' => $phone, 'code' => Hash::make($code), 'expires_at' => now()->addMinutes(5)]);
        if (! $demo && ! $sms->send($phone, "Your ".setting('site_name')." code is {$code}. It works for 5 minutes.")) {
            throw ValidationException::withMessages(['phone' => __('The SMS could not be sent. Please try again.')]);
        }
        session(['otp_phone' => $phone]);

        return redirect()->route('otp')->with('ok', $demo ? __('Test mode (no SMS gateway yet): your code is :code', ['code' => $code]) : __('Code sent to :phone', ['phone' => $phone]));
    }

    public function showOtp()
    {
        return setting('otp_enabled') && session('otp_phone') ? view('auth.otp', ['phone' => session('otp_phone')]) : redirect()->route('login');
    }

    public function verifyOtp(Request $request)
    {
        abort_unless((bool) setting('otp_enabled'), 404);
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $phone = session('otp_phone');
        $otp = Otp::where('phone', $phone)->where('expires_at', '>', now())->first();
        if (! $otp || $otp->attempts >= 5) {
            throw ValidationException::withMessages(['code' => __('This code has expired. Please ask for a new one.')]);
        }
        $otp->increment('attempts');
        if (! Hash::check($data['code'], $otp->code)) {
            throw ValidationException::withMessages(['code' => __('The code is not correct.')]);
        }
        $otp->delete();
        session()->forget('otp_phone');

        $user = User::where('phone', $phone)->first() ?? $this->createUser(['name' => 'Customer '.substr($phone, -4), 'phone' => $phone, 'password' => Str::password(32)], false);
        $this->enter($request, $user);

        return $this->onward($request);
    }

    /** Sends a link and a code for a new password. What the person sees is the same for an unknown email. */
    public function forgot(Request $request, PasswordHelp $help)
    {
        $text = trim((string) $request->string('email'));
        $phone = $help->canText() ? bd_phone($text) : null;
        if (! $phone) {
            $request->merge(['email' => mb_strtolower($text)]);
            $request->validate(['email' => ['required', 'email', 'max:150']], ['email.*' => $help->canText() ? __('Please write your email or mobile number') : __('Please write your email address')]);
        }
        $user = $this->findPerson($phone ?? $request->input('email'));

        if (! $help->canSend()) {
            if ($user && ! $user->isStaff() && $this->isOwnComputer($request)) {
                return back()->with('ok', __('Test mode (email is not set up yet). On the live site this link goes to the customer by email.'))
                    ->with('reset_link', $help->link($user));
            }
            throw ValidationException::withMessages(['email' => __('We cannot send email at the moment. Please call or message us and we will help you.')]);
        }

        if ($user && ! $help->askedJustNow($user) && ! $help->send($user)) {
            throw ValidationException::withMessages(['email' => __('The message could not be sent just now. Please try again in a minute.')]);
        }
        session(['reset_for' => $phone ?? $request->input('email')]);

        return redirect()->route('password.code')->with('ok', __('If this account exists, a 6-digit code is on its way. It can take a minute.'));
    }

    public function showCode()
    {
        return session('reset_for') ? view('auth.code', ['sentTo' => session('reset_for')]) : redirect()->route('password.request');
    }

    /** The code from the email or SMS together with the new password, on one page. */
    public function resetByCode(Request $request, PasswordHelp $help)
    {
        $data = $request->validate(['code' => ['required', 'digits:6'], 'password' => ['required', 'confirmed', PasswordRule::min(8)]], ['code.*' => __('Please write the 6-digit code')]);
        $user = $this->findPerson((string) session('reset_for'));
        if (! $help->acceptsCode($user, $data['code'])) {
            throw ValidationException::withMessages(['code' => __('The code is not correct or has expired. Please check it, or ask for a new one.')]);
        }
        $help->change($user, $data['password']);
        session()->forget('reset_for');

        return redirect()->route($user->isStaff() ? 'admin.login' : 'login')->with('ok', __('Password changed. Please log in with the new one.'));
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => (string) $request->string('email')]);
    }

    public function reset(Request $request, PasswordHelp $help)
    {
        $data = $request->validate(['token' => ['required', 'string'], 'email' => ['required', 'email'], 'password' => ['required', 'confirmed', PasswordRule::min(8)]]);
        $status = Password::reset($data + ['password_confirmation' => $request->input('password_confirmation')], function (User $user, string $password) use ($help) {
            $user->email_verified_at ??= now();
            $help->change($user, $password);
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => $status === Password::INVALID_TOKEN ? __('This link has expired or was used already. Please ask for a new one.') : __('This link does not fit this email address. Please ask for a new one.')]);
        }

        return redirect()->route($this->findPerson(mb_strtolower($data['email']))?->isStaff() ? 'admin.login' : 'login')->with('ok', __('Password changed. Please log in with the new one.'));
    }

    private function findPerson(string $login): ?User
    {
        return $login === '' ? null : User::where(bd_phone($login) ? 'phone' : 'email', $login)->first();
    }

    public function google()
    {
        if (! setting('google_client_id') || ! setting('google_client_secret')) {
            return redirect()->route('login')->with('error', __('Google sign in is not set up yet.'));
        }
        session(['google_state' => $state = Str::random(40)]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => setting('google_client_id'),
            'redirect_uri' => route('google.callback'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
        ]));
    }

    public function googleCallback(Request $request)
    {
        $state = session()->pull('google_state');
        if (! $state || ! hash_equals($state, (string) $request->string('state')) || ! $request->filled('code')) {
            return redirect()->route('login')->with('error', __('Google sign in was cancelled.'));
        }
        try {
            $token = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'code' => (string) $request->string('code'),
                'client_id' => setting('google_client_id'),
                'client_secret' => Crypt::decryptString(setting('google_client_secret')),
                'redirect_uri' => route('google.callback'),
                'grant_type' => 'authorization_code',
            ])->throw()->json('access_token');
            $profile = Http::withToken($token)->timeout(15)->get('https://openidconnect.googleapis.com/v1/userinfo')->throw()->json();
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('login')->with('error', __('Google sign in did not work. Please try again.'));
        }
        if (empty($profile['sub']) || empty($profile['email']) || ! ($profile['email_verified'] ?? false)) {
            return redirect()->route('login')->with('error', __('Google did not share a verified email.'));
        }

        $user = User::where('google_id', $profile['sub'])->first() ?? User::where('email', mb_strtolower($profile['email']))->first();
        if ($user?->isStaff()) {
            return redirect()->route('admin.login')->with('error', __('People who work in the shop log in with a password.'));
        }
        if ($user && ! $user->google_id && ! $user->email_verified_at) {
            // Whoever opened this account never proved the email was theirs, so their password stops working.
            $user->forceFill(['password' => Str::password(32), 'remember_token' => Str::random(60), 'has_password' => false]);
        }
        $user ??= $this->createUser(['name' => $profile['name'] ?? 'Customer', 'email' => $profile['email'], 'password' => Str::password(32)], false);
        $user->forceFill(['google_id' => $profile['sub'], 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        $this->enter($request, $user);

        return $this->onward($request);
    }

    /** The panel for managers and sellers has its own address, but it is the same panel with fewer buttons. */
    public function showPanelLogin(Request $request)
    {
        $panel = $request->segment(1);
        if ($request->user()) {
            return redirect()->route($request->user()->isStaff() ? 'admin.dashboard' : 'account');
        }

        return view('admin.login', ['panel' => Permissions::ROLES[$panel] ?? 'Admin']);
    }

    /** To the page the person wanted. Customers are asked for their location once, and may skip it. */
    private function onward(Request $request)
    {
        $user = $request->user();
        $next = AfterLogin::url($user);
        if (! $user->isStaff() && $user->lat === null && setting('map_enabled', '1') && setting('map_ask', '1') && ! $request->cookie('location_asked')) {
            session(['after_location' => $next]);

            return redirect()->route('location');
        }

        return redirect()->to($next);
    }

    /** True only on the shop owner's own computer, never through a public address or a tunnel. */
    private function isOwnComputer(Request $request): bool
    {
        return app()->environment('local', 'testing')
            && in_array($request->ip(), ['127.0.0.1', '::1'], true)
            && in_array($request->getHost(), ['127.0.0.1', 'localhost'], true)
            && ! $request->headers->has('X-Forwarded-For') && ! $request->headers->has('X-Forwarded-Host');
    }

    private function attempt(Request $request, string $login, string $password, bool $admin = false): void
    {
        $key = 'login:'.Str::lower($login).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['login' => __('Too many tries. Please wait :n seconds.', ['n' => RateLimiter::availableIn($key)])]);
        }
        $phone = bd_phone($login);
        $user = User::where($phone ? 'phone' : 'email', $phone ?? mb_strtolower(trim($login)))->first();
        if (! $user || ! Hash::check($password, $user->password) || ($admin && ! $user->isStaff())) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['login' => __('Email or password is not correct.')]);
        }
        RateLimiter::clear($key);
        $this->enter($request, $user, $request->boolean('remember'));
    }

    /** Logs in while keeping the cart. */
    private function enter(Request $request, User $user, bool $remember = false): void
    {
        if ($user->is_blocked) {
            throw ValidationException::withMessages(['login' => __('This account is blocked. Please contact us.')]);
        }
        Auth::login($user, $remember);
        $request->session()->regenerate();
    }

    private function createUser(array $data, bool $hasPassword = true): User
    {
        $user = new User($data);
        $user->has_password = $hasPassword;
        $user->referral_code = strtoupper(Str::random(8));
        $user->referred_by = session('ref') ? User::where('referral_code', session('ref'))->value('id') : null;
        $user->save();

        return $user;
    }
}
