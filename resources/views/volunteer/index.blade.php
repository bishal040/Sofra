<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-gray-900">Volunteer Delivery Pool (F-13)</h2>
        <p class="text-xs text-gray-500">Hold up to 2 active deliveries at a time. Show Code A to the donor at pickup, then enter the recipient's Code B at drop-off.</p>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-xl bg-white border p-5">
            <h3 class="font-semibold text-gray-900 mb-3">Available Deliveries</h3>
            @forelse($available as $a)
                <div class="py-3 border-b last:border-b-0 flex items-center justify-between gap-3">
                    <div>
                        <p class="font-medium text-gray-900">{{ $a->claim->listing->title }}</p>
                        <p class="text-xs text-gray-500">{{ $a->claim->quantity_claimed }} {{ $a->claim->listing->unit }} · Drop-off: {{ $a->dropoff_address ?? 'Coordinate in chat' }}</p>
                    </div>
                    <form method="POST" action="{{ route('volunteer.accept', $a) }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">Accept</button>
                    </form>
                </div>
            @empty
                <p class="text-sm text-gray-500 py-4">No pending delivery requests right now.</p>
            @endforelse
        </div>

        <div class="rounded-xl bg-white border p-5">
            <h3 class="font-semibold text-gray-900 mb-3">My Assignments</h3>
            @forelse($myAssignments as $a)
                <div class="py-3 border-b last:border-b-0 flex items-center justify-between gap-3">
                    <div>
                        <a href="{{ route('claims.show', $a->claim_id) }}" class="font-medium text-emerald-700 hover:underline">{{ $a->claim->listing->title }}</a>
                        <p class="text-xs text-gray-500">Status: {{ $a->status->label() }} @if($a->pickupCode) · Code A: <strong class="font-mono">{{ $a->pickupCode->code }}</strong> @endif</p>
                    </div>
                    <a href="{{ route('claims.show', $a->claim_id) }}" class="px-3 py-1.5 rounded bg-gray-100 text-xs font-semibold">Manage</a>
                </div>
            @empty
                <p class="text-sm text-gray-500 py-4">No active assignments.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
