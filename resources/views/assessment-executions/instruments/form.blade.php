@extends('layouts.app')

@section('title', $instrument->exists ? 'Ubah Instrumen' : 'Instrumen Baru')

@section('page-header')
    <x-page-header :title="$instrument->exists ? 'Ubah Instrumen' : 'Instrumen Baru'" subtitle="Struktur instrumen akan dibekukan sebagai snapshot saat digunakan dalam pelaksanaan asesmen.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Instrumen Asesmen', 'url' => route('assessment-instruments.index')],
                ['label' => $instrument->exists ? $instrument->code : 'Baru'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger">
            <div class="fw-semibold mb-1">Periksa kembali data instrumen:</div>
            <ul class="mb-0 small">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @php($sections = old('sections', $instrument->exists ? $instrument->sections->map(fn ($s) => [
        'title' => $s->title,
        'description' => $s->description,
        'is_required' => $s->is_required,
        'items' => $s->items->map(fn ($i) => [
            'item_code' => $i->item_code,
            'question' => $i->question,
            'instruction' => $i->instruction,
            'response_type' => $i->response_type?->value,
            'options' => implode(', ', $i->options ?? []),
            'is_required' => $i->is_required,
            'related_competency_unit_id' => $i->related_competency_unit_id,
            'related_competency_element_id' => $i->related_competency_element_id,
            'related_performance_criteria_id' => $i->related_performance_criteria_id,
        ])->all(),
    ])->all() : [['title' => 'Bagian 1', 'description' => '', 'is_required' => true, 'items' => [['item_code' => '1.1', 'question' => '', 'response_type' => 'yes_no', 'is_required' => true]]]]))

    <form method="POST" action="{{ $action }}">
        @csrf
        @if ($method !== 'POST') @method($method) @endif

        <div class="card sim-card mb-3">
            <div class="card-header">Informasi Instrumen</div>
            <div class="card-body row g-3">
                <div class="col-md-6">
                    <label class="form-label">Skema</label>
                    <select name="scheme_id" class="form-select" required>
                        <option value="">- Pilih skema -</option>
                        @foreach ($schemes as $scheme)
                            <option value="{{ $scheme->id }}" @selected(old('scheme_id', $instrument->scheme_id) == $scheme->id)>{{ $scheme->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Versi Skema (opsional)</label>
                    <select name="scheme_version_id" class="form-select">
                        <option value="">Berlaku untuk semua versi</option>
                        @foreach ($schemeVersions as $version)
                            <option value="{{ $version->id }}" @selected(old('scheme_version_id', $instrument->scheme_version_id) == $version->id)>{{ $version->version }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label">Kode</label><input name="code" class="form-control" value="{{ old('code', $instrument->code) }}" required></div>
                <div class="col-md-5"><label class="form-label">Judul</label><input name="title" class="form-control" value="{{ old('title', $instrument->title) }}" required></div>
                <div class="col-md-2">
                    <label class="form-label">Versi</label>
                    <input name="version" class="form-control" value="{{ old('version', $instrument->version ?: '1.0') }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select" required>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $instrument->status?->value ?? 'draft') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Jenis Instrumen</label>
                    <select name="instrument_type" class="form-select" required>
                        <option value="">- Pilih jenis -</option>
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}" @selected(old('instrument_type', $instrument->instrument_type?->value ?? $instrument->type) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label">Tanggal Efektif</label><input type="date" name="effective_date" class="form-control" value="{{ old('effective_date', $instrument->effective_date?->format('Y-m-d')) }}"></div>
                <div class="col-md-3"><label class="form-label">Tanggal Berakhir</label><input type="date" name="expired_date" class="form-control" value="{{ old('expired_date', $instrument->expired_date?->format('Y-m-d')) }}"></div>
                <div class="col-md-3"><label class="form-label">Metode</label><input name="method" class="form-control" value="{{ old('method', $instrument->method) }}"></div>
                <div class="col-12"><label class="form-label">Deskripsi</label><textarea name="description" rows="2" class="form-control">{{ old('description', $instrument->description) }}</textarea></div>
                <div class="col-12"><label class="form-label">Instruksi</label><textarea name="instructions" rows="2" class="form-control">{{ old('instructions', $instrument->instructions) }}</textarea></div>
            </div>
        </div>

        <div class="card sim-card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Bagian dan Butir Instrumen</span>
                <button type="button" class="btn btn-sm btn-outline-primary" id="add-section"><i class="bi bi-plus-lg me-1"></i> Tambah Bagian</button>
            </div>
            <div class="card-body" id="sections">
                @foreach ($sections as $si => $section)
                    <div class="border rounded p-3 mb-3 section-block">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold">Bagian {{ $si + 1 }}</span>
                            <button type="button" class="btn btn-sm btn-outline-danger remove-section"><i class="bi bi-trash"></i></button>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-8"><label class="form-label small">Judul bagian</label><input name="sections[{{ $si }}][title]" class="form-control form-control-sm" value="{{ $section['title'] ?? '' }}" required></div>
                            <div class="col-md-4 d-flex align-items-end"><div class="form-check"><input type="hidden" name="sections[{{ $si }}][is_required]" value="0"><input type="checkbox" class="form-check-input" name="sections[{{ $si }}][is_required]" value="1" @checked($section['is_required'] ?? true)><label class="form-check-label small">Wajib</label></div></div>
                            <div class="col-12"><label class="form-label small">Deskripsi</label><input name="sections[{{ $si }}][description]" class="form-control form-control-sm" value="{{ $section['description'] ?? '' }}"></div>
                        </div>
                        <div class="mt-2 items">
                            @foreach (($section['items'] ?? []) as $ii => $item)
                                <div class="border-top pt-2 mt-2 item-block">
                                    <div class="row g-2">
                                        <div class="col-md-2"><label class="form-label small">Kode</label><input name="sections[{{ $si }}][items][{{ $ii }}][item_code]" class="form-control form-control-sm" value="{{ $item['item_code'] ?? '' }}" required></div>
                                        <div class="col-md-6"><label class="form-label small">Pertanyaan</label><input name="sections[{{ $si }}][items][{{ $ii }}][question]" class="form-control form-control-sm" value="{{ $item['question'] ?? '' }}" required></div>
                                        <div class="col-md-2"><label class="form-label small">Tipe Jawaban</label>
                                            <select name="sections[{{ $si }}][items][{{ $ii }}][response_type]" class="form-select form-select-sm">
                                                @foreach ($responseTypes as $value => $label)
                                                    <option value="{{ $value }}" @selected(($item['response_type'] ?? 'text') === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-2 d-flex align-items-end gap-2">
                                            <div class="form-check"><input type="hidden" name="sections[{{ $si }}][items][{{ $ii }}][is_required]" value="0"><input type="checkbox" class="form-check-input" name="sections[{{ $si }}][items][{{ $ii }}][is_required]" value="1" @checked($item['is_required'] ?? true)><label class="form-check-label small">Wajib</label></div>
                                            <button type="button" class="btn btn-sm btn-outline-danger remove-item"><i class="bi bi-x"></i></button>
                                        </div>
                                        <div class="col-md-6"><label class="form-label small">Instruksi</label><input name="sections[{{ $si }}][items][{{ $ii }}][instruction]" class="form-control form-control-sm" value="{{ $item['instruction'] ?? '' }}"></div>
                                        <div class="col-md-6"><label class="form-label small">Opsi (pisahkan koma)</label><input name="sections[{{ $si }}][items][{{ $ii }}][options]" class="form-control form-control-sm" value="{{ is_array($item['options'] ?? null) ? implode(', ', $item['options']) : ($item['options'] ?? '') }}"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary mt-2 add-item"><i class="bi bi-plus"></i> Butir</button>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('assessment-instruments.index') }}" class="btn btn-outline-secondary">Batal</a>
            <button class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Instrumen</button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (function () {
        const wrap = document.getElementById('sections');
        let sectionIndex = {{ count($sections) }};
        document.getElementById('add-section').addEventListener('click', function () {
            const tpl = document.createElement('div');
            tpl.className = 'border rounded p-3 mb-3 section-block';
            tpl.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2"><span class="fw-semibold">Bagian Baru</span><button type="button" class="btn btn-sm btn-outline-danger remove-section"><i class="bi bi-trash"></i></button></div>
                <div class="row g-2">
                    <div class="col-md-8"><label class="form-label small">Judul bagian</label><input name="sections[${sectionIndex}][title]" class="form-control form-control-sm" required></div>
                    <div class="col-md-4 d-flex align-items-end"><div class="form-check"><input type="hidden" name="sections[${sectionIndex}][is_required]" value="0"><input type="checkbox" class="form-check-input" name="sections[${sectionIndex}][is_required]" value="1" checked><label class="form-check-label small">Wajib</label></div></div>
                    <div class="col-12"><label class="form-label small">Deskripsi</label><input name="sections[${sectionIndex}][description]" class="form-control form-control-sm"></div>
                </div>
                <div class="items mt-2"></div>
                <button type="button" class="btn btn-sm btn-outline-secondary mt-2 add-item"><i class="bi bi-plus"></i> Butir</button>`;
            wrap.appendChild(tpl);
            sectionIndex++;
        });
        wrap.addEventListener('click', function (event) {
            if (event.target.closest('.remove-section')) { event.target.closest('.section-block').remove(); }
            if (event.target.closest('.add-item')) {
                const block = event.target.closest('.section-block');
                const items = block.querySelector('.items');
                const si = Array.from(wrap.children).indexOf(block);
                const ii = items.querySelectorAll('.item-block').length;
                const div = document.createElement('div');
                div.className = 'border-top pt-2 mt-2 item-block';
                div.innerHTML = `<div class="row g-2">
                    <div class="col-md-2"><label class="form-label small">Kode</label><input name="sections[${si}][items][${ii}][item_code]" class="form-control form-control-sm" required></div>
                    <div class="col-md-6"><label class="form-label small">Pertanyaan</label><input name="sections[${si}][items][${ii}][question]" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><label class="form-label small">Tipe Jawaban</label><select name="sections[${si}][items][${ii}][response_type]" class="form-select form-select-sm">@foreach ($responseTypes as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
                    <div class="col-md-2 d-flex align-items-end"><button type="button" class="btn btn-sm btn-outline-danger remove-item"><i class="bi bi-x"></i></button></div>
                    <div class="col-md-6"><label class="form-label small">Instruksi</label><input name="sections[${si}][items][${ii}][instruction]" class="form-control form-control-sm"></div>
                    <div class="col-md-6"><label class="form-label small">Opsi (pisahkan koma)</label><input name="sections[${si}][items][${ii}][options]" class="form-control form-control-sm"></div>
                </div>`;
                items.appendChild(div);
            }
            if (event.target.closest('.remove-item')) { event.target.closest('.item-block').remove(); }
        });
    })();
</script>
@endpush
