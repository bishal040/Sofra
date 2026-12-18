@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-xl bg-tgtg-mint-soft border border-[#a9dfc0] px-4 py-3 font-semibold text-sm text-tgtg-deep']) }}>
        {{ $status }}
    </div>
@endif
