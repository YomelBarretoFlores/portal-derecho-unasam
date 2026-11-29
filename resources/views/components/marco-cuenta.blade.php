@props([
    'titulo',
    'entradilla' => null,
    'ancho' => 'max-w-lg',
])

{{--
    Shared frame for the account screens: a plain heading, one short paragraph
    and the content (usually a form in a bordered box) on a white page.
    No decoration and no reveal animation, as on the rest of the journal.
--}}
{{--
    The journal bar is kept here too. These screens skip the big journal header
    (someone typing a password does not need the ISSN), but without the bar
    they would lose the section navigation (Archivos, Normas, Avisos).
--}}
@include('revista.partials.nav')

<section class="bg-white">
    <div class="mx-auto {{ $ancho }} px-6 py-12 md:py-14">
        <div>
            <h1 class="text-3xl leading-tight text-navy-950">{{ $titulo }}</h1>
            @if ($entradilla)
                <p class="mt-3 leading-relaxed text-stone-600">{{ $entradilla }}</p>
            @endif
        </div>

        <div class="mt-8">
            {{ $slot }}
        </div>

        @isset($pie)
            <div class="mt-8 border-t border-stone-200 pt-6 text-sm leading-relaxed text-stone-600">
                {{ $pie }}
            </div>
        @endisset
    </div>
</section>
