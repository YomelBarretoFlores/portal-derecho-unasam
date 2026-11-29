{{--
    Site pagination, in Spanish.

    Overrides Laravel's default view (pagination::tailwind) for every
    ->links() on the site. It lives in resources/ on purpose: the Docker asset
    stage only copies resources/, so a view inside vendor/ never gets its
    Tailwind classes generated in production.
--}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Paginación" class="flex flex-col items-center justify-between gap-4 sm:flex-row">
        <p class="text-sm text-stone-600">
            Mostrando {{ $paginator->firstItem() }} a {{ $paginator->lastItem() }} de {{ $paginator->total() }}
        </p>

        <ul class="flex flex-wrap items-center gap-1.5">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="inline-flex h-10 items-center rounded-lg border border-stone-200 px-3 text-sm text-stone-500" aria-disabled="true">Anterior</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" wire:navigate.hover
                       class="inline-flex h-10 items-center rounded-lg border border-stone-300 bg-white px-3 text-sm font-medium text-navy-950 transition-colors hover:border-navy-950 hover:bg-navy-950 hover:text-white">Anterior</a>
                @endif
            </li>

            {{-- Page numbers from sm up; on phones Anterior/Siguiente is enough. --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="hidden sm:block"><span class="inline-flex h-10 min-w-10 items-center justify-center px-2 text-sm text-stone-500">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li class="hidden sm:block">
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex h-10 min-w-10 items-center justify-center rounded-lg bg-navy-950 px-3 text-sm font-semibold text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" wire:navigate.hover aria-label="Ir a la página {{ $page }}"
                                   class="inline-flex h-10 min-w-10 items-center justify-center rounded-lg border border-stone-300 bg-white px-3 text-sm font-medium text-navy-950 transition-colors hover:border-navy-950 hover:bg-navy-950 hover:text-white">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" wire:navigate.hover
                       class="inline-flex h-10 items-center rounded-lg border border-stone-300 bg-white px-3 text-sm font-medium text-navy-950 transition-colors hover:border-navy-950 hover:bg-navy-950 hover:text-white">Siguiente</a>
                @else
                    <span class="inline-flex h-10 items-center rounded-lg border border-stone-200 px-3 text-sm text-stone-500" aria-disabled="true">Siguiente</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
