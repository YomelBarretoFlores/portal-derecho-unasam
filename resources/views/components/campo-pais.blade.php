@props(['name' => 'pais', 'id' => null, 'valor' => null, 'etiqueta' => 'País'])

@php
    /*
     * El país se elige, no se teclea: ver App\Support\Paises.
     *
     * La excepción a la lista sale del valor GUARDADO, nunca de old(). Con
     * old() el formulario devolvía como opción seleccionada justo el valor que
     * la validación acababa de rechazar, y reenviarlo volvía a fallar: un
     * bucle. Lo guardado sí tiene derecho a seguir ahí —un perfil anterior al
     * catálogo no puede quedarse sin poder guardarse—, y es lo mismo que
     * admite Paises::regla().
     */
    $opciones = \App\Support\Paises::paraSelect($valor);
    $seleccionado = old($name, $valor);
@endphp

<label class="block" @if ($id) for="{{ $id }}" @endif>
    <span class="campo-etiqueta">{{ $etiqueta }}</span>
    <select @if ($id) id="{{ $id }}" @endif name="{{ $name }}" required
            autocomplete="country-name" class="campo mt-2">
        <option value="">Selecciona tu país</option>
        @foreach ($opciones as $pais)
            <option value="{{ $pais }}" @selected($seleccionado === $pais)>{{ $pais }}</option>
        @endforeach
    </select>
</label>
