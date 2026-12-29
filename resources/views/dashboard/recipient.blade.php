<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-stone-900 tracking-tight">Recipient Dashboard</h2>
                <p class="text-xs sm:text-sm text-stone-500 mt-0.5">Active claims: <strong>{{ $activeClaims->count() }} / 3</strong> · Watch zones: <strong>{{ $watchZonesCount }} / 3</strong></p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('map.index') }}" class="sofra-btn-primary">🗺️ Open Live Map</a>
                <a href="{{ route('search.index') }}" class="sofra-btn-secondary">Search Food</a>
            </div>
        </div>
    </x-slot>

    @if(auth()->user()->isClaimRestricted())
        <div class="mb-5 rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-900">
            Claiming is temporarily restricted until <strong>{{ auth()->user()->claim_restricted_until->format('M d, Y H:i') }}</strong> due to repeated no-shows.
        </div>
    @endif

    <div class="sofra-card p-5 sm:p-6 mb-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-stone-900">Your Active Claims & Pickup Codes</h3>
            <a href="{{ route('claims.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Full history →</a>
        </div>
        <div class="divide-y divide-stone-100">
            @forelse($activeClaims as $claim)
                <div class="py-3.5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <a href="{{ route('claims.show', $claim) }}" class="font-semibold text-stone-900 hover:text-emerald-700">{{ $claim->listing->title }}</a>
                        <p class="text-xs text-stone-500 mt-0.5">{{ $claim->quantity_claimed }} {{ $claim->listing->unit }} · {{ $claim->status->label() }} · Pickup by {{ $claim->pickup_deadline->format('M d, H:i') }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="px-3.5 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 font-mono text-sm font-extrabold tracking-widest text-emerald-900">{{ $claim->verificationCode?->code }}</span>
                        <a href="{{ route('claims.show', $claim) }}" class="px-3.5 py-2 rounded-xl bg-emerald-700 text-white text-xs font-semibold hover:bg-emerald-800">Open</a>
                    </div>
                </div>
            @empty
                <p class="text-sm text-stone-500 py-5 text-center">No active claims. Browse the <a href="{{ route('map.index') }}" class="text-emerald-700 font-semibold underline">live map</a> or <a href="{{ route('search.index') }}" class="text-emerald-700 font-semibold underline">search</a> to claim nearby food.</p>
            @endforelse
        </div>
    </div>

    <h3 class="text-lg font-bold text-stone-900 mb-3">Freshly Shared Nearby</h3>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($nearbyListings as $item)
            <a href="{{ route('listings.show', $item) }}" class="sofra-card-hover p-5 block">
                <div class="flex justify-between text-xs text-stone-500">
                    <span class="sofra-badge bg-emerald-50 text-emerald-800">{{ $item->category?->name }}</span>
                    <span class="font-semibold">{{ $item->remainingMinutes() }}m left</span>
                </div>
                <h4 class="mt-2.5 font-bold text-stone-900">{{ $item->title }}</h4>
                <p class="text-sm text-stone-600 mt-1">{{ $item->available_quantity }} {{ $item->unit }} available</p>
            </a>
        @empty
            <p class="text-sm text-stone-500">No active listings available right now.</p>
        @endforelse
    </div>
</x-app-layout>
