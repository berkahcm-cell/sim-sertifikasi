@php
/** @var array<int, \App\Modules\PhysicalCertificationAdministration\Support\DocumentType> $types */
$user = auth()->user();
$canCreate = $user?->can('physical-admin.documents.create');
@endphp
<div class="table-responsive">
    <table class="table table-sm align-middle">
        <thead class="table-light">
            <tr>
                <th>Jenis Dokumen</th>
                <th>Status</th>
                <th>Nomor</th>
                <th>Versi</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($types as $docType)
                @php
                    /** @var \App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentRecord|null $record */
                    $record = $documents->get($docType->value);
                @endphp
                <tr>
                    <td>{{ $docType->label() }}</td>
                    <td>
                        @if ($record)
                            <span class="badge text-bg-{{ $record->statusEnum()?->badgeClass() ?? 'secondary' }}">{{ $record->statusLabel() }}</span>
                        @else
                            <span class="badge text-bg-light border">Belum dibuat</span>
                        @endif
                    </td>
                    <td class="small">{{ $record?->document_number ?? '-' }}</td>
                    <td class="small">{{ $record?->version ?? '-' }}</td>
                    <td>
                        @if ($record)
                            <a href="{{ route('admin.physical-admin.documents.show', $record->id) }}" class="btn btn-outline-primary btn-sm">Kelola</a>
                        @elseif ($canCreate)
                            <form method="POST" action="{{ route('admin.physical-admin.documents.create', $activity->id) }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="document_type" value="{{ $docType->value }}">
                                <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-plus-lg me-1"></i> Buat Draft</button>
                            </form>
                        @else
                            <span class="text-muted small">Tidak tersedia</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
