<?php

namespace App\Http\Controllers;

use App\Http\FirebaseGoogleToken;
use App\Mail\CustomerWelcomeMail;
use App\Mail\RegistrationCode;
use App\Models\Cart;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    public function showRegister(Request $request): View
    {
        return view('auth.register', [
            'verification' => $this->pendingRegistrationSummary($request),
        ]);
    }

    public function register(Request $request): RedirectResponse|JsonResponse
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);

        $code = $this->deliverRegistrationCode($data['email']);

        $request->session()->put('registration_pending', [
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'code' => Hash::make($code),
            'expires' => now()->addMinutes(10)->getTimestamp(),
            'attempts' => 0,
        ]);

        $message = 'We sent a 6-digit code to '.$data['email'].'. Open that inbox, including spam. The code is sent only to that address.';

        if ($request->expectsJson()) {
            return response()->json([
                'verification_required' => true,
                'email' => $data['email'],
                'message' => $message,
            ]);
        }

        return redirect()->route('auth.register')->with('status', $message);
    }

    public function verifyRegistration(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $pending = $request->session()->get('registration_pending');

        if (! is_array($pending) || now()->getTimestamp() > (int) ($pending['expires'] ?? 0)) {
            $request->session()->forget('registration_pending');

            throw ValidationException::withMessages([
                'code' => 'That code has expired. Request a new one.',
            ]);
        }

        $attempts = (int) ($pending['attempts'] ?? 0) + 1;
        $pending['attempts'] = $attempts;
        $request->session()->put('registration_pending', $pending);

        if (! Hash::check($data['code'], (string) ($pending['code'] ?? ''))) {
            if ($attempts >= 5) {
                $request->session()->forget('registration_pending');
            }

            throw ValidationException::withMessages([
                'code' => $attempts >= 5
                    ? 'Too many incorrect codes. Request a new one.'
                    : 'That code does not match. Check the email and try again.',
            ]);
        }

        if (User::query()->whereRaw('LOWER(email) = ?', [$pending['email']])->exists()) {
            $request->session()->forget('registration_pending');

            throw ValidationException::withMessages([
                'email' => 'An account with this email already exists.',
            ]);
        }

        $request->session()->forget('registration_pending');

        $user = User::create([
            'name' => $pending['name'],
            'email' => $pending['email'],
            'password' => $pending['password'],
            'account_type' => 'customer',
            'status' => 'active',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->authenticateAndAdoptCart($request, $user);
        $this->greet($user);

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $user->only(['id', 'name', 'email']) + ['role' => 'customer'],
                'redirect' => $this->customerDestination(),
            ], 201);
        }

        return redirect()->to($this->customerDestination());
    }

    public function resendRegistration(Request $request): RedirectResponse|JsonResponse
    {
        $pending = $request->session()->get('registration_pending');

        if (! is_array($pending) || now()->getTimestamp() > (int) ($pending['expires'] ?? 0)) {
            $request->session()->forget('registration_pending');

            throw ValidationException::withMessages([
                'code' => 'That code has expired. Start registration again.',
            ]);
        }

        $code = $this->deliverRegistrationCode((string) $pending['email']);
        $pending['code'] = Hash::make($code);
        $pending['expires'] = now()->addMinutes(10)->getTimestamp();
        $pending['attempts'] = 0;
        $request->session()->put('registration_pending', $pending);

        $message = 'We sent a new 6-digit code to '.$pending['email'].'. Open that inbox, including spam. The code is sent only to that address.';

        if ($request->expectsJson()) {
            return response()->json([
                'verification_required' => true,
                'email' => $pending['email'],
                'message' => $message,
            ]);
        }

        return redirect()->route('auth.register')->with('status', $message);
    }

    public function cancelRegistration(Request $request): RedirectResponse
    {
        $request->session()->forget('registration_pending');

        return redirect()->route('auth.register');
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function redirectToGoogle(Request $request): RedirectResponse
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return $this->googleLoginError('Google sign-in is not configured.');
        }

        $state = Str::random(64);
        $verifier = Str::random(64);
        $request->session()->put('google_oauth', [
            'state' => $state, 'verifier' => $verifier, 'expires' => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->googleRedirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986));
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        $pending = $request->session()->pull('google_oauth');
        $state = $request->query('state');
        $code = $request->query('code');

        if (! is_array($pending) || now()->timestamp > $pending['expires'] || ! is_string($state)
            || ! hash_equals($pending['state'], $state) || ! is_string($code) || $code === '') {
            return $this->googleLoginError('Google sign-in expired or was cancelled. Please try again.');
        }

        try {
            $token = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => $this->googleRedirectUri(),
                'grant_type' => 'authorization_code',
                'code' => $code,
                'code_verifier' => $pending['verifier'],
            ]);
            $accessToken = $token->json('access_token');

            if (! $token->successful() || ! is_string($accessToken) || $accessToken === '') {
                return $this->googleLoginError('Google sign-in could not be completed. Please try again.');
            }

            $profile = Http::withToken($accessToken)->timeout(10)->get('https://openidconnect.googleapis.com/v1/userinfo');
        } catch (ConnectionException) {
            return $this->googleLoginError('Google sign-in is temporarily unavailable. Please try again.');
        }

        $subject = $profile->json('sub');
        $email = $profile->json('email');
        if (! $profile->successful() || $profile->json('email_verified') !== true || ! is_string($subject)
            || $subject === '' || strlen($subject) > 255 || ! is_string($email) || strlen($email) > 255
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->googleLoginError('Use a Google account with a verified email address.');
        }

        return $this->signInGoogleCustomer($request, $subject, $email, $profile->json('name'));
    }

    public function loginWithFirebase(Request $request, FirebaseGoogleToken $firebase): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['id_token' => ['required', 'string', 'max:8192']]);

        try {
            $profile = $firebase->verify($data['id_token']);
        } catch (ConnectionException) {
            return response()->json(['message' => 'Google sign-in is temporarily unavailable. Please try again.'], 503);
        }

        if ($profile === null) {
            throw ValidationException::withMessages(['google' => 'Google sign-in could not be verified. Please try again.']);
        }

        return $this->signInGoogleCustomer($request, $profile['subject'], $profile['email'], $profile['name']);
    }

    private function signInGoogleCustomer(Request $request, string $subject, string $email, mixed $name): RedirectResponse|JsonResponse
    {
        $email = Str::lower($email);
        $user = User::query()->where('google_subject', $subject)->first();
        if ($user === null) {
            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

            if ($user !== null) {
                if ($user->google_subject !== null && ! hash_equals($user->google_subject, $subject)) {
                    return $this->googleLoginError('This email is linked to a different Google account.');
                }

                if ($user->status !== 'active' || $user->role?->role_name !== 'Customer') {
                    return $this->googleLoginError('This account cannot sign in as a customer.');
                }

                $user->forceFill([
                    'google_subject' => $subject,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();
            } else {
                $user = User::query()->createOrFirst(['google_subject' => $subject], [
                    'name' => is_string($name) && trim($name) !== '' ? Str::limit($name, 255, '') : $email,
                    'email' => $email,
                    'password' => Str::random(64),
                    'account_type' => 'customer',
                    'status' => 'active',
                ]);
                if ($user->email_verified_at === null) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                }
            }
        }

        if ($user->status !== 'active' || $user->role?->role_name !== 'Customer') {
            return $this->googleLoginError('This account cannot sign in as a customer.');
        }

        $this->authenticateAndAdoptCart($request, $user);
        $this->greet($user);

        if ($request->routeIs('auth.google.firebase')) {
            return response()->json(['redirect' => $this->customerDestination()]);
        }

        return redirect()->to($this->customerDestination());
    }

    private function googleRedirectUri(): string
    {
        return config('services.google.redirect_uri') ?: route('auth.google.callback');
    }

    private function googleLoginError(string $message): RedirectResponse
    {
        if (request()->routeIs('auth.google.firebase')) {
            throw ValidationException::withMessages(['google' => $message]);
        }

        return redirect()->route('auth.login')->withErrors(['google' => $message]);
    }

    public function login(Request $request): RedirectResponse|JsonResponse
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = $data['email'].'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 6)) {
            return back()->withErrors(['email' => 'Too many login attempts. Please try again later.'])->onlyInput('email');
        }

        $previousSessionId = $request->session()->getId();

        $customerRoleId = Role::query()->firstOrCreate(['role_name' => 'Customer'], ['permissions' => []])->id;
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$data['email']])
            ->where('role_id', $customerRoleId)
            ->where('status', 'active')
            ->first();

        if ($user === null || ! Hash::check($data['password'], $user->getAuthPassword())) {
            RateLimiter::hit($key, 60);

            return back()->withErrors(['email' => 'The provided credentials do not match our records.'])->onlyInput('email');
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $this->moveCart($previousSessionId, $request->session()->getId(), $request->user());
        $this->greet($user);

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $request->user()->only(['id', 'name', 'email']) + ['role' => 'customer'],
                'redirect' => $this->customerDestination(),
            ]);
        }

        return redirect()->to($this->customerDestination());
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('auth.login');
    }

    private function deliverRegistrationCode(string $email): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            Mail::to($email)->send(new RegistrationCode($code, $email));
        } catch (Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'email' => 'We could not send the verification code. Check the email address and try again.',
            ]);
        }

        return $code;
    }

    /**
     * @return array{email: string}|null
     */
    private function pendingRegistrationSummary(Request $request): ?array
    {
        $pending = $request->session()->get('registration_pending');

        if (! is_array($pending) || ! isset($pending['email'], $pending['expires'])) {
            return null;
        }

        if (now()->getTimestamp() > (int) $pending['expires']) {
            $request->session()->forget('registration_pending');

            return null;
        }

        return ['email' => (string) $pending['email']];
    }

    private function authenticateAndAdoptCart(Request $request, User $user): void
    {
        $previousSessionId = $request->session()->getId();
        Auth::login($user);
        $request->session()->regenerate();
        $this->moveCart($previousSessionId, $request->session()->getId(), $user);
    }

    private function moveCart(string $previousSessionId, string $sessionId, User $user): void
    {
        Cart::where('session_id', $previousSessionId)->update([
            'session_id' => $sessionId,
            'customer_id' => $user->id,
        ]);
    }

    private function greet(User $user): void
    {
        $name = trim((string) $user->name);

        if ($name !== '') {
            session()->put('welcome', [
                'name' => $name,
                'id' => (string) Str::ulid(),
            ]);
        }

        $this->sendWelcomeEmail($user);
    }

    private function sendWelcomeEmail(User $user): void
    {
        if ($user->welcome_email_sent_at !== null) {
            return;
        }

        try {
            Mail::to($user->email)->send(new CustomerWelcomeMail(
                $user->name,
                $user->email,
                route('customer.dashboard'),
            ));
            $user->forceFill(['welcome_email_sent_at' => now()])->save();
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Send a customer who already chose a publisher to the URL and anchor checkout.
     * A normal sign-in, with nothing waiting in the cart, still opens the dashboard.
     */
    private function customerDestination(): string
    {
        $intended = session()->pull('url.intended');
        $dashboard = route('customer.dashboard');

        if (is_string($intended) && $this->samePath($intended, $dashboard)) {
            return $dashboard;
        }

        if ($this->hasCheckoutCart() && $this->shouldOpenCheckout($intended)) {
            return route('shopping.checkout');
        }

        if (is_string($intended) && $this->isSafeAppUrl($intended)) {
            return $intended;
        }

        return $dashboard;
    }

    private function hasCheckoutCart(): bool
    {
        $items = session('shopping_cart', []);

        if (! is_array($items)) {
            return false;
        }

        foreach ($items as $item) {
            if (is_array($item) && filled($item['domain'] ?? null) && is_numeric($item['price'] ?? null)) {
                return true;
            }
        }

        return false;
    }

    private function shouldOpenCheckout(mixed $intended): bool
    {
        if (! is_string($intended) || $intended === '') {
            return true;
        }

        foreach ([route('customer.dashboard'), route('auth.login'), route('auth.register'), route('shopping.checkout')] as $target) {
            if ($this->samePath($intended, $target)) {
                return true;
            }
        }

        return false;
    }

    private function isSafeAppUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (! is_array($parts)) {
            return false;
        }

        if (isset($parts['host']) && $parts['host'] !== request()->getHost()) {
            return false;
        }

        return str_starts_with($parts['path'] ?? '/', '/');
    }

    private function samePath(string $url, string $target): bool
    {
        $left = rtrim((string) (parse_url($url, PHP_URL_PATH) ?: ''), '/');
        $right = rtrim((string) (parse_url($target, PHP_URL_PATH) ?: ''), '/');

        return $left === $right;
    }
}
