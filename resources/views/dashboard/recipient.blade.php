<x-app-layout>
    @php
        $bnDigits = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
        $toBn = fn ($v) => str_replace(['0','1','2','3','4','5','6','7','8','9'], $bnDigits, (string) $v);
    @endphp

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <div>
                <h1 class="font-bold text-2xl sm:text-3xl text-tgtg-ink">খাদ্যগ্রহীতা ড্যাশবোর্ড</h1>
                <p class="text-[15px] text-gray-600 mt-0.5">সক্রিয় সংগ্রহ: <strong class="text-tgtg-ink">{{ $toBn($activeClaims->count()) }} / ৩</strong> · সতর্কতা এলাকা: <strong class="text-tgtg-ink">{{ $toBn($watchZonesCount) }} / ৩</strong></p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('map.index') }}" class="ui-btn-primary">লাইভ ম্যাপ খুলুন</a>
                <a href="{{ route('search.index') }}" class="ui-btn-secondary">খাবার খুঁজুন</a>
            </div>
        </div>
    </x-slot>

    @if(auth()->user()->isClaimRestricted())
        <div class="mb-4 rounded-card bg-red-50 border border-red-200 p-4 text-base text-red-800">
            বারবার অনুপস্থিতির কারণে <strong>{{ $toBn(auth()->user()->claim_restricted_until->format('d/m/Y H:i')) }}</strong> পর্যন্ত নতুন খাবার সংগ্রহ স্থগিত রয়েছে।
        </div>
    @endif

    <div class="ui-card ui-card-body mb-5">
        <div class="flex items-center justify-between mb-3">
            <h2 class="font-bold text-xl text-tgtg-ink">আপনার সক্রিয় সংগ্রহ ও পিকআপ কোড</h2>
            <a href="{{ route('claims.index') }}" class="text-[15px] font-bold text-tgtg-teal hover:underline">ইতিহাস দেখুন →</a>
        </div>
        <div class="divide-y divide-gray-100">
            @forelse($activeClaims as $claim)
                <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <a href="{{ route('claims.show', $claim) }}" class="text-base font-bold text-tgtg-ink hover:text-tgtg-teal">{{ $claim->listing->title }}</a>
                        <p class="text-sm text-gray-600 mt-0.5">{{ $toBn($claim->quantity_claimed) }} {{ $claim->listing->unit }} · পিকআপ সময়সীমা {{ $toBn($claim->pickup_deadline->format('H:i')) }}</p>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <span class="px-3.5 py-1.5 rounded-control bg-tgtg-teal-dark text-tgtg-yellow font-mono text-base font-bold tracking-widest">{{ $claim->verificationCode?->code }}</span>
                        <a href="{{ route('claims.show', $claim) }}" class="ui-btn-secondary min-h-[38px] py-1 text-sm">বিস্তারিত</a>
                    </div>
                </div>
            @empty
                <p class="text-base text-gray-500 py-8 text-center">কোনো সক্রিয় সংগ্রহ নেই। কাছাকাছি খাবার খুঁজতে <a href="{{ route('map.index') }}" class="text-tgtg-teal font-bold underline">লাইভ ম্যাপ</a> দেখুন।</p>
            @endforelse
        </div>
    </div>

    <div class="flex items-center justify-between mb-3">
        <h2 class="font-bold text-xl text-tgtg-ink">কাছাকাছি নতুন খাবার</h2>
        <a href="{{ route('search.index') }}" class="text-[15px] font-bold text-tgtg-teal hover:underline">সব দেখুন →</a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
        @forelse($nearbyListings as $item)
            <a href="{{ route('listings.show', $item) }}" class="group ui-card-interactive ui-card-body block space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="ui-badge-green">{{ $item->category?->name }}</span>
                    <span class="text-sm font-bold text-tgtg-coral">{{ $toBn($item->remainingMinutes()) }} মি. বাকি</span>
                </div>
                <h3 class="font-bold text-lg text-tgtg-ink group-hover:text-tgtg-teal transition-colors">{{ $item->title }}</h3>
                <p class="text-[15px] text-gray-600"><strong class="text-tgtg-ink">{{ $toBn($item->available_quantity) }} {{ $item->unit }}</strong> উপলব্ধ</p>
            </a>
        @empty
            <p class="text-base text-gray-500">এই মুহূর্তে কোনো সক্রিয় খাবার নেই।</p>
        @endforelse
    </div>
</x-app-layout>
