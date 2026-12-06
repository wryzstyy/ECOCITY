<?php

namespace App\Services;

use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ProfileService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array{name: string, email: string, phone: string}  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        $old = [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
        ];

        $user->fill([
            'name' => trim(preg_replace('/\s+/u', ' ', $data['name']) ?? $data['name']),
            'email' => mb_strtolower(trim($data['email']), 'UTF-8'),
            'phone' => (string) PhoneNormalizer::normalize($data['phone']),
        ]);
        $user->save();

        $this->auditService->log(
            action: 'profile.updated',
            actor: $user,
            subject: $user,
            oldValues: $old,
            newValues: [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ],
        );

        return $user;
    }

    public function updatePassword(User $user, string $newPassword, Request $request): void
    {
        $user->password = Hash::make($newPassword);
        $user->must_change_password = false;
        $user->save();

        // Завершаем все остальные сессии пользователя
        $currentSessionId = $request->session()->getId();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        }

        Auth::logoutOtherDevices($newPassword);

        $this->auditService->log(
            action: 'profile.password_changed',
            actor: $user,
            subject: $user,
            ipAddress: $request->ip(),
        );
    }
}
