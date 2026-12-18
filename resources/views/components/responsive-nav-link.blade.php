@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-4 border-tgtg-teal text-start text-base font-medium text-tgtg-teal bg-tgtg-mint-soft focus:outline-none focus:text-tgtg-teal-dark focus:bg-tgtg-mint-soft focus:border-tgtg-teal transition duration-150 ease-in-out'
            : 'block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-tgtg-muted hover:text-tgtg-ink hover:bg-tgtg-cream hover:border-[#c8d0d0] focus:outline-none focus:text-tgtg-ink focus:bg-tgtg-cream focus:border-[#c8d0d0] transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
