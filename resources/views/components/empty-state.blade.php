@props([
    'title',
    'description',
    'action' => null,
    'href' => null,
    /**
     * Nivel del encabezado. Era siempre h3, y en seis páginas el estado vacío
     * es lo único que hay bajo el h1: el lector de pantalla oía «encabezado de
     * nivel 1» y acto seguido «de nivel 3», con un nivel 2 que no existe. Un
     * salto así rompe el esquema del documento (WCAG 1.3.1).
     *
     * Por defecto h2, que es lo correcto cuando el estado vacío ocupa el sitio
     * del contenido de la página. Donde vaya dentro de una sección que ya tiene
     * su h2, se le pasa nivel="3" y vuelve a colgar de ella.
     */
    'nivel' => 2,
])

<div {{ $attributes->class(['editorial-empty']) }}>
    <div class="flex max-w-3xl flex-col gap-5 sm:flex-row sm:items-start">
        <div class="editorial-empty-icon" aria-hidden="true">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <path d="M7 3.75h7.5L19 8.25v12H7z"/><path d="M14.5 3.75v4.5H19M10 13h6m-6 3h6"/>
            </svg>
        </div>
        <div class="min-w-0 grow">
            <h{{ $nivel }} class="text-xl font-semibold text-navy-900">{{ $title }}</h{{ $nivel }}>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-stone-600">{{ $description }}</p>
            @if ($action && $href)
                <a href="{{ $href }}" wire:navigate.hover class="link-arrow mt-5 inline-flex text-sm font-semibold text-navy-800">
                    {{ $action }} <x-ui-icon name="arrow-right" class="ml-2" />
                </a>
            @endif
        </div>
    </div>
</div>
