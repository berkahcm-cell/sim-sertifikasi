@php
    $current = $fee ?? null;
@endphp

<div class="card sim-card">
    <div class="card-body">
        <form method="POST" action="{{ $action }}" class="row g-3">
            @csrf
            @if (($method ?? 'POST') !== 'POST')
                @method($method)
            @endif

            <div class="col-md-6">
                <label class="form-label fw-semibold">Skema <span class="text-danger">*</span></label>
                <select name="scheme_id" class="form-select @error('scheme_id') is-invalid @enderror" required>
                    <option value="">Pilih skema</option>
                    @foreach ($schemes as $scheme)
                        <option value="{{ $scheme->id }}" @selected((string) old('scheme_id', $current?->scheme_id ?? $selectedSchemeId) === (string) $scheme->id)>
                            {{ $scheme->name }} ({{ $scheme->code }})
                        </option>
                    @endforeach
                </select>
                @error('scheme_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Mitra (opsional)</label>
                <select name="mitra_id" class="form-select @error('mitra_id') is-invalid @enderror">
                    <option value="">Global (berlaku untuk semua Mitra)</option>
                    @foreach ($mitras as $mitra)
                        <option value="{{ $mitra->id }}" @selected((string) old('mitra_id', $current?->mitra_id) === (string) $mitra->id)>{{ $mitra->name }}</option>
                    @endforeach
                </select>
                <div class="form-text">Override Mitra diprioritaskan di atas tarif global.</div>
                @error('mitra_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-7">
                <label class="form-label fw-semibold">Nama Tarif <span class="text-danger">*</span></label>
                <input type="text" name="fee_name" class="form-control @error('fee_name') is-invalid @enderror" value="{{ old('fee_name', $current?->fee_name) }}" maxlength="150" required>
                @error('fee_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-5">
                <label class="form-label fw-semibold">Nominal (IDR) <span class="text-danger">*</span></label>
                <input type="number" name="amount" step="0.01" min="0" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount', $current?->amount) }}" required>
                @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Berlaku Mulai <span class="text-danger">*</span></label>
                <input type="date" name="effective_from" class="form-control @error('effective_from') is-invalid @enderror" value="{{ old('effective_from', $current?->effective_from?->toDateString() ?? now('Asia/Jakarta')->toDateString()) }}" required>
                @error('effective_from') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold">Berlaku Sampai (opsional)</label>
                <input type="date" name="effective_until" class="form-control @error('effective_until') is-invalid @enderror" value="{{ old('effective_until', $current?->effective_until?->toDateString()) }}">
                @error('effective_until') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold">Deskripsi</label>
                <textarea name="fee_description" rows="3" class="form-control @error('fee_description') is-invalid @enderror">{{ old('fee_description', $current?->fee_description) }}</textarea>
                @error('fee_description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
                <a href="{{ route('admin.certification-fees.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
