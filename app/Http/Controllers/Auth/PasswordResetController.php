<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetCode;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.forgot-password', [
            'reset' => $this->pendingSummary($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $email = $this->normalizeEmail($request);

        $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $this->rememberReset($request, $email, $this->customerForReset($email));

        return redirect()
            ->route('password.request')
            ->with('status', 'If an account matches that email, we sent a 6-digit code. Open that inbox, including spam.');
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $pending = $this->pendingReset($request);

        if ($pending === null) {
            throw ValidationException::withMessages([
                'code' => 'That code has expired. Request a new one.',
            ]);
        }

        $attempts = (int) ($pending['attempts'] ?? 0) + 1;
        $pending['attempts'] = $attempts;
        $request->session()->put('password_reset_pending', $pending);

        if (! Hash::check($data['code'], (string) ($pending['code'] ?? ''))) {
            if ($attempts >= 5) {
                $request->session()->forget('password_reset_pending');
            }

            throw ValidationException::withMessages([
                'code' => $attempts >= 5
                    ? 'Too many incorrect codes. Request a new one.'
                    : 'That code does not match. Check the email and try again.',
            ]);
        }

        $pending['verified'] = true;
        $pending['code'] = null;
        $pending['attempts'] = 0;
        $pending['expires'] = now()->addMinutes(10)->getTimestamp();
        $request->session()->put('password_reset_pending', $pending);

        return redirect()
            ->route('password.request')
            ->with('status', 'Code confirmed. Choose a new password.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $pending = $this->pendingReset($request);

        if ($pending === null || ($pending['verified'] ?? false) === true) {
            $request->session()->forget('password_reset_pending');

            throw ValidationException::withMessages([
                'code' => 'That code has expired. Enter your email again.',
            ]);
        }

        $this->rememberReset($request, (string) $pending['email'], $this->customerForReset((string) $pending['email']));

        return redirect()
            ->route('password.request')
            ->with('status', 'If an account matches that email, we sent a new 6-digit code. Open that inbox, including spam.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget('password_reset_pending');

        return redirect()->route('password.request');
    }

    public function save(Request $request): RedirectResponse
    {
        $pending = $this->pendingReset($request);

        if ($pending === null || ($pending['verified'] ?? false) !== true) {
            throw ValidationException::withMessages([
                'password' => 'Confirm the reset code before choosing a new password.',
            ]);
        }

        $data = $request->validate([
            'password' => ['required', 'confirmed', PasswordRule::min(12)->mixedCase()->numbers()->symbols()],
        ]);

        $customer = $this->customerForReset((string) $pending['email']);

        if ($customer === null) {
            $request->session()->forget('password_reset_pending');

            throw ValidationException::withMessages([
                'password' => 'That account can no longer be reset. Request a new code.',
            ]);
        }

        $customer->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();

        event(new PasswordReset($customer));
        $request->session()->forget('password_reset_pending');

        return redirect()
            ->route('auth.login')
            ->with('status', 'Your password has been reset. You can sign in now.');
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)->mixedCase()->numbers()->symbols()],
        ]);

        $status = Password::reset($data, function (User $user, string $password): void {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('auth.login')->with('status', 'Your password has been reset. You can sign in now.');
        }

        return back()->withErrors(['email' => __($status)])->withInput($request->only('email'));
    }

    private function normalizeEmail(Request $request): string
    {
        $email = mb_strtolower(trim((string) $request->input('email')));
        $request->merge(['email' => $email]);

        return $email;
    }

    private function customerForReset(string $email): ?User
    {
        $roleId = Role::query()->firstOrCreate(['role_name' => 'Customer'], ['permissions' => []])->id;

        return User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('role_id', $roleId)
            ->where('status', 'active')
            ->first();
    }

    private function rememberReset(Request $request, string $email, ?User $customer): void
    {
        $code = $customer === null ? null : $this->deliverResetCode($customer);

        $request->session()->put('password_reset_pending', [
            'email' => $email,
            'code' => Hash::make($code ?? Str::random(40)),
            'verified' => false,
            'expires' => now()->addMinutes(10)->getTimestamp(),
            'attempts' => 0,
        ]);
    }

    private function deliverResetCode(User $customer): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            Mail::to($customer->email)->send(new PasswordResetCode($code, $customer->email, $customer->name));
        } catch (Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'email' => 'We could not send the reset code. Check the email address and try again.',
            ]);
        }

        return $code;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function pendingReset(Request $request): ?array
    {
        $pending = $request->session()->get('password_reset_pending');

        if (! is_array($pending) || ! isset($pending['email'], $pending['expires'])) {
            return null;
        }

        if (now()->getTimestamp() > (int) $pending['expires']) {
            $request->session()->forget('password_reset_pending');

            return null;
        }

        return $pending;
    }

    /**
     * @return array{email: string, stage: string}|null
     */
    private function pendingSummary(Request $request): ?array
    {
        $pending = $this->pendingReset($request);

        if ($pending === null) {
            return null;
        }

        return [
            'email' => (string) $pending['email'],
            'stage' => ($pending['verified'] ?? false) === true ? 'password' : 'code',
        ];
    }
}
