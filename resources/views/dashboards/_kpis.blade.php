@if (! empty($kpis))
    <div class="row g-3 mb-3">
        @foreach ($kpis as $kpi)
            <div class="col-12 col-sm-6 col-xl-4 col-xxl-3">
                <x-dashboard.kpi-card
                    :label="$kpi['label']"
                    :value="$kpi['value']"
                    :icon="$kpi['icon']"
                    :variant="$kpi['variant']"
                    :hint="$kpi['hint'] ?? null"
                />
            </div>
        @endforeach
    </div>
@endif
