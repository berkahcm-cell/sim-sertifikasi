@php
    $disabled = $disabled ?? false;
    $permissionNames = $permissionNames ?? [];
    $selectedCount = count($permissionNames);
@endphp

<div class="d-flex flex-wrap gap-2 mb-3">
    @unless ($disabled)
        <button type="button" class="btn btn-sm btn-outline-primary" data-permission-toggle="all">
            <i class="bi bi-check2-all me-1"></i> Pilih semua
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-permission-toggle="none">
            <i class="bi bi-x-circle me-1"></i> Kosongkan
        </button>
    @endunless
    <span class="badge text-bg-light align-self-center fw-normal">
        <span data-permission-count>{{ $selectedCount }}</span> permission dipilih
    </span>
</div>

<div class="row g-3">
    @foreach ($groupedPermissions as $module => $group)
        <div class="col-md-6">
            <div class="border rounded-3 h-100" data-permission-group="{{ $module }}">
                <div class="d-flex align-items-center justify-content-between border-bottom px-3 py-2 bg-light-subtle">
                    <div class="fw-semibold">{{ $group['label'] }}</div>
                    @unless ($disabled)
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch"
                                   id="group-{{ $module }}" data-permission-group-toggle>
                            <label class="form-check-label small" for="group-{{ $module }}">Pilih modul</label>
                        </div>
                    @endunless
                </div>
                <div class="p-3">
                    @foreach ($group['permissions'] as $permission)
                        <div class="form-check py-1">
                            <input class="form-check-input" type="checkbox"
                                   id="permission-{{ str_replace('.', '-', $permission['name']) }}"
                                   name="permissions[]"
                                   value="{{ $permission['name'] }}"
                                   data-permission-checkbox
                                   @checked(in_array($permission['name'], $permissionNames, true))
                                   @disabled($disabled)>
                            <label class="form-check-label small" for="permission-{{ str_replace('.', '-', $permission['name']) }}">
                                {{ $permission['label'] }}
                                <code class="ms-1 text-muted">{{ $permission['name'] }}</code>
                            </label>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
</div>

@push('scripts')
    <script>
        (function () {
            const checkboxes = Array.from(document.querySelectorAll('[data-permission-checkbox]'));
            const counter = document.querySelector('[data-permission-count]');
            if (!checkboxes.length) return;

            function updateCount() {
                if (counter) counter.textContent = checkboxes.filter((box) => box.checked).length;
            }

            checkboxes.forEach(function (box) {
                box.addEventListener('change', function () {
                    const group = box.closest('[data-permission-group]');
                    const groupToggle = group?.querySelector('[data-permission-group-toggle]');
                    if (groupToggle) {
                        const boxes = Array.from(group.querySelectorAll('[data-permission-checkbox]'));
                        groupToggle.checked = boxes.every((item) => item.checked);
                        groupToggle.indeterminate = !groupToggle.checked && boxes.some((item) => item.checked);
                        groupToggle.disabled = boxes.every((item) => item.disabled);
                    }
                    updateCount();
                });
            });

            document.querySelectorAll('[data-permission-group-toggle]').forEach(function (toggle) {
                const group = toggle.closest('[data-permission-group]');
                const boxes = Array.from(group.querySelectorAll('[data-permission-checkbox]'));
                toggle.checked = boxes.every((box) => box.checked);
                toggle.indeterminate = !toggle.checked && boxes.some((box) => box.checked);

                toggle.addEventListener('change', function () {
                    boxes.forEach((box) => { box.checked = toggle.checked; });
                    updateCount();
                });
            });

            document.querySelectorAll('[data-permission-toggle]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const select = button.dataset.permissionToggle === 'all';
                    checkboxes.forEach((box) => { box.checked = select; });
                    document.querySelectorAll('[data-permission-group-toggle]').forEach(function (toggle) {
                        toggle.checked = select;
                        toggle.indeterminate = false;
                    });
                    updateCount();
                });
            });

            updateCount();
        })();
    </script>
@endpush
