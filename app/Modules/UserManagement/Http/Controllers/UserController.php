<?php

namespace App\Modules\UserManagement\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Http\Requests\StoreUserRequest;
use App\Modules\UserManagement\Http\Requests\UpdateUserRequest;
use App\Modules\UserManagement\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $users,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'role' => ['nullable', Rule::in(UserRole::values())],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'mitra_id' => ['nullable', 'integer'],
            'sort' => ['nullable', Rule::in(['name', 'email', 'is_active', 'last_login_at', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $sort = $filters['sort'] ?? 'name';
        $direction = $filters['direction'] ?? 'asc';

        $users = User::query()
            ->with(['roles', 'mitra', 'tuk'])
            ->search($filters['search'] ?? null)
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->role($role))
            ->when(($filters['status'] ?? null) === 'active', fn ($query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($filters['mitra_id'] ?? null, fn ($query, $mitra) => $query->where('mitra_id', $mitra))
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'filters' => $filters,
            'roles' => UserRole::options(),
            'mitras' => Mitra::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        return view('users.create', $this->formData());
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $user = $this->users->create($request->validated(), $actor, $request);

        return redirect()->route('users.show', $user)
            ->with('success', 'Pengguna berhasil dibuat.');
    }

    public function show(Request $request, User $user): View
    {
        Gate::authorize('view', $user);

        return view('users.show', [
            'user' => $user->load(['roles', 'mitra', 'tuk', 'assessor', 'applicant']),
            'loginLogs' => $user->loginLogs()->latest('created_at')->limit(10)->get(),
            'actor' => $request->user(),
            'activeSuperadmins' => $this->users->activeSuperadminCount(),
        ]);
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('users.edit', array_merge(
            $this->formData(),
            ['user' => $user->load(['roles', 'mitra', 'tuk'])],
        ));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $this->users->update($user, $request->validated(), $actor, $request);

        return redirect()->route('users.show', $user)
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function photo(Request $request, User $user): StreamedResponse
    {
        Gate::authorize('view', $user);

        abort_if(blank($user->photo_path), 404);

        $disk = Storage::disk('local');

        abort_unless($disk->exists($user->photo_path), 404);

        return $disk->response($user->photo_path, null, [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('updateStatus', $user);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $this->users->setActive($user, (bool) $validated['is_active'], $actor, $request);

        return back()->with(
            'success',
            $validated['is_active'] ? 'Akun berhasil diaktifkan.' : 'Akun berhasil dinonaktifkan.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'roles' => UserRole::cases(),
            'mitras' => Mitra::query()->orderBy('name')->get(['id', 'name', 'code']),
            'tuks' => Tuk::query()->orderBy('name')->get(['id', 'name', 'code', 'mitra_id']),
        ];
    }
}
