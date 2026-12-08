@if (! empty($charts))
    <div class="row g-3 mb-3">
        @foreach ($charts as $chart)
            <div class="col-12 col-lg-6">
                <x-dashboard.chart-card
                    :title="$chart['title']"
                    :subtitle="$chart['subtitle'] ?? null"
                    :type="$chart['type']"
                    :labels="$chart['labels']"
                    :datasets="$chart['datasets']"
                    :empty="$chart['empty']"
                    :empty-message="$chart['empty_message']"
                />
            </div>
        @endforeach
    </div>
@endif
