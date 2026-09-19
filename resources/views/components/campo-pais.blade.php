@props(['name' => 'pais', 'id' => null, 'valor' => null, 'etiqueta' => 'País'])

{{-- El país se elige, no se teclea: ver App\Support\Paises. El valor guardado
     se añade al final si no está en la lista, para que un perfil antiguo no se
     quede sin poder guardarse. --}}
@php
    $seleccionado = old($name, $valor);
    $opciones = \App\Support\Paises::paraSelect($seleccionado);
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
