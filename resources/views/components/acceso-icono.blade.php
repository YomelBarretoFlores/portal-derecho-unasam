@props(['titulo' => '', 'href' => ''])

@php
    /**
     * Icono del acceso directo, deducido de su destino.
     *
     * Los accesos se administran desde el panel —título, descripción y URL— y
     * no tienen campo de icono. Repetir el mismo dibujo en las cuatro tarjetas
     * las volvía indistinguibles de un vistazo, que es justo lo contrario de
     * lo que hace un acceso directo.
     *
     * Así que el icono se deduce de a dónde lleva el enlace. Es una heurística,
     * con dos consecuencias que conviene tener presentes: un acceso a una ruta
     * no contemplada cae en el icono genérico —no falla, solo es menos
     * expresivo—, y quien edita desde el panel no ve ni controla qué icono le
     * toca. La solución completa es un campo «icono» en el recurso Accesos;
     * esto es lo que se puede hacer sin tocar el panel.
     */
    $texto = \Illuminate\Support\Str::lower($titulo.' '.$href);

    $clave = match (true) {
        str_contains($texto, 'plan-20') || str_contains($texto, 'malla') || str_contains($texto, 'plan de estudio') => 'malla',
        str_contains($texto, 'docente') || str_contains($texto, 'plana') => 'docentes',
        str_contains($texto, 'competencia') => 'competencias',
        str_contains($texto, 'perfil-egreso') || str_contains($texto, 'egreso') => 'egreso',
        str_contains($texto, 'perfil-ingreso') || str_contains($texto, 'ingreso') || str_contains($texto, 'admisi') => 'ingreso',
        str_contains($texto, 'documento') || str_contains($texto, 'reglamento') || str_contains($texto, 'normativ') => 'documentos',
        str_contains($texto, 'revista') || str_contains($texto, 'investigaci') => 'revista',
        str_contains($texto, 'campo') || str_contains($texto, 'laboral') || str_contains($texto, 'empleo') => 'laboral',
        str_contains($texto, 'estadistic') || str_contains($texto, 'cifra') => 'estadisticas',
        str_contains($texto, 'contacto') || str_contains($texto, 'mesa de parte') => 'contacto',
        str_contains($texto, 'organigrama') || str_contains($texto, 'estructura') => 'organigrama',
        str_contains($texto, 'historia') => 'historia',
        str_contains($texto, 'objetivo') => 'objetivos',
        str_contains($texto, 'mision') || str_contains($texto, 'misión') || str_contains($texto, 'vision') || str_contains($texto, 'visión') => 'mision',
        str_contains($texto, 'resumen') => 'resumen',
        str_contains($texto, 'presentaci') || str_contains($texto, 'facultad') => 'presentacion',
        str_contains($texto, 'blog') || str_contains($texto, 'noticia') || str_contains($texto, 'comunicado') => 'actualidad',
        default => 'generico',
    };

    // Trazo abierto y uniforme, sin relleno: el mismo dibujo que el resto de
    // iconos del sitio, para que no parezcan de otra familia.
    $trazos = [
        'malla'         => '<path d="M4 5.5A1.5 1.5 0 0 1 5.5 4H11v16H5.5A1.5 1.5 0 0 1 4 18.5Z"/><path d="M11 4h7.5A1.5 1.5 0 0 1 20 5.5v13a1.5 1.5 0 0 1-1.5 1.5H11"/><path d="M14 9h3M14 13h3"/>',
        'docentes'      => '<circle cx="9" cy="8" r="3"/><path d="M3.5 19a5.5 5.5 0 0 1 11 0"/><circle cx="17" cy="9.5" r="2.5"/><path d="M15 15.2a4.5 4.5 0 0 1 5.5 3.3"/>',
        'competencias'  => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3.5"/><path d="M12 4v2M12 18v2M4 12h2M18 12h2"/>',
        'egreso'        => '<path d="m12 4 9 4.5-9 4.5-9-4.5Z"/><path d="M7 11v4.5c0 1.4 2.2 2.5 5 2.5s5-1.1 5-2.5V11"/><path d="M21 8.5v5"/>',
        'ingreso'       => '<path d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4"/><path d="M10 8l4 4-4 4"/><path d="M14 12H4"/>',
        'documentos'    => '<path d="M7 3.75h7.5L19 8.25v12H7z"/><path d="M14.5 3.75v4.5H19M10 13h6m-6 3h6"/>',
        'revista'       => '<path d="M4 5.5A1.5 1.5 0 0 1 5.5 4H12v15H5.5A1.5 1.5 0 0 0 4 20.5Z"/><path d="M20 5.5A1.5 1.5 0 0 0 18.5 4H12v15h6.5a1.5 1.5 0 0 1 1.5 1.5Z"/>',
        'laboral'       => '<rect x="3" y="7.5" width="18" height="12" rx="2"/><path d="M9 7.5V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v1.5"/><path d="M3 12.5h18"/>',
        'estadisticas'  => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'contacto'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6 8.5-6"/>',
        'organigrama'   => '<rect x="9" y="3" width="6" height="4.5" rx="1"/><rect x="3" y="16.5" width="6" height="4.5" rx="1"/><rect x="15" y="16.5" width="6" height="4.5" rx="1"/><path d="M12 7.5v4.5M6 16.5V12h12v4.5"/>',
        'historia'      => '<circle cx="12" cy="12" r="8"/><path d="M12 7.5V12l3 2"/>',
        'objetivos'     => '<path d="M6 21V4.5h10l-1.6 3 1.6 3H6"/><path d="M6 21h5"/>',
        'mision'        => '<circle cx="12" cy="12" r="8"/><path d="m15 9-2 5-5 2 2-5Z"/>',
        'resumen'       => '<path d="M5 6h14M5 10h14M5 14h9M5 18h6"/>',
        'presentacion'  => '<path d="M3 20.5h18"/><path d="M5 20.5V10l7-5 7 5v10.5"/><path d="M10 20.5v-5h4v5"/>',
        'actualidad'    => '<path d="M4 6.5A1.5 1.5 0 0 1 5.5 5h11A1.5 1.5 0 0 1 18 6.5v11A1.5 1.5 0 0 0 19.5 19H6a2 2 0 0 1-2-2Z"/><path d="M7.5 9h7M7.5 12.5h7M7.5 16h4"/><path d="M18 9h.5A1.5 1.5 0 0 1 20 10.5v7"/>',
        'generico'      => '<path d="M4 5h11a2 2 0 0 1 2 2v12H6a2 2 0 0 1-2-2V5Z"/><path d="M8 9h5M8 13h5"/>',
    ];
@endphp

<svg {{ $attributes->merge(['class' => 'h-5 w-5']) }} fill="none" stroke="currentColor"
     stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
    {!! $trazos[$clave] !!}
</svg>
