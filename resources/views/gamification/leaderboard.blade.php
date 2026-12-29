<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-stone-900 tracking-tight">Community Leaderboard</h2>
                <p class="text-xs sm:text-sm text-stone-500 mt-0.5">Top 50 food rescuers · Cached & refreshed every 15 minutes</p>
            </div>
            <form method="GET" action="{{ route('leaderboard.index') }}" class="flex flex-wrap gap-2">
                <select name="period" onchange="this.form.submit()" class="sofra-input w-auto pr-8">
                    <option value="week" @selected($period === 'week')>This Week</option>
                    <option value="month" @selected($period === 'month')>This Month</option>
                    <option value="all" @selected($period === 'all')>All Time</option>
                </select>
                <select name="category" onchange="this.form.submit()" class="sofra-input w-auto pr-8">
                    <option value="all" @selected($category === 'all')>All Roles</option>
                    <option value="restaurant" @selected($category === 'restaurant')>Restaurants</option>
                    <option value="household" @selected($category === 'household')>Households</option>
                    <option value="volunteer" @selected($category === 'volunteer')>Volunteers</option>
                </select>
            </form>
        </div>
    </x-slot>

    @if($ownRank)
        <div class="mb-6 rounded-2xl bg-emerald-50 border border-emerald-200 p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-700 text-white font-extrabold text-sm">#{{ $ownRank['rank'] }}</span>
                <div>
                    <p class="font-bold text-emerald-950">{{ $ownRank['display_name'] }}</p>
                    <p class="text-xs text-emerald-800">{{ $ownRank['points'] }} pts · {{ $ownRank['level_icon'] }} {{ $ownRank['level'] }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('leaderboard.privacy') }}" class="flex flex-wrap items-center gap-2 text-xs">
                @csrf
                <label class="inline-flex items-center gap-1.5 bg-white border border-emerald-200 rounded-xl px-3 py-2 cursor-pointer">
                    <input type="checkbox" name="anonymous_leaderboard" value="1" @checked(auth()->user()->anonymous_leaderboard) class="rounded text-emerald-600">
                    <span class="font-medium text-stone-700">Hide my real name</span>
                </label>
                <input type="text" name="anonymous_alias" value="{{ auth()->user()->anonymous_alias }}" placeholder="Public alias" class="sofra-input w-36 py-1.5 text-xs min-h-[36px]">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-700 text-white font-semibold hover:bg-emerald-800">Save</button>
            </form>
        </div>
    @endif

    <div class="sofra-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-200 text-sm">
                <thead class="bg-stone-50 text-left text-xs font-semibold uppercase tracking-wide text-stone-500">
                    <tr>
                        <th class="px-5 py-3.5">Rank</th>
                        <th class="px-5 py-3.5">Member</th>
                        <th class="px-5 py-3.5">Category</th>
                        <th class="px-5 py-3.5">Level</th>
                        <th class="px-5 py-3.5 text-right">Points</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($entries as $row)
                        <tr class="{{ $row['user_id'] === auth()->id() ? 'bg-emerald-50/70 font-semibold' : 'hover:bg-stone-50/70' }} transition">
                            <td class="px-5 py-3.5 font-extrabold">
                                @if($row['rank'] === 1) 🥇
                                @elseif($row['rank'] === 2) 🥈
                                @elseif($row['rank'] === 3) 🥉
                                @else <span class="text-stone-500">#{{ $row['rank'] }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-stone-900">{{ $row['display_name'] }}</td>
                            <td class="px-5 py-3.5 text-xs capitalize text-stone-500">{{ $row['donor_type'] ?? $row['role'] }}</td>
                            <td class="px-5 py-3.5"><span class="sofra-badge bg-stone-100 text-stone-700">{{ $row['level_icon'] }} {{ $row['level'] }}</span></td>
                            <td class="px-5 py-3.5 text-right font-mono font-bold text-emerald-700">{{ number_format($row['points']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-stone-500">No points recorded for this period yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
