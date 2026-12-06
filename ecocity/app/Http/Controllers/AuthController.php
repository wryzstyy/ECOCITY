<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $this->authService->register($request->validated(), $request);

        return redirect()
            ->intended('/teams')
            ->with('success', 'Добро пожаловать в EcoCity! Ваша учётная запись успешно создана.');
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        try {
            $user = $this->authService->attemptLogin(
                email: $request->string('email')->toString(),
                password: $request->string('password')->toString(),
                remember: $request->boolean('remember'),
                request: $request,
            );
        } catch (DomainException $e) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([$e->field ?? 'email' => $e->getMessage()]);
        }

        if ($user->must_change_password) {
            return redirect()
                ->route('profile.password')
                ->with('warning', 'При первом входе необходимо сменить временный пароль.');
        }

        return redirect()
            ->intended($user->isAdmin() ? '/events' : '/teams')
            ->with('success', 'Вы успешно вошли в систему.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->authService->logout($request);

        return redirect('/')
            ->with('success', 'Вы вышли из учётной записи.');
    }
}
