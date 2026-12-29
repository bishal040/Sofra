<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">পয়েন্ট ও হিসাব বিবরণী</h1>
                <p class="text-sm text-tgtg-muted">মোট কার্যকর পয়েন্ট: <strong class="text-tgtg-ink">{{ $user->total_points }}</strong> · স্তর: <strong class="text-tgtg-ink">{{ $user->level?->name ?? 'ব্রোঞ্জ' }}</strong></p>
            </div>
            <a href="{{ route('badges.index') }}" class="ui-btn-secondary self-start sm:self-auto">স্তর ও ব্যাজ দেখুন</a>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-8">
            <div class="md:hidden space-y-3">
                @forelse($transactions as $tx)
                    <div class="ui-card ui-card-body flex items-center justify-between gap-3">
                        <div>
                            <p class="text-base font-semibold text-tgtg-ink">{{ $tx->reason ?? $tx->rule?->name }}</p>
                            <p class="text-sm text-tgtg-muted">{{ $tx->created_at->format('M d, H:i') }} · {{ $tx->status->label() }}</p>
                        </div>
                        <span class="text-lg font-mono font-bold {{ $tx->points < 0 ? 'text-red-600' : 'text-tgtg-teal' }}">{{ $tx->points > 0 ? '+'.$tx->points : $tx->points }}</span>
                    </div>
                @empty
                    <div class="ui-card p-8 text-center text-base text-tgtg-muted">এখনো কোনো পয়েন্ট লেনদেন হয়নি।</div>
                @endforelse
            </div>

            <div class="hidden md:block ui-card overflow-hidden">
                <table class="min-w-full divide-y divide-[#e3e8e8] text-base">
                    <thead class="bg-tgtg-cream text-left text-sm font-semibold text-[#3d4848]">
                        <tr>
                            <th class="px-5 py-3.5">তারিখ</th>
                            <th class="px-5 py-3.5">কারণ</th>
                            <th class="px-5 py-3.5">অবস্থা</th>
                            <th class="px-5 py-3.5 text-right">পয়েন্ট</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e3e8e8]">
                        @forelse($transactions as $tx)
                            <tr class="hover:bg-tgtg-cream/70">
                                <td class="px-5 py-4 text-sm text-tgtg-muted">{{ $tx->created_at->format('M d, Y H:i') }}</td>
                                <td class="px-5 py-4 font-medium text-tgtg-ink">{{ $tx->reason ?? $tx->rule?->name }}</td>
                                <td class="px-5 py-4">
                                    <span class="{{ $tx->status->value === 'withheld' ? 'ui-badge-amber' : 'ui-badge-green' }}">{{ $tx->status->label() }}</span>
                                </td>
                                <td class="px-5 py-4 text-right font-mono font-bold {{ $tx->points < 0 ? 'text-red-600' : 'text-tgtg-teal' }}">{{ $tx->points > 0 ? '+'.$tx->points : $tx->points }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-base text-tgtg-muted">এখনো কোনো পয়েন্ট লেনদেন হয়নি।</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $transactions->links() }}</div>
        </div>

        <div class="lg:col-span-4 ui-card ui-card-body self-start">
            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal mb-3">সক্রিয় পয়েন্ট নিয়মাবলি</h2>
            <ul class="divide-y divide-[#e3e8e8] text-base">
                @foreach($rules as $r)
                    <li class="py-3 flex items-center justify-between gap-2">
                        <span class="text-tgtg-ink">{{ $r->name }}</span>
                        <strong class="font-mono text-tgtg-teal">+{{ $r->points }}</strong>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</x-app-layout>
