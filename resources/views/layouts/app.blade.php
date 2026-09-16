<!DOCTYPE html>
<html lang="es" class="scroll-smooth sin-js">
<head>
    <meta charset="utf-8">
    {{-- El respaldo de navegación sin JavaScript se decide con la clase «sin-js»,
         no con <noscript>: al navegar con wire:navigate el documento se reconstruye
         con la bandera de scripting apagada, y el contenido de <noscript> pasaría a
         ser DOM real (el <style> de dentro se volvía una hoja viva que ocultaba el
         botón de menú en todas las páginas siguientes).

         Este script corre antes de que se resuelva ningún estilo, así que no hay
         parpadeo. wire:navigate reemplaza los atributos de <html> con los del
         servidor, que vuelven a traer «sin-js»; app.js la retira de nuevo al
         recibir livewire:navigated. --}}
    <script>
        document.documentElement.classList.remove('sin-js');

        // Las animaciones de entrada se «arman» aquí, antes del primer pintado:
        // el contenido nace invisible y app.js lo va revelando al entrar en
        // pantalla. Hacerlo desde app.js daría un parpadeo —se vería todo y
        // luego desaparecería— porque para entonces la página ya está pintada.
        //
        // El temporizador es el seguro. Si app.js no llega a arrancar (error de
        // red, bloqueador, un fallo nuestro), a los 1,6 s se desarma y la página
        // se ve entera. Una animación no puede dejar en blanco un portal
        // institucional: es exactamente el fallo que este mecanismo evita.
        document.documentElement.classList.add('reveal-armado');
        setTimeout(function () {
            if (! document.documentElement.dataset.revealListo) {
                document.documentElement.classList.remove('reveal-armado');
            }
        }, 1600);
    </script>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="view-transition" content="same-origin">
    <title>@yield('title', $ajustes['seo_title'] ?? 'Derecho y Ciencias Políticas — UNASAM')</title>
    <meta name="description" content="@yield('description', $ajustes['seo_description'] ?? 'Programa de Estudios de Derecho y Ciencias Políticas de la Universidad Nacional Santiago Antúnez de Mayolo — Huaraz, Áncash, Perú.')">
    <meta name="robots" content="{{ ($previewMode ?? false) ? 'noindex, nofollow' : trim($__env->yieldContent('robots', 'index, follow')) }}">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="Derecho y Ciencias Políticas — UNASAM">
    <meta property="og:locale" content="es_PE">
    <meta property="og:title" content="@yield('title', $ajustes['seo_title'] ?? 'Derecho y Ciencias Políticas — UNASAM')">
    <meta property="og:description" content="@yield('description', $ajustes['seo_description'] ?? 'Programa de Estudios de Derecho y Ciencias Políticas de la Universidad Nacional Santiago Antúnez de Mayolo — Huaraz, Áncash, Perú.')">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    {{-- url()->to() convierte una ruta relativa en absoluta usando el dominio
         de la petición. Las redes sociales descartan una og:image relativa, y
         las imágenes del panel se sirven con ruta relativa a propósito. --}}
    <meta property="og:image" content="{{ url()->to($__env->yieldContent('og_image', asset('img/escudo-unasam.png'))) }}">
    <link rel="icon" href="{{ asset('img/escudo-unasam.png') }}">

    {{-- Tipografía: Geist (cuerpo/UI) + Bricolage Grotesque (títulos) — Bunny Fonts, sin rastreo. --}}
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=bricolage-grotesque:500,600,700,800&family=geist:300,400,500,600,700&display=swap">

    {{-- Datos estructurados de la organización (schema.org) --}}
    @php
        $orgSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'CollegeOrUniversity',
            'name' => 'Programa de Estudios de Derecho y Ciencias Políticas — UNASAM',
            'url' => url('/'),
            'logo' => asset('img/escudo-unasam.png'),
            'parentOrganization' => [
                '@type' => 'CollegeOrUniversity',
                'name' => 'Universidad Nacional Santiago Antúnez de Mayolo',
                'url' => 'https://unasam.edu.pe',
            ],
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $ajustes['contacto_direccion'] ?? null,
                'addressLocality' => 'Huaraz',
                'addressRegion' => 'Áncash',
                'addressCountry' => 'PE',
            ]),
            'telephone' => $ajustes['contacto_telefono'] ?? null,
            'email' => $ajustes['contacto_email'] ?? null,
        ];
    @endphp
    <script type="application/ld+json">
        {!! json_encode($orgSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    @stack('schema')

    @livewireStyles
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{-- Dos interruptores de piel, los dos aquí y en ningún otro sitio:

     · «tema-revista» reescribe el acento de navy a granate. Es el único sitio
       donde se decide que la revista tiene color propio: los componentes leen
       var(--acento) y se adaptan solos.

     · «piel-suave» activa el lenguaje de esquinas redondeadas, píldoras y
       sombras largas. De momento SOLO en la portada, porque el encargo fue
       verlo ahí antes de replicarlo. Para extenderlo al sitio entero basta con
       quitar la condición y dejar la clase fija (y sacar del ámbito las reglas
       de app.css, que están marcadas). --}}
<body @class([
    'flex min-h-screen flex-col bg-paper text-stone-600 antialiased',
    'tema-revista' => request()->routeIs('revista*'),
    'piel-suave' => request()->routeIs('home'),
])>

    @if ($previewMode ?? false)
        <x-preview-banner />
    @endif

    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus: focus:bg-navy-900 focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white focus:shadow-card-lg">
        Saltar al contenido principal
    </a>

    <x-contact-topbar :ajustes="$ajustes" />
    <x-nav />

    @if (request()->routeIs('revista*'))
        @include('revista.partials.nav')
    @endif

    <main id="main-content" class="flex-1">
        @yield('content')
    </main>

    @include('sections.marquee')
    <x-footer />

    @livewireScripts
    @stack('scripts')
</body>
</html>
