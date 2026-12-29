<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-display font-medium text-2xl sm:text-3xl leading-tight text-tgtg-ink tracking-[-0.015em]">এনজিও ড্যাশবোর্ড · {{ auth()->user()->organization_name ?? auth()->user()->name }}</h1>
                <p class="text-sm text-tgtg-muted mt-0.5 tabular-nums">{{ $schedules->count() }}টি বড় সংগ্রহ রুট · {{ $activeClaims->count() }}টি সক্রিয় সরাসরি সংগ্রহ</p>
            </div>
            <a href="{{ route('ngo.index') }}" class="ui-btn-primary self-start sm:self-auto">বড় রুট পরিচালনা করুন</a>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div data-reveal class="ui-card ui-card-body">
            <h2 class="font-display font-medium text-xl text-tgtg-ink mb-4">নিয়মিত বড় সংগ্রহ রুটসমূহ</h2>
            <div class="divide-y divide-[#182220]/[0.07]">
                @forelse($schedules as $s)
                    <div class="py-3.5">
                        <p class="text-[15px] font-semibold text-tgtg-ink">{{ $s->name }}</p>
                        <p class="text-sm text-tgtg-muted mt-0.5 tabular-nums">{{ $s->donors->count() }} জন যুক্ত দাতা · ধারণক্ষমতা {{ $s->capacity }} · {{ $s->collection_time }}</p>
                    </div>
                @empty
                    <p class="text-sm text-tgtg-muted py-8 text-center">এখনও কোনো রুট নেই। <a href="{{ route('ngo.index') }}" class="text-tgtg-teal font-medium underline underline-offset-4">একটি বড় সংগ্রহ রুট তৈরি করুন</a>।</p>
                @endforelse
            </div>
        </div>

        <div data-reveal data-reveal-delay="80" class="ui-card ui-card-body">
            <h2 class="font-display font-medium text-xl text-tgtg-ink mb-4">সক্রিয় সরাসরি খাবার সংগ্রহ</h2>
            <div class="divide-y divide-[#182220]/[0.07]">
                @forelse($activeClaims as $c)
                    <div class="py-3.5 flex items-center justify-between gap-3">
                        <div>
                            <p class="text-[15px] font-semibold text-tgtg-ink">{{ $c->listing->title }}</p>
                            <p class="text-sm text-tgtg-muted mt-0.5 tabular-nums">{{ $c->quantity_claimed }} {{ $c->listing->unit }} · কোড <strong class="font-mono text-tgtg-ink">{{ $c->verificationCode?->code }}</strong></p>
                        </div>
                        <a href="{{ route('claims.show', $c) }}" class="ui-btn-sm bg-tgtg-teal text-tgtg-cream hover:bg-tgtg-emerald">বিস্তারিত</a>
                    </div>
                @empty
                    <p class="text-sm text-tgtg-muted py-8 text-center">কোনো সক্রিয় সরাসরি সংগ্রহ নেই।</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
