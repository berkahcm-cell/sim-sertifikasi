<?php

namespace App\Modules\PartnerManagement\Http\Controllers;

use App\Models\User;
use App\Modules\PartnerManagement\Http\Requests\StoreMitraAdminUserRequest;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\PartnerManagement\Services\MitraManagementService;
use App\Modules\UserManagement\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class MitraAdminUserController extends Controller
{
    public function __construct(
        private readonly MitraManagementService $mitras,
        private readonly UserManagementService $users,
    ) {}

    public function index(Mitra $mitra): View
    {
        Gate::authorize('manageAdminUsers', $mitra);

        return view('mitras.admin-users', [
            'mitra' => $mitra,
            'adminUsers' => $mitra->adminUsers()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreMitraAdminUserRequest $request, Mitra $mitra): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $result = $this->mitras->provisionAdminUser($mitra, $request->validated(), $actor, $request);

        $message = "Akun Admin Mitra {$result['user']->name} berhasil dibuat.";
        $message .= $result['reset_link_sent']
            ? ' Tautan aktivasi/reset password telah dikirim ke email.'
            : ' Tautan reset password belum terkirim; gunakan tombol kirim ulang setelah konfigurasi email tersedia.';

        return redirect()->route('mitras.admin-users.index', $mitra)->with('success', $message);
    }

    public function sendReset(Request $request, Mitra $mitra, int $user): RedirectResponse
    {
        Gate::authorize('manageAdminUsers', $mitra);

        $target = $this->resolveAdminUser($mitra, $user);
        $status = Password::sendResetLink(['email' => $target->email]);

        return back()->with(
            $status === Password::RESET_LINK_SENT ? 'success' : 'warning',
            $status === Password::RESET_LINK_SENT
                ? 'Tautan reset password telah dikirim.'
                : 'Tautan reset password tidak dapat dikirim. Periksa konfigurasi email.',
        );
    }

    public function updateStatus(Request $request, Mitra $mitra, int $user): RedirectResponse
    {
        Gate::authorize('manageAdminUsers', $mitra);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $target = $this->resolveAdminUser($mitra, $user);

        /** @var User $actor */
        $actor = $request->user();

        $this->users->setActive($target, (bool) $validated['is_active'], $actor, $request);

        return back()->with(
            'success',
            $validated['is_active'] ? 'Akun Admin Mitra berhasil diaktifkan.' : 'Akun Admin Mitra berhasil dinonaktifkan.',
        );
    }

    private function resolveAdminUser(Mitra $mitra, int $userId): User
    {
        return $mitra->adminUsers()->whereKey($userId)->firstOrFail();
    }
}
