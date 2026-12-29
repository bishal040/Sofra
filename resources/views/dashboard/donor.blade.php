<x-app-layout>
    @php
        $bnDigits = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
        $toBn = fn ($v) => str_replace(['0','1','2','3','4','5','6','7','8','9'], $bnDigits, (string) $v);
    @endphp

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <div>
                <h1 class="font-bold text-2xl sm:text-3xl text-tgtg-ink">খাদ্যদাতা ড্যাশবোর্ড</h1>
                <p class="text-[15px] text-gray-600 mt-0.5">স্তর: <strong class="text-tgtg-teal">{{ $impact['level'] }}</strong> ({{ $toBn($impact['points']) }} পয়েন্ট)</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('listings.create') }}" class="ui-btn-primary">+ উদ্বৃত্ত খাবার পোস্ট করুন</a>
                <a href="{{ route('dashboard.impact') }}" class="ui-btn-secondary">প্রভাব প্রতিবেদন</a>
            </div>
        </div>
    </x-slot>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 mb-5">
        <div data-reveal class="ui-card-interactive ui-card-body">
            <p class="text-sm font-semibold text-gray-500">সম্পন্ন দান</p>
            <p class="font-bold text-3xl sm:text-4xl text-tgtg-ink mt-1.5" data-count="{{ $impact['donation_count'] }}">{{ $toBn($impact['donation_count']) }}</p>
        </div>
        <div data-reveal data-reveal-delay="60" class="ui-card-interactive ui-card-body">
            <p class="text-sm font-semibold text-gray-500">রক্ষিত খাবার</p>
            <p class="font-bold text-3xl sm:text-4xl text-tgtg-teal mt-1.5" data-count="{{ $impact['food_saved_kg'] }}" data-count-decimals="1" data-count-suffix=" কেজি">{{ $toBn($impact['food_saved_kg']) }} কেজি</p>
        </div>
        <div data-reveal data-reveal-delay="120" class="ui-card-interactive ui-card-body">
            <p class="text-sm font-semibold text-gray-500">কার্বন রোধ</p>
            <p class="font-bold text-3xl sm:text-4xl text-tgtg-emerald mt-1.5" data-count="{{ $impact['co2_saved_kg'] }}" data-count-decimals="1" data-count-suffix=" কেজি">{{ $toBn($impact['co2_saved_kg']) }} কেজি</p>
        </div>
        <div data-reveal data-reveal-delay="180" class="ui-card-interactive ui-card-body">
            <p class="text-sm font-semibold text-gray-500">চলমান ধারা</p>
            <p class="font-bold text-3xl sm:text-4xl text-tgtg-ink mt-1.5" data-count="{{ $impact['current_streak'] }}" data-count-suffix=" দিন">{{ $toBn($impact['current_streak']) }} দিন</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="ui-card ui-card-body">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-bold text-xl text-tgtg-ink">হস্তান্তরের অপেক্ষায় অনুরোধ</h2>
                <span class="ui-badge-green">{{ $toBn($incomingClaims->count()) }}টি সক্রিয়</span>
            </div>
            <div class="divide-y divide-gray-100">
                @forelse($incomingClaims as $claim)
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="min-w-0">
                            <a href="{{ route('claims.show', $claim) }}" class="text-base font-bold text-tgtg-ink hover:text-tgtg-teal">{{ $claim->listing->title }}</a>
                            <p class="text-sm text-gray-600 mt-0.5">{{ $claim->claimant->name }} · {{ $toBn($claim->quantity_claimed) }} {{ $claim->listing->unit }} · সময়সীমা {{ $toBn($claim->pickup_deadline->format('H:i')) }}</p>
                        </div>
                        <a href="{{ route('claims.show', $claim) }}" class="ui-btn-sm bg-tgtg-teal text-white hover:bg-tgtg-emerald self-start sm:self-auto shrink-0">কোড যাচাই</a>
                    </div>
                @empty
                    <p class="text-base text-gray-500 py-8 text-center">এই মুহূর্তে হস্তান্তরের অপেক্ষায় কোনো অনুরোধ নেই।</p>
                @endforelse
            </div>
        </div>

        <div class="ui-card ui-card-body">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-bold text-xl text-tgtg-ink">আপনার সক্রিয় খাবারের তালিকা</h2>
                <a href="{{ route('listings.index') }}" class="text-[15px] font-bold text-tgtg-teal hover:underline">সব দেখুন →</a>
            </div>
            <div class="divide-y divide-gray-100">
                @forelse($activeListings as $item)
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="min-w-0">
                            <a href="{{ route('listings.show', $item) }}" class="text-base font-bold text-tgtg-ink hover:text-tgtg-teal">{{ $item->title }}</a>
                            <p class="text-sm text-gray-600 mt-0.5">{{ $toBn($item->available_quantity) }}/{{ $toBn($item->quantity) }} {{ $item->unit }} বাকি</p>
                        </div>
                        <span class="ui-badge-slate self-start sm:self-auto shrink-0">{{ $toBn($item->remainingMinutes()) }} মি. বাকি</span>
                    </div>
                @empty
                    <p class="text-base text-gray-500 py-8 text-center">কোনো সক্রিয় তালিকা নেই। <a href="{{ route('listings.create') }}" class="text-tgtg-teal font-bold underline">নতুন খাবার পোস্ট করুন</a>।</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
