<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\DomainException;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array{name: string, email: string, phone: string, password: string}  $data
     */
    public function register(array $data, Request $request): User
    {
        $email = mb_strtolower(trim($data['email']), 'UTF-8');
        $phone = PhoneNormalizer::normalize($data['phone']);

        $user = new User([
            'name' => trim(preg_replace('/\s+/u', ' ', $data['name']) ?? $data['name']),
            'email' => $email,
            'phone' => (string) $phone,
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
        ]);
        $user->role = UserRole::User;
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        $this->auditService->log(
            action: 'auth.register',
            actor: $user,
            subject: $user,
            newValues: ['email' => $user->email, 'name' => $user->name],
            ipAddress: $request->ip(),
        );

        return $user;
    }

    public function attemptLogin(string $email, string $password, bool $remember, Request $request): User
    {
        $normalizedEmail = mb_strtolower(trim($email), 'UTF-8');
        $throttleKey = $this->throttleKey($normalizedEmail, (string) $request->ip());
        $maxAttempts = (int) config('ecocity.login_max_attempts', 5);

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = max(1, RateLimiter::availableIn($throttleKey));
            $this->auditService->log(
                action: 'auth.login_throttled',
                subject: 'User',
                newValues: ['email' => $normalizedEmail],
                ipAddress: $request->ip(),
            );

            throw new DomainException(
                __('ecocity.messages.login_throttled', ['seconds' => $seconds]),
                field: 'email',
                statusCode: 429,
            );
        }

        $user = User::query()->where('email', $normalizedEmail)->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            $this->auditService->log(
                action: 'auth.login_failed',
                actor: $user,
                subject: $user ?? 'User',
                newValues: ['email' => $normalizedEmail],
                ipAddress: $request->ip(),
            );

            throw new DomainException(
                __('ecocity.messages.invalid_credentials'),
                field: 'email',
            );
        }

        if ($user->is_blocked) {
            $this->auditService->log(
                action: 'auth.login_blocked',
                actor: $user,
                subject: $user,
                newValues: ['email' => $normalizedEmail],
                ipAddress: $request->ip(),
            );

            throw new DomainException(
                __('ecocity.messages.user_blocked'),
                field: 'email',
            );
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $remember);
        $request->session()->regenerate();

        $this->auditService->log(
            action: 'auth.login',
            actor: $user,
            subject: $user,
            newValues: ['email' => $user->email],
            ipAddress: $request->ip(),
        );

        return $user;
    }

    public function logout(Request $request): void
    {
        $user = $request->user();

        if ($user !== null) {
            $this->auditService->log(
                action: 'auth.logout',
                actor: $user,
                subject: $user,
                ipAddress: $request->ip(),
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    private function throttleKey(string $email, string $ip): string
    {
        return 'login:'.sha1($email.'|'.$ip);
    }
}
