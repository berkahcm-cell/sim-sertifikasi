<?php

namespace App\Modules\UserManagement\Http\Controllers\Auth;

use App\Modules\UserManagement\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public function show(): View
    {
        return view('auth.forgot-password');
    }

    public function send(ForgotPasswordRequest $request): RedirectResponse
    {
        Password::sendResetLink($request->only('email'));

        // Always return the same message so account existence is not exposed.
        return back()->with(
            'status',
            'Jika email terdaftar, kami telah mengirim tautan reset password. Silakan periksa kotak masuk Anda.',
        );
    }
}
