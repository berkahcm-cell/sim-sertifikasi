@if (! empty($tables))
    <div class="row g-3 mb-3">
        @foreach ($tables as $table)
            <div class="col-12 col-xl-6">
                <x-dashboard.data-table
                    :title="$table['title']"
                    :subtitle="$table['subtitle'] ?? null"
                    :columns="$table['columns']"
                    :rows="$table['rows']"
                    :empty="$table['empty']"
                    :empty-message="$table['empty_message']"
                />
            </div>
        @endforeach
    </div>
@endif
