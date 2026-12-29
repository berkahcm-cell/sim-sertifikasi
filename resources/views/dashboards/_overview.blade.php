@if (! empty($overview))
    @php
        $identity = app(\App\Modules\ApplicationSettings\Services\ApplicationSettingsService::class)->identity();
        $welcome = $overview['welcome'];
    @endphp

    <section class="card sim-card sim-welcome-card mb-3" aria-labelledby="dashboard-welcome-title">
        <div class="card-body">
            <div class="row align-items-center g-3">
                <div class="col-lg-8">
                    <div class="d-flex align-items-start gap-3">
                        @if (! empty($identity['logo_url']))
                            <img src="{{ $identity['logo_url'] }}" alt="Logo {{ $identity['lsp_name'] }}" class="sim-welcome-logo bg-white p-1 shadow-sm">
                        @else
                            <span class="sim-welcome-logo d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary" aria-hidden="true">
                                <i class="bi bi-patch-check-fill"></i>
                            </span>
                        @endif
                        <div class="min-w-0">
                            <div class="small fw-semibold text-sim-primary text-uppercase sim-welcome-app">{{ $identity['app_name'] }}</div>
                            <h2 class="h4 fw-bold mb-1" id="dashboard-welcome-title">
                                {{ $welcome['greeting'] }}, {{ $welcome['name'] }}
                            </h2>
                            <p class="text-muted mb-2">{{ $welcome['description'] }}</p>
                            <div class="d-flex flex-wrap align-items-center gap-2 small">
                                <span class="badge rounded-pill sim-badge-soft">{{ $welcome['role'] }}</span>
                                <span class="text-muted">
                                    <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>{{ $welcome['date'] }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="sim-welcome-search">
                        <div class="small fw-semibold mb-2">Temukan modul dengan cepat</div>
                        <x-module-search :action="$overview['module_search_url']" />
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="mb-3" aria-labelledby="dashboard-stats-title">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <h2 class="h6 fw-bold mb-0" id="dashboard-stats-title">Ringkasan Data Aktual</h2>
            <span class="small text-muted">Sesuai lingkup kewenangan akun</span>
        </div>
        <div class="row g-3">
            @foreach ($overview['stats'] as $stat)
                <div class="col-12 col-sm-6 col-xl-3">
                    <x-dashboard-stat-card
                        :label="$stat['label']"
                        :value="$stat['value']"
                        :icon="$stat['icon']"
                        :variant="$stat['variant']"
                        :hint="$stat['hint'] ?? null"
                    />
                </div>
            @endforeach
        </div>
    </section>

    <section class="mb-3" aria-labelledby="dashboard-modules-title">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <h2 class="h6 fw-bold mb-0" id="dashboard-modules-title">Modul Layanan</h2>
            <span class="small text-muted">Pilih kelompok modul untuk melihat submodul</span>
        </div>
        @if (! empty($overview['module_groups']))
            <div class="row g-3">
                @foreach ($overview['module_groups'] as $group)
                    <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                        <x-module-group-card :group="$group" />
                    </div>
                @endforeach
            </div>
        @else
            <div class="card sim-card">
                <div class="card-body">
                    <x-dashboard.empty-state icon="bi-grid" message="Belum ada modul yang dapat diakses untuk role ini." />
                </div>
            </div>
        @endif
    </section>

    <div class="row g-3 mb-3">
        <div class="col-12 col-xl-6">
            <x-certification-progress
                :title="$overview['certification_progress']['title']"
                :subtitle="$overview['certification_progress']['subtitle']"
                :steps="$overview['certification_progress']['steps']"
                :percent="$overview['certification_progress']['percent']"
                :completed-steps="$overview['certification_progress']['completed_steps']"
                :total="$overview['certification_progress']['total']"
            />
        </div>
        <div class="col-12 col-xl-6">
            <x-dashboard-activity
                :title="$activities['title'] ?? 'Aktivitas Terbaru'"
                :items="$activities['items'] ?? []"
                :empty="$activities['empty'] ?? null"
                :empty-message="$activities['empty_message'] ?? 'Belum ada aktivitas yang tercatat.'"
            />
        </div>
    </div>
@endif
