<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-bold text-gray-900">Volunteer Dashboard</h2>
                <p class="text-sm text-gray-500">{{ auth()->user()->total_points }} pts · {{ $availableCount }} delivery request(s) waiting</p>
            </div>
            <a href="{{ route('volunteer.dashboard') }}" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold">Browse Delivery Pool</a>
        </div>
    </x-slot>

    <div class="rounded-xl bg-white border p-5">
        <h3 class="font-semibold text-gray-900 mb-3">Your Delivery Assignments</h3>
        @forelse($myAssignments as $a)
            <div class="py-3 border-b last:border-b-0 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="font-medium text-gray-900">{{ $a->claim->listing->title }} ({{ $a->claim->quantity_claimed }} {{ $a->claim->listing->unit }})</p>
                    <p class="text-xs text-gray-500">Status: {{ $a->status->label() }} · Dropoff: {{ $a->dropoff_address ?? 'See claim chat' }}</p>
                </div>
                <div class="flex items-center gap-3">
                    @if($a->pickupCode && $a->status->value === 'accepted')
                        <span class="text-xs text-gray-500">Code A: <strong class="font-mono text-gray-900">{{ $a->pickupCode->code }}</strong></span>
                    @endif
                    <a href="{{ route('claims.show', $a->claim_id) }}" class="px-3 py-1.5 rounded bg-emerald-50 text-emerald-800 text-xs font-semibold">Open</a>
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-500 py-4">No delivery assignments yet. <a href="{{ route('volunteer.dashboard') }}" class="text-emerald-700 underline">Pick up a delivery request</a>.</p>
        @endforelse
    </div>
</x-app-layout>
