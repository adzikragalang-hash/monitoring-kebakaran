@props(['text'])

<span
    class="info-tip"
    tabindex="0"
    role="term"
    aria-label="{{ trim(strip_tags($slot)) }}. Keterangan: {{ $text }}"
    title="{{ $text }}"
>{{ $slot }}</span>
