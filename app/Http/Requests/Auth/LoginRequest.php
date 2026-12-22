<?php

namespace App\Http\Requests\Auth;

use App\Models\LoginEvent;
use App\Notifications\ExtranetNotification;
use App\Notifications\LoginLockoutNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        // No "remember me": the extranet runs on shared front-desk computers and
        // must honour the inactivity logout (LogoutIdleUsers).
        if (! Auth::attempt($this->only('email', 'password'))) {
            RateLimiter::hit($this->throttleKey());
            LoginEvent::record(LoginEvent::FAILED, $this, email: $this->string('email')->lower()->value());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        $user = Auth::user();

        if ($user->isDeactivated() || $user->isPendingInvitation()) {
            Auth::logout();
            LoginEvent::record(LoginEvent::REFUSED, $this, $user);

            throw ValidationException::withMessages([
                'email' => $user->isPendingInvitation()
                    ? 'Activez d\'abord votre compte avec le lien d\'invitation reçu.'
                    : 'Ce compte a été désactivé. Contactez le gérant.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        Auth::user()->forceFill(['last_login_at' => now()])->saveQuietly();
        LoginEvent::record(LoginEvent::LOGIN, $this, $user);
    }

    /**
     * Warn the managers once per IP and per 15 minutes (not per email, which an attacker can rotate).
     * Whatever happens here, the login page must keep answering normally.
     */
    private function warnManagersOfLockout(string $email): void
    {
        try {
            if (Cache::add('lockout-notified-ip:'.($this->ip() ?? 'unknown'), true, now()->addMinutes(15))) {
                ExtranetNotification::dispatchToTeam(fn () => new LoginLockoutNotification($email, $this->ip()), managersOnly: true);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Lockout notification failed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));
        $email = $this->string('email')->lower()->value();
        LoginEvent::record(LoginEvent::LOCKOUT, $this, email: $email);

        $this->warnManagersOfLockout($email);

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
