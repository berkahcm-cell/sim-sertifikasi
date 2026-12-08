@if (! empty($progress))
    <div class="row g-3 mb-3">
        <div class="col-12 col-xl-5">
            <x-dashboard.progress-timeline
                :title="$progress['title']"
                :subtitle="$progress['subtitle'] ?? null"
                :steps="$progress['steps']"
            />
        </div>
        <div class="col-12 col-xl-7">
            @include('dashboards._tables', ['tables' => array_slice($tables ?? [], 0, 2)])
        </div>
    </div>

    @include('dashboards._tables', ['tables' => array_slice($tables ?? [], 2)])
@endif
