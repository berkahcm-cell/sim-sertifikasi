@if (! empty($activities) || ! empty($quick_actions))
    <div class="row g-3 mb-3">
        @if (! empty($activities))
            <div class="col-12 col-xl-7">
                <x-dashboard.recent-activity
                    :title="$activities['title']"
                    :items="$activities['items']"
                    :empty="$activities['empty']"
                    :empty-message="$activities['empty_message']"
                />
            </div>
        @endif

        @if (! empty($quick_actions))
            <div class="col-12 col-xl-5">
                <div class="card sim-card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Navigasi Cepat</span>
                        <i class="bi bi-lightning-charge text-muted" aria-hidden="true"></i>
                    </div>
                    <div class="card-body">
                        <div class="row g-2">
                            @foreach ($quick_actions as $action)
                                <div class="col-12 col-sm-6">
                                    <x-dashboard.quick-action
                                        :label="$action['label']"
                                        :icon="$action['icon']"
                                        :url="$action['url']"
                                        :disabled="$action['disabled']"
                                        :permission="$action['permission']"
                                    />
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endif
