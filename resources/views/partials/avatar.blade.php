@php
    $name = $name ?? 'User';
    $imageUrl = $imageUrl ?? null;
    $wrapperClass = $wrapperClass ?? '';
    $imageClass = $imageClass ?? '';
    $fallbackClass = $fallbackClass ?? '';
    $initial = strtoupper(mb_substr(trim($name), 0, 1));
@endphp

<div class="{{ trim($wrapperClass) }}" data-avatar-shell>
    @if($imageUrl)
        <img
            src="{{ $imageUrl }}"
            alt="{{ $name }}"
            class="{{ trim($imageClass) }}"
            data-avatar-image
            onerror="this.classList.add('d-none'); this.closest('[data-avatar-shell]')?.querySelector('[data-avatar-fallback]')?.classList.remove('d-none');"
        >
    @endif

    <span class="{{ trim($fallbackClass . ($imageUrl ? ' d-none' : '')) }}" data-avatar-fallback>
        {{ $initial }}
    </span>
</div>
