@props([
    'user',
    'size' => '2.25rem',
])

@php
    $photoUrl = null;

    if ($user->photo_path) {
        $photoUrl = auth()->id() === $user->getKey()
            ? route('profile.photo')
            : route('users.photo', $user);
    }

    $role = $user->preferredRole();
@endphp

@if ($photoUrl)
    <img src="{{ $photoUrl }}" alt="Foto {{ $user->name }}" class="rounded-circle object-fit-cover border"
         style="width: {{ $size }}; height: {{ $size }};">
@else
    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary fw-semibold"
          style="width: {{ $size }}; height: {{ $size }};" aria-hidden="true">
        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
    </span>
@endif
