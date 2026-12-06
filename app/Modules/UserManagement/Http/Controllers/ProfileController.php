<?php

namespace App\Modules\UserManagement\Http\Controllers;

use App\Models\User;
use App\Modules\UserManagement\Http\Requests\UpdatePasswordRequest;
use App\Modules\UserManagement\Http\Requests\UpdateProfileRequest;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('profile.show', [
            'user' => $user->loadMissing(['mitra', 'tuk', 'roles']),
        ]);
    }

    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user->loadMissing(['mitra', 'tuk', 'roles']),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($user, $data, $request): void {
            $oldValues = [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'photo_path' => $user->photo_path,
            ];

            $user->name = $data['name'];
            $user->phone = $data['phone'] ?? null;

            if ($user->email !== $data['email']) {
                $user->email = $data['email'];
                $user->email_verified_at = null;
            }

            if ($request->boolean('remove_photo') && $user->photo_path) {
                Storage::disk('local')->delete($user->photo_path);
                $user->photo_path = null;
            }

            if ($request->hasFile('photo')) {
                if ($user->photo_path) {
                    Storage::disk('local')->delete($user->photo_path);
                }

                $user->photo_path = $request->file('photo')->store('profile-photos/'.$user->getKey(), 'local');
            }

            $user->save();

            $this->audit->record(
                $user,
                'profile.updated',
                $user,
                $oldValues,
                [
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'photo_path' => $user->photo_path,
                ],
                'Profil pengguna diperbarui.',
                $request,
            );
        });

        return redirect()->route('profile.show')->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->forceFill([
            'password' => Hash::make($request->validated('password')),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        $this->audit->record(
            $user,
            'profile.password_updated',
            $user,
            null,
            null,
            'Password pengguna diperbarui.',
            $request,
        );

        return redirect()->route('profile.show')->with('success', 'Password berhasil diperbarui.');
    }

    public function photo(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if(blank($user->photo_path), 404);

        $disk = Storage::disk('local');

        abort_unless($disk->exists($user->photo_path), 404);

        return $disk->response($user->photo_path, null, [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
