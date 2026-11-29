@props(['nombre' => ''])

{{-- Generic avatar for a teacher without a portrait: a neutral silhouette on
     a soft navy field. Decorative: the name is written next to it. --}}
<div {{ $attributes->class(['avatar-docente flex h-full w-full items-end justify-center overflow-hidden bg-navy-100']) }}
     role="img" aria-label="Sin fotografía de {{ $nombre }}">
    <svg class="h-[82%] w-[82%] text-navy-300" viewBox="0 0 64 64" fill="currentColor" aria-hidden="true">
        <circle cx="32" cy="22" r="12"/>
        <path d="M8 64c0-14 10.7-24 24-24s24 10 24 24z"/>
    </svg>
</div>
