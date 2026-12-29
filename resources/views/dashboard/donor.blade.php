<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-stone-900 tracking-tight">Donor Dashboard</h2>
                <p class="text-xs sm:text-sm text-stone-500 mt-0.5">{{ auth()->user()->donor_type?->label() }} · {{ $impact['level_icon'] }} {{ $impact['level'] }} ({{ $impact['points'] }} pts)</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('listings.create') }}" class="sofra-btn-primary">+ Share Surplus Food</a>
                <a href="{{ route('dashboard.impact') }}" class="sofra-btn-secondary">Impact Report</a>
            </div>
        </div>
    </x-slot>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="sofra-card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Donations Fulfilled</p><p class="text-2xl sm:text-3xl font-extrabold text-emerald-700 mt-1">{{ $impact['donation_count'] }}</p></div>
        <div class="sofra-card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Food Saved</p><p class="text-2xl sm:text-3xl font-extrabold text-stone-900 mt-1">{{ $impact['food_saved_kg'] }} <span class="text-sm font-semibold text-stone-400">kg</span></p></div>
        <div class="sofra-card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-stone-500">CO₂e Prevented</p><p class="text-2xl sm:text-3xl font-extrabold text-teal-700 mt-1">{{ $impact['co2_saved_kg'] }} <span class="text-sm font-semibold text-stone-400">kg</span></p></div>
        <div class="sofra-card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Current Streak</p><p class="text-2xl sm:text-3xl font-extrabold text-amber-600 mt-1">{{ $impact['current_streak'] }} <span class="text-sm font-semibold text-stone-400">days</span></p></div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="sofra-card p-5 sm:p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-stone-900">Incoming Active Claims</h3>
                <span class="sofra-badge bg-emerald-50 text-emerald-800">{{ $incomingClaims->count() }} awaiting handoff</span>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse($incomingClaims as $claim)
                    <div class="py-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('claims.show', $claim) }}" class="font-semibold text-stone-900 hover:text-emerald-700 truncate block">{{ $claim->listing->title }}</a>
                            <p class="text-xs text-stone-500 mt-0.5">{{ $claim->claimant->name }} · {{ $claim->quantity_claimed }} {{ $claim->listing->unit }} · By {{ $claim->pickup_deadline->format('H:i') }}</p>
                        </div>
                        <a href="{{ route('claims.show', $claim) }}" class="px-3.5 py-2 rounded-xl bg-emerald-50 text-emerald-800 text-xs font-bold hover:bg-emerald-100 shrink-0">Verify Code</a>
                    </div>
                @empty
                    <p class="text-sm text-stone-500 py-6 text-center">No active claims awaiting handoff.</p>
                @endforelse
            </div>
        </div>

        <div class="sofra-card p-5 sm:p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-stone-900">Your Active Listings</h3>
                <a href="{{ route('listings.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Manage all →</a>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse($activeListings as $item)
                    <div class="py-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('listings.show', $item) }}" class="font-semibold text-stone-900 hover:text-emerald-700 truncate block">{{ $item->title }}</a>
                            <p class="text-xs text-stone-500 mt-0.5">{{ $item->available_quantity }}/{{ $item->quantity }} {{ $item->unit }} left · {{ $item->status->label() }}</p>
                        </div>
                        <span class="sofra-badge bg-stone-100 text-stone-700 shrink-0">{{ $item->remainingMinutes() }}m left</span>
                    </div>
                @empty
                    <p class="text-sm text-stone-500 py-6 text-center">No active listings. <a href="{{ route('listings.create') }}" class="text-emerald-700 font-semibold underline">Share your first meal</a>.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
