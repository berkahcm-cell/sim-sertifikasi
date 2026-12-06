<?php

namespace App\Modules\UserManagement\Http\Controllers\Auth;

use App\Enums\LoginStatus;
use App\Models\User;
use App\Modules\UserManagement\Http\Requests\Auth\LoginRequest;
use App\Modules\UserManagement\Services\LoginHistoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private readonly LoginHistoryService $loginHistory,
    ) {}

    public function show(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        try {
            $user = $request->authenticate();
        } catch (ValidationException $exception) {
            $attempted = User::query()
                ->where('email', (string) $request->input('login'))
                ->orWhere('username', (string) $request->input('login'))
                ->first();

            $status = $attempted && ! $attempted->is_active
                ? LoginStatus::Inactive
                : LoginStatus::Failed;

            $this->loginHistory->record(
                $attempted,
                (string) $request->input('login'),
                $status,
                $request,
            );

            throw $exception;
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        $this->loginHistory->record($user, $user->email, LoginStatus::Success, $request);

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Selamat datang, '.$user->name.'.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar dari sistem.');
    }
}
