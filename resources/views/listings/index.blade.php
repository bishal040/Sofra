<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-display font-medium text-2xl sm:text-3xl leading-tight text-tgtg-ink tracking-[-0.015em]">আমার অতিরিক্ত খাবারের তালিকা</h1>
                <p class="text-sm text-tgtg-muted mt-0.5">সক্রিয়, সংগৃহীত এবং মেয়াদোত্তীর্ণ খাবার দান পরিচালনা করুন</p>
            </div>
            <a href="{{ route('listings.create') }}" class="ui-btn-primary self-start sm:self-auto">অতিরিক্ত খাবার পোস্ট করুন</a>
        </div>
    </x-slot>

    @if($listings->isEmpty())
        <div data-reveal class="ui-card p-10 text-center">
            <h2 class="font-display font-medium text-xl text-tgtg-ink">এখনও কোনো খাবারের তালিকা নেই</h2>
            <p class="text-sm text-tgtg-muted mt-1.5 mb-5">আশেপাশের মানুষের সাথে আপনার প্রথম অতিরিক্ত খাবার শেয়ার করুন।</p>
            <a href="{{ route('listings.create') }}" class="ui-btn-primary">অতিরিক্ত খাবার পোস্ট করুন</a>
        </div>
    @else
        <!-- Mobile Card List (< md) -->
        <div class="md:hidden space-y-3">
            @foreach($listings as $item)
                <div data-reveal class="ui-card ui-card-body space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <a href="{{ route('listings.show', $item) }}" class="font-display font-medium text-lg text-tgtg-ink hover:text-tgtg-teal transition-colors">{{ $item->title }}</a>
                            <p class="text-xs text-tgtg-muted">{{ $item->category?->name }}</p>
                        </div>
                        <span class="ui-badge-slate">{{ $item->status->label() }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-sm text-tgtg-secondary tabular-nums">
                        <div><span class="text-xs text-tgtg-muted block">পরিমাণ</span><strong class="font-semibold text-tgtg-ink">{{ $item->available_quantity }} / {{ $item->quantity }} {{ $item->unit }}</strong></div>
                        <div><span class="text-xs text-tgtg-muted block">নিরাপদ থাকবে</span><strong class="font-semibold text-tgtg-ink">{{ $item->safe_until->format('M d, H:i') }}</strong></div>
                    </div>
                    <div class="flex items-center gap-2.5 pt-2 border-t border-[#182220]/[0.07]">
                        <a href="{{ route('listings.edit', $item) }}" class="ui-btn-secondary flex-1 min-h-[38px] py-1.5 text-sm">সম্পাদনা</a>
                        <form method="POST" action="{{ route('listings.destroy', $item) }}" class="flex-1">
                            @csrf @method('DELETE')
                            <button type="submit" class="ui-btn-sm bg-tgtg-coral-soft text-[#9B2F1D] border border-[#C85A32]/25 hover:bg-[#F5DCD3] w-full">মুছে ফেলুন</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Desktop Table (md+) -->
        <div data-reveal class="hidden md:block ui-card overflow-hidden">
            <table class="min-w-full divide-y divide-[#182220]/[0.07]">
                <thead>
                    <tr>
                        <th class="ui-table-th">খাবারের তালিকা</th>
                        <th class="ui-table-th">উপলব্ধ / মোট</th>
                        <th class="ui-table-th">নিরাপদ থাকবে</th>
                        <th class="ui-table-th">অবস্থা</th>
                        <th class="ui-table-th text-right">পদক্ষেপ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#182220]/[0.06]">
                    @foreach($listings as $item)
                        <tr class="hover:bg-tgtg-cream/70 transition-colors">
                            <td class="ui-table-td">
                                <a href="{{ route('listings.show', $item) }}" class="font-semibold text-tgtg-ink hover:text-tgtg-teal transition-colors">{{ $item->title }}</a>
                                <p class="text-xs text-tgtg-muted mt-0.5">{{ $item->category?->name }}</p>
                            </td>
                            <td class="ui-table-td font-medium tabular-nums">{{ $item->available_quantity }} / {{ $item->quantity }} {{ $item->unit }}</td>
                            <td class="ui-table-td text-tgtg-secondary tabular-nums">{{ $item->safe_until->format('M d, Y H:i') }}</td>
                            <td class="ui-table-td">
                                <span class="ui-badge-slate">{{ $item->status->label() }}</span>
                                @if($item->under_review)
                                    <span class="ui-badge-amber ml-1">পর্যালোচনাধীন</span>
                                @endif
                            </td>
                            <td class="ui-table-td text-right space-x-3">
                                <a href="{{ route('listings.edit', $item) }}" class="text-sm font-medium text-tgtg-teal hover:text-tgtg-emerald transition-colors">সম্পাদনা</a>
                                <form method="POST" action="{{ route('listings.destroy', $item) }}" class="inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-sm font-medium text-tgtg-coral hover:underline">মুছে ফেলুন</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $listings->links() }}</div>
    @endif
</x-app-layout>
