<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">কমিউনিটি লিডারবোর্ড</h1>
                <p class="text-sm text-tgtg-muted">শীর্ষ ৫০ অবদানকারী · প্রতি ১৫ মিনিটে হালনাগাদ হয়</p>
            </div>
            <form method="GET" action="{{ route('leaderboard.index') }}" class="flex flex-col sm:flex-row gap-2.5">
                <select name="period" onchange="this.form.submit()" class="ui-select sm:w-44">
                    <option value="week" @selected($period === 'week')>এই সপ্তাহ</option>
                    <option value="month" @selected($period === 'month')>এই মাস</option>
                    <option value="all" @selected($period === 'all')>সর্বকালীন</option>
                </select>
                <select name="category" onchange="this.form.submit()" class="ui-select sm:w-44">
                    <option value="all" @selected($category === 'all')>সব ভূমিকা</option>
                    <option value="restaurant" @selected($category === 'restaurant')>রেস্তোরাঁ</option>
                    <option value="household" @selected($category === 'household')>পরিবার</option>
                    <option value="volunteer" @selected($category === 'volunteer')>স্বেচ্ছাসেবক</option>
                </select>
            </form>
        </div>
    </x-slot>

    @if($ownRank)
        <div class="mb-5 ui-card ui-card-body flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 border-[#a9dfc0] bg-tgtg-mint-soft/40">
            <div class="flex items-center gap-3.5">
                <span class="inline-flex h-11 px-3 items-center justify-center rounded-lg bg-tgtg-forest text-white font-mono font-bold text-base">#{{ $ownRank['rank'] }}</span>
                <div>
                    <p class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">{{ $ownRank['display_name'] }}</p>
                    <p class="text-sm text-[#3d4848]">{{ $ownRank['points'] }} পয়েন্ট · স্তর: {{ $ownRank['level'] }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('leaderboard.privacy') }}" class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                @csrf
                <label class="inline-flex items-center gap-2 bg-white border border-[#c8d0d0] rounded-lg px-3.5 min-h-[42px] text-sm font-medium text-tgtg-ink cursor-pointer">
                    <input type="checkbox" name="anonymous_leaderboard" value="1" @checked(auth()->user()->anonymous_leaderboard) class="w-4 h-4 rounded border-[#c8d0d0] text-tgtg-teal">
                    <span>বেনামে প্রদর্শন করুন</span>
                </label>
                <input type="text" name="anonymous_alias" value="{{ auth()->user()->anonymous_alias }}" placeholder="সর্বজনীন ছদ্মনাম" class="ui-input sm:w-44">
                <button type="submit" class="ui-btn-primary">সংরক্ষণ করুন</button>
            </form>
        </div>
    @endif

    @if(empty($entries))
        <div class="ui-card p-10 text-center text-base text-tgtg-muted">এই সময়ের জন্য এখনো কোনো পয়েন্ট নথিভুক্ত হয়নি।</div>
    @else
        <!-- Mobile Cards (< md) -->
        <div class="md:hidden space-y-2.5">
            @foreach($entries as $row)
                <div class="ui-card p-4 flex items-center justify-between gap-3 {{ $row['user_id'] === auth()->id() ? 'border-tgtg-teal bg-tgtg-mint-soft/30' : '' }}">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-lg bg-tgtg-cream-alt font-mono font-bold text-sm flex items-center justify-center text-tgtg-ink">#{{ $row['rank'] }}</span>
                        <div>
                            <p class="text-base font-bold text-tgtg-ink">{{ $row['display_name'] }}</p>
                            <p class="text-sm text-tgtg-muted capitalize">{{ $row['donor_type'] ?? $row['role'] }} · {{ $row['level'] }}</p>
                        </div>
                    </div>
                    <span class="text-lg font-mono font-bold text-tgtg-teal">{{ number_format($row['points']) }}</span>
                </div>
            @endforeach
        </div>

        <!-- Desktop Table (md+) -->
        <div class="hidden md:block ui-card overflow-hidden">
            <table class="min-w-full divide-y divide-[#e3e8e8] text-base">
                <thead class="bg-tgtg-cream text-left text-sm font-semibold text-[#3d4848]">
                    <tr>
                        <th class="px-5 py-3.5">অবস্থান</th>
                        <th class="px-5 py-3.5">সদস্য</th>
                        <th class="px-5 py-3.5">বিভাগ</th>
                        <th class="px-5 py-3.5">স্তর</th>
                        <th class="px-5 py-3.5 text-right">পয়েন্ট</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e3e8e8]">
                    @foreach($entries as $row)
                        <tr class="{{ $row['user_id'] === auth()->id() ? 'bg-tgtg-mint-soft/50 font-semibold' : 'hover:bg-tgtg-cream/70' }}">
                            <td class="px-5 py-4 font-mono font-bold text-tgtg-ink">#{{ $row['rank'] }}</td>
                            <td class="px-5 py-4 text-tgtg-ink font-medium">{{ $row['display_name'] }}</td>
                            <td class="px-5 py-4 capitalize text-tgtg-muted">{{ $row['donor_type'] ?? $row['role'] }}</td>
                            <td class="px-5 py-4"><span class="ui-badge-slate">{{ $row['level'] }}</span></td>
                            <td class="px-5 py-4 text-right font-mono font-bold text-tgtg-teal">{{ number_format($row['points']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-app-layout>
