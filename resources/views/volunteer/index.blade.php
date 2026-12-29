<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">স্বেচ্ছাসেবক ডেলিভারি পুল</h1>
            <p class="text-sm text-tgtg-muted">একসাথে সর্বোচ্চ ২টি সক্রিয় ডেলিভারি দায়িত্ব নিতে পারবেন। দাতার কাছ থেকে সংগ্রহের সময় কোড A দেখান এবং গ্রহীতার কাছে পৌঁছে দেওয়ার সময় কোড B লিখুন।</p>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="ui-card ui-card-body space-y-4">
            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">উপলব্ধ ডেলিভারি অনুরোধসমূহ</h2>
            <div class="divide-y divide-[#e3e8e8]">
                @forelse($available as $a)
                    <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <p class="text-base font-bold text-tgtg-ink">{{ $a->claim->listing->title }}</p>
                            <p class="text-sm text-tgtg-muted">{{ $a->claim->quantity_claimed }} {{ $a->claim->listing->unit }} · পৌঁছে দেওয়ার ঠিকানা: {{ $a->dropoff_address ?? 'চ্যাটে সমন্বয় করুন' }}</p>
                        </div>
                        <form method="POST" action="{{ route('volunteer.accept', $a) }}">
                            @csrf
                            <button type="submit" class="ui-btn-primary w-full sm:w-auto">ডেলিভারি গ্রহণ করুন</button>
                        </form>
                    </div>
                @empty
                    <p class="text-base text-tgtg-muted py-6 text-center">এই মুহূর্তে কোনো অমীমাংসিত ডেলিভারি অনুরোধ নেই।</p>
                @endforelse
            </div>
        </div>

        <div class="ui-card ui-card-body space-y-4">
            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">আমার দায়িত্বসমূহ</h2>
            <div class="divide-y divide-[#e3e8e8]">
                @forelse($myAssignments as $a)
                    <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <a href="{{ route('claims.show', $a->claim_id) }}" class="text-base font-bold text-tgtg-ink hover:text-tgtg-teal">{{ $a->claim->listing->title }}</a>
                            <p class="text-sm text-tgtg-muted mt-0.5">
                                অবস্থা: <strong>{{ $a->status->label() }}</strong>
                                @if($a->pickupCode) · কোড A: <strong class="font-mono text-tgtg-ink">{{ $a->pickupCode->code }}</strong> @endif
                            </p>
                        </div>
                        <a href="{{ route('claims.show', $a->claim_id) }}" class="ui-btn-secondary w-full sm:w-auto">দাবি খুলুন</a>
                    </div>
                @empty
                    <p class="text-base text-tgtg-muted py-6 text-center">আপনার এখনো কোনো ডেলিভারি দায়িত্ব নেই।</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
