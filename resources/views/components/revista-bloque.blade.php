@props(['titulo' => null])

{{-- Side block of the journal, as Llalliq draws them: a navy title bar and
     plain content underneath. One look, one place for each fact. --}}
<section {{ $attributes->class(['bloque-revista']) }}>
    @if ($titulo)
        <h2 class="bloque-revista-titulo">{{ $titulo }}</h2>
    @endif
    <div class="bloque-revista-cuerpo">
        {{ $slot }}
    </div>
</section>
