<?php

namespace App\Modules\WhatsAppNotification\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\UserManagement\Services\AuditLogService;
use App\Modules\WhatsAppNotification\Models\WhatsAppNotificationLog;
use App\Modules\WhatsAppNotification\Services\PhoneNumberService;
use App\Modules\WhatsAppNotification\Services\WhatsAppAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class SenderSettingController extends Controller
{
    public function edit(Request $request, WhatsAppAccessService $access): View
    {
        Gate::authorize('manageSender', WhatsAppNotificationLog::class);

        $user = $request->user();

        return view('whatsapp.sender.edit', [
            'profile' => $access->senderProfile($user),
            'adminSenders' => $this->adminSenderProfiles($user, $access),
            'user' => $user,
        ]);
    }

    public function update(
        Request $request,
        WhatsAppAccessService $access,
        PhoneNumberService $phones,
        AuditLogService $audit,
    ): RedirectResponse {
        Gate::authorize('manageSender', WhatsAppNotificationLog::class);

        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
        ]);

        $normalized = $phones->normalize($data['phone']);

        if ($normalized === null) {
            throw ValidationException::withMessages([
                'phone' => 'Nomor WhatsApp tidak valid. Gunakan format nomor Indonesia (08xx / +628xx) atau E.164 dengan panjang yang benar.',
            ]);
        }

        /** @var User $user */
        $user = $request->user();
        $profile = $access->senderProfile($user);

        if ($profile['role'] === UserRole::Asesor->value) {
            $assessor = $user->assessor;

            if (! $assessor) {
                throw ValidationException::withMessages([
                    'phone' => 'Akun Asesor belum memiliki profil Asesor yang tertaut. Nomor pengirim Asesor hanya diambil dari profil Asesor di database.',
                ]);
            }

            $oldPhone = $assessor->phone;
            $assessor->forceFill(['phone' => $normalized])->save();

            $audit->record(
                $user,
                'whatsapp.sender_phone.update',
                $assessor,
                ['phone_masked' => $this->maskPhone($oldPhone)],
                ['phone_masked' => $this->maskPhone($normalized), 'source' => 'assessors.phone'],
                'Nomor pengirim WhatsApp Asesor diperbarui pada profil Asesor.',
                $request,
            );
        } else {
            $oldPhone = $user->phone;
            $user->forceFill(['phone' => $normalized])->save();

            $audit->record(
                $user,
                'whatsapp.sender_phone.update',
                $user,
                ['phone_masked' => $this->maskPhone($oldPhone)],
                ['phone_masked' => $this->maskPhone($normalized), 'source' => 'users.phone'],
                'Nomor pengirim WhatsApp pengguna diperbarui pada profil akun.',
                $request,
            );
        }

        return redirect()
            ->route('whatsapp.sender.edit')
            ->with('success', 'Nomor pengirim WhatsApp berhasil diperbarui.');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function adminSenderProfiles(User $actor, WhatsAppAccessService $access): array
    {
        if (! $actor->hasAnyRole([UserRole::AdminLsp->value, UserRole::Superadmin->value])) {
            return [];
        }

        return User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('name', [
                UserRole::AdminLsp->value,
                UserRole::Superadmin->value,
            ]))
            ->orderBy('name')
            ->get()
            ->map(fn (User $user): array => $access->senderProfile($user))
            ->values()
            ->all();
    }

    private function maskPhone(?string $phone): ?string
    {
        if (blank($phone)) {
            return null;
        }

        $value = (string) $phone;

        if (strlen($value) <= 6) {
            return str_repeat('*', strlen($value));
        }

        return substr($value, 0, 4).str_repeat('*', max(0, strlen($value) - 8)).substr($value, -4);
    }
}
