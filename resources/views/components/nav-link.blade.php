@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 border-b-2 border-tgtg-teal text-sm font-medium leading-5 text-tgtg-ink focus:outline-none focus:border-tgtg-teal transition duration-150 ease-in-out'
            : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-tgtg-muted hover:text-[#3d4848] hover:border-[#c8d0d0] focus:outline-none focus:text-[#3d4848] focus:border-[#c8d0d0] transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
