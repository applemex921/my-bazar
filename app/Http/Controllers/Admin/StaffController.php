<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Managers, sellers and other admins: their logins and what each role may do. Main admin only. */
class StaffController extends Controller
{
    public function index()
    {
        return view('admin.staff', [
            'staff' => User::where('role', '!=', 'customer')->orderByRaw("case role when 'admin' then 0 when 'manager' then 1 else 2 end")->orderBy('id')->get()->groupBy('role'),
            'groups' => Permissions::groups(),
            'allowed' => collect(Permissions::ROLES)->map(fn ($label, $role) => Permissions::of($role))->all(),
        ]);
    }

    public function store(Request $request)
    {
        $user = new User;
        $this->save($request, $user, ['required', Password::min(8)]);

        return back()->with('ok', "{$user->name} can now log in as ".strtolower($user->roleLabel()).' with '.$user->email);
    }

    public function update(Request $request, User $user)
    {
        $this->mustBeOther($request, $user);
        $this->save($request, $user, ['nullable', Password::min(8)]);

        return back()->with('ok', "The account of {$user->name} is saved");
    }

    /** Stops a login for some time without removing it. */
    public function toggle(Request $request, User $user)
    {
        $this->mustBeOther($request, $user);
        $user->forceFill(['is_blocked' => ! $user->is_blocked, 'remember_token' => Str::random(60)])->save();

        return back()->with('ok', $user->is_blocked ? "{$user->name} cannot log in now" : "{$user->name} can log in again");
    }

    public function destroy(Request $request, User $user)
    {
        $this->mustBeOther($request, $user);
        $user->delete();

        return back()->with('ok', "{$user->name} is removed and cannot log in any more");
    }

    public function permissions(Request $request)
    {
        $data = $request->validate(['allow' => ['nullable', 'array'], 'allow.*' => ['array'], 'allow.*.*' => [Rule::in(Permissions::keys())]]);
        Setting::put(collect(Permissions::ROLES)->mapWithKeys(fn ($label, $role) => ["permissions_{$role}" => json_encode(array_values($data['allow'][$role] ?? []))])->all());

        return back()->with('ok', 'Permissions saved. They work from the next click.');
    }

    public function me()
    {
        return view('admin.me');
    }

    public function saveMe(Request $request)
    {
        $user = $request->user();
        $request->merge(['email' => mb_strtolower(trim((string) $request->string('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,'.$user->id],
            'current_password' => ['required', 'current_password'],
            'password' => ['nullable', 'confirmed', 'different:current_password', Password::min(8)],
        ]);
        $user->fill(['name' => $data['name'], 'email' => $data['email']]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
            if ((string) setting('first_admin') === (string) $user->id) {
                Setting::put(['first_admin' => '']);
            }
        }
        $user->save();

        return back()->with('ok', 'Your account is saved');
    }

    private function save(Request $request, User $user, array $password): void
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->string('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', ...array_keys(Permissions::ROLES)])],
            'password' => $password,
        ], ['email.unique' => 'This email already has an account. Please use another one.']);
        $user->forceFill(['name' => $data['name'], 'email' => $data['email'], 'role' => $data['role']]);
        if (! empty($data['password'])) {
            $user->forceFill(['password' => $data['password'], 'has_password' => true, 'remember_token' => Str::random(60)]);
        }
        $user->save();
    }

    /** Nobody can lock themselves out here, and customers are not staff. */
    private function mustBeOther(Request $request, User $user): void
    {
        abort_if(! $user->isStaff() || $user->is($request->user()), 403);
    }
}
