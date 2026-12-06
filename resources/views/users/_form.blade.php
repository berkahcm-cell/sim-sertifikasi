@php
    $editing = isset($user) && $user;
    $selectedRole = old('role', $editing ? $user->preferredRole()?->value : '');
    $selectedMitra = old('mitra_id', $editing ? $user->mitra_id : '');
    $selectedTuk = old('tuk_id', $editing ? $user->tuk_id : '');
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label for="name" class="form-label fw-semibold">Nama lengkap <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
               value="{{ old('name', $editing ? $user->name : '') }}" required maxlength="150">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
               value="{{ old('email', $editing ? $user->email : '') }}" required maxlength="150">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="username" class="form-label fw-semibold">Username</label>
        <input type="text" class="form-control @error('username') is-invalid @enderror" id="username" name="username"
               value="{{ old('username', $editing ? $user->username : '') }}" maxlength="50" autocomplete="off">
        @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Opsional. Huruf, angka, garis bawah, dan tanda hubung.</div>
    </div>

    <div class="col-md-6">
        <label for="phone" class="form-label fw-semibold">Nomor telepon</label>
        <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone"
               value="{{ old('phone', $editing ? $user->phone : '') }}" maxlength="30">
        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="role" class="form-label fw-semibold">Role <span class="text-danger">*</span></label>
        <select class="form-select @error('role') is-invalid @enderror" id="role" name="role" required data-role-select>
            <option value="">Pilih role</option>
            @foreach ($roles as $role)
                @continue ($role === \App\Enums\UserRole::Superadmin && ! auth()->user()?->isSuperadmin())
                <option value="{{ $role->value }}" data-requires-mitra="{{ $role->requiresMitra() ? '1' : '0' }}"
                        data-requires-tuk="{{ $role->requiresTuk() ? '1' : '0' }}"
                        @selected($selectedRole === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </select>
        @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="mitra_id" class="form-label fw-semibold">Mitra</label>
        <select class="form-select @error('mitra_id') is-invalid @enderror" id="mitra_id" name="mitra_id" data-mitra-select>
            <option value="">Tidak terkait mitra</option>
            @foreach ($mitras as $mitra)
                <option value="{{ $mitra->id }}" @selected((string) $selectedMitra === (string) $mitra->id)>
                    {{ $mitra->code ? $mitra->code.' — ' : '' }}{{ $mitra->name }}
                </option>
            @endforeach
        </select>
        @error('mitra_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="tuk_id" class="form-label fw-semibold">TUK</label>
        <select class="form-select @error('tuk_id') is-invalid @enderror" id="tuk_id" name="tuk_id" data-tuk-select>
            <option value="">Tidak terkait TUK</option>
            @foreach ($tuks as $tuk)
                <option value="{{ $tuk->id }}" data-mitra-id="{{ $tuk->mitra_id }}"
                        @selected((string) $selectedTuk === (string) $tuk->id)>
                    {{ $tuk->code ? $tuk->code.' — ' : '' }}{{ $tuk->name }}
                </option>
            @endforeach
        </select>
        @error('tuk_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="password" class="form-label fw-semibold">
            Password {{ $editing ? '' : '*' }}
        </label>
        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password"
               @required(! $editing) autocomplete="new-password">
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">
            {{ $editing ? 'Kosongkan jika tidak ingin mengubah password.' : 'Minimal 8 karakter, kombinasikan huruf besar, kecil, dan angka.' }}
        </div>
    </div>

    <div class="col-md-6">
        <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi password</label>
        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
    </div>

    @unless ($editing)
        <div class="col-12">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                       @checked(old('is_active', true))>
                <label class="form-check-label" for="is_active">Akun aktif dan dapat masuk</label>
            </div>
        </div>
    @endunless
</div>

@push('scripts')
    <script>
        (function () {
            const roleSelect = document.querySelector('[data-role-select]');
            const mitraSelect = document.querySelector('[data-mitra-select]');
            const tukSelect = document.querySelector('[data-tuk-select]');
            if (!roleSelect || !mitraSelect || !tukSelect) return;

            function filterTuks() {
                const mitraId = mitraSelect.value;
                Array.from(tukSelect.options).forEach(function (option, index) {
                    if (index === 0) return;
                    const optionMitra = option.dataset.mitraId || '';
                    option.hidden = mitraId !== '' && optionMitra !== '' && optionMitra !== mitraId;
                });
            }

            function syncRequirements() {
                const option = roleSelect.options[roleSelect.selectedIndex];
                const requiresMitra = option?.dataset.requiresMitra === '1';
                const requiresTuk = option?.dataset.requiresTuk === '1';
                mitraSelect.required = requiresMitra;
                tukSelect.required = requiresTuk;
            }

            roleSelect.addEventListener('change', syncRequirements);
            mitraSelect.addEventListener('change', filterTuks);
            syncRequirements();
            filterTuks();
        })();
    </script>
@endpush
