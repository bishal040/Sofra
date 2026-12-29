<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">বিরোধসমূহ</h1>
            <p class="text-sm text-tgtg-muted">সংগ্রহ-সংক্রান্ত বিরোধ এবং প্রশাসনিক সিদ্ধান্তসমূহ পর্যালোচনা করুন।</p>
        </div>
    </x-slot>

    @if($disputes->isEmpty())
        <div class="ui-card p-10 text-center">
            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">কোনো বিরোধ দায়ের করা হয়নি</h2>
            <p class="text-base text-tgtg-muted mt-1">আপনার সকল লেনদেন স্বাভাবিকভাবে সম্পন্ন হয়েছে।</p>
        </div>
    @else
        <div class="md:hidden space-y-3">
            @foreach($disputes as $d)
                <div class="ui-card ui-card-body space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-tgtg-ink">#{{ $d->id }} — {{ $d->claim->listing->title }}</span>
                        <span class="ui-badge-slate">{{ $d->status->label() }}</span>
                    </div>
                    <p class="text-base text-[#3d4848]">কারণ: {{ str_replace('_', ' ', $d->reason_category) }}</p>
                    <p class="text-sm text-tgtg-muted">সিদ্ধান্ত: {{ $d->resolution?->label() ?? 'পর্যালোচনাধীন' }}</p>
                    <a href="{{ route('disputes.show', $d) }}" class="ui-btn-secondary w-full">বিরোধ দেখুন</a>
                </div>
            @endforeach
        </div>

        <div class="hidden md:block ui-card overflow-hidden">
            <table class="min-w-full divide-y divide-[#e3e8e8] text-base">
                <thead class="bg-tgtg-cream text-left text-sm font-semibold text-[#3d4848]">
                    <tr>
                        <th class="px-5 py-3.5">আইডি</th>
                        <th class="px-5 py-3.5">তালিকা</th>
                        <th class="px-5 py-3.5">কারণ</th>
                        <th class="px-5 py-3.5">অবস্থা</th>
                        <th class="px-5 py-3.5">নিষ্পত্তি</th>
                        <th class="px-5 py-3.5 text-right">বিস্তারিত</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e3e8e8]">
                    @foreach($disputes as $d)
                        <tr class="hover:bg-tgtg-cream/70">
                            <td class="px-5 py-4 font-mono">#{{ $d->id }}</td>
                            <td class="px-5 py-4 font-semibold text-tgtg-ink">{{ $d->claim->listing->title }}</td>
                            <td class="px-5 py-4 capitalize text-[#3d4848]">{{ str_replace('_', ' ', $d->reason_category) }}</td>
                            <td class="px-5 py-4"><span class="ui-badge-slate">{{ $d->status->label() }}</span></td>
                            <td class="px-5 py-4 text-[#3d4848]">{{ $d->resolution?->label() ?? 'অপেক্ষমাণ' }}</td>
                            <td class="px-5 py-4 text-right"><a href="{{ route('disputes.show', $d) }}" class="text-sm font-semibold text-tgtg-teal hover:underline">দেখুন</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-app-layout>
