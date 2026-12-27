<?php

namespace App\Modules\UserManagement\Http\Controllers\Auth;

use App\Modules\UserManagement\Http\Requests\ActivateAccountRequest;
use App\Modules\UserManagement\Services\AccountInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccountActivationController extends Controller
{
    public function __construct(
        private readonly AccountInvitationService $invitations,
    ) {}

    public function show(string $token): View
    {
        return view('auth.activate-account', [
            'token' => $token,
            'invitation' => $this->invitations->findValid($token),
        ]);
    }

    public function store(ActivateAccountRequest $request, string $token): RedirectResponse
    {
        try {
            $user = $this->invitations->accept($token, (string) $request->validated('password'), $request);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()
            ->route('login')
            ->with('status', "Akun {$user->email} berhasil diaktifkan. Silakan masuk dengan password baru Anda.");
    }
}
