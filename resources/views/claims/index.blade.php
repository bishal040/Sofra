<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">আমার সংগ্রহসমূহ</h1>
                <p class="text-sm text-tgtg-muted">পিকআপ কোড, সময়সীমা এবং সংগ্রহের অবস্থা ট্র্যাক করুন (সর্বোচ্চ ৩টি সক্রিয় সংগ্রহ)।</p>
            </div>
            <a href="{{ route('search.index') }}" class="ui-btn-primary self-start sm:self-auto">আরও খাবার খুঁজুন</a>
        </div>
    </x-slot>

    @if($claims->isEmpty())
        <div class="ui-card p-10 text-center">
            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">এখনও কোনো খাবার সংগ্রহ করা হয়নি</h2>
            <p class="text-base text-tgtg-muted mt-1 mb-4">খাবার সংগ্রহ করতে লাইভ ম্যাপ দেখুন অথবা আশেপাশের অতিরিক্ত খাবার খুঁজুন।</p>
            <a href="{{ route('map.index') }}" class="ui-btn-primary">লাইভ ম্যাপ খুলুন</a>
        </div>
    @else
        <!-- Mobile Card List (< md) -->
        <div class="md:hidden space-y-3">
            @foreach($claims as $c)
                <div class="ui-card ui-card-body space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <a href="{{ route('claims.show', $c) }}" class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal hover:text-tgtg-teal">{{ $c->listing->title }}</a>
                        <span class="ui-badge-slate">{{ $c->status->label() }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-sm text-[#3d4848]">
                        <div><span class="text-tgtg-muted block">পরিমাণ</span><strong>{{ $c->quantity_claimed }} {{ $c->listing->unit }}</strong></div>
                        <div><span class="text-tgtg-muted block">পিকআপ কোড</span><strong class="font-mono text-base">{{ $c->verificationCode?->code }}</strong></div>
                        <div class="col-span-2"><span class="text-tgtg-muted">সময়সীমা:</span> <strong>{{ $c->pickup_deadline->format('M d, H:i') }}</strong></div>
                    </div>
                    <a href="{{ route('claims.show', $c) }}" class="ui-btn-primary w-full">সংগ্রহ ও চ্যাট খুলুন</a>
                </div>
            @endforeach
        </div>

        <!-- Desktop Table (md+) -->
        <div class="hidden md:block ui-card overflow-hidden">
            <table class="min-w-full divide-y divide-[#e3e8e8] text-base">
                <thead class="bg-tgtg-cream text-left text-sm font-semibold text-[#3d4848]">
                    <tr>
                        <th class="px-5 py-3.5">খাবারের তালিকা</th>
                        <th class="px-5 py-3.5">পরিমাণ</th>
                        <th class="px-5 py-3.5">অবস্থা</th>
                        <th class="px-5 py-3.5">পিকআপ কোড</th>
                        <th class="px-5 py-3.5">সময়সীমা</th>
                        <th class="px-5 py-3.5 text-right">পদক্ষেপ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e3e8e8]">
                    @foreach($claims as $c)
                        <tr class="hover:bg-tgtg-cream/70">
                            <td class="px-5 py-4 font-semibold">
                                <a href="{{ route('claims.show', $c) }}" class="text-tgtg-ink hover:text-tgtg-teal">{{ $c->listing->title }}</a>
                            </td>
                            <td class="px-5 py-4 text-tgtg-ink">{{ $c->quantity_claimed }} {{ $c->listing->unit }}</td>
                            <td class="px-5 py-4"><span class="ui-badge-slate">{{ $c->status->label() }}</span></td>
                            <td class="px-5 py-4 font-mono font-bold text-tgtg-ink">{{ $c->verificationCode?->code }}</td>
                            <td class="px-5 py-4 text-[#3d4848]">{{ $c->pickup_deadline->format('M d, Y H:i') }}</td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('claims.show', $c) }}" class="text-sm font-semibold text-tgtg-teal hover:underline">খুলুন</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $claims->links() }}</div>
    @endif
</x-app-layout>
