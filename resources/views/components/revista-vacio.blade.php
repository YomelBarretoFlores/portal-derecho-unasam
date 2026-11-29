@props([
    'title',
    'description',
    'action' => null,
    'href' => null,
    // Heading level, same contract as x-empty-state: h2 when it replaces the
    // page content, 3 when it sits inside a section that has its own h2.
    'nivel' => 2,
])

{{-- Empty state for the journal: same props as x-empty-state, but plain
     (no beige box, gold border or animated arrow), in line with the formal
     Llalliq look of the journal pages. --}}
<div {{ $attributes->class(['border-y border-stone-200 py-8']) }}>
    <h{{ $nivel }} class="text-2xl text-navy-950">{{ $title }}</h{{ $nivel }}>
    <p class="mt-3 max-w-2xl leading-relaxed text-stone-600">{{ $description }}</p>
    @if ($action && $href)
        <a href="{{ $href }}" wire:navigate.hover class="enlace-acento mt-4 inline-block font-semibold">{{ $action }}</a>
    @endif
</div>
