<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-display font-medium text-2xl sm:text-3xl leading-tight text-tgtg-ink tracking-[-0.015em]">স্বেচ্ছাসেবক ড্যাশবোর্ড</h1>
                <p class="text-sm text-tgtg-muted mt-0.5 tabular-nums">{{ auth()->user()->total_points }} পয়েন্ট · {{ $availableCount }}টি ডেলিভারি অনুরোধ অপেক্ষমাণ</p>
            </div>
            <a href="{{ route('volunteer.dashboard') }}" class="ui-btn-primary self-start sm:self-auto">ডেলিভারি তালিকা দেখুন</a>
        </div>
    </x-slot>

    <div data-reveal class="ui-card ui-card-body">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-display font-medium text-xl text-tgtg-ink">আপনার ডেলিভারি দায়িত্বসমূহ</h2>
            <span class="ui-badge-slate font-mono">{{ $myAssignments->count() }}টি সক্রিয়</span>
        </div>
        <div class="divide-y divide-[#182220]/[0.07]">
            @forelse($myAssignments as $a)
                <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <p class="text-[15px] font-semibold text-tgtg-ink">{{ $a->claim->listing->title }} <span class="font-normal text-tgtg-muted">({{ $a->claim->quantity_claimed }} {{ $a->claim->listing->unit }})</span></p>
                        <p class="text-sm text-tgtg-muted mt-0.5">অবস্থা: <strong class="font-medium text-tgtg-ink">{{ $a->status->label() }}</strong> · ডেলিভারি: {{ $a->dropoff_address ?? 'সংগ্রহ চ্যাটে সমন্বয় করুন' }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        @if($a->pickupCode && in_array($a->status->value, ['accepted', 'en_route']))
                            <span class="px-3 py-1.5 rounded-lg bg-tgtg-cream-alt border border-[#182220]/10 text-xs font-mono text-tgtg-ink tabular-nums">কোড A · <strong>{{ $a->pickupCode->code }}</strong></span>
                        @endif
                        <a href="{{ route('claims.show', $a->claim_id) }}" class="ui-btn-secondary min-h-[38px] py-1.5 text-sm">সংগ্রহ খুলুন</a>
                    </div>
                </div>
            @empty
                <p class="text-sm text-tgtg-muted py-8 text-center">এখনও কোনো ডেলিভারি দায়িত্ব নেই। <a href="{{ route('volunteer.dashboard') }}" class="text-tgtg-teal font-medium underline underline-offset-4">উপলব্ধ ডেলিভারিগুলো দেখুন</a>।</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
