<div {{ $attributes->merge(['class' => 'app-content']) }}>
    <div class="container-fluid py-3">
        <x-flash />
        {{ $slot }}
    </div>
</div>
