<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-bold text-gray-900">NGO Dashboard — {{ auth()->user()->organization_name ?? auth()->user()->name }}</h2>
                <p class="text-sm text-gray-500">{{ $schedules->count() }} bulk collection route(s) · {{ $activeClaims->count() }} active direct claim(s)</p>
            </div>
            <a href="{{ route('ngo.index') }}" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold">Manage Bulk Routes</a>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-xl bg-white border p-5">
            <h3 class="font-semibold text-gray-900 mb-3">Recurring Bulk Collection Routes</h3>
            @forelse($schedules as $s)
                <div class="py-3 border-b last:border-b-0">
                    <p class="font-medium text-gray-900">{{ $s->name }}</p>
                    <p class="text-xs text-gray-500">{{ $s->donors->count() }} donors · Capacity {{ $s->capacity }} · Time {{ $s->collection_time }}</p>
                </div>
            @empty
                <p class="text-sm text-gray-500 py-3">No routes yet. <a href="{{ route('ngo.index') }}" class="text-emerald-700 underline">Create your first bulk route</a>.</p>
            @endforelse
        </div>

        <div class="rounded-xl bg-white border p-5">
            <h3 class="font-semibold text-gray-900 mb-3">Active Food Claims</h3>
            @forelse($activeClaims as $c)
                <div class="py-3 border-b last:border-b-0 flex justify-between items-center">
                    <div>
                        <p class="font-medium">{{ $c->listing->title }}</p>
                        <p class="text-xs text-gray-500">{{ $c->quantity_claimed }} {{ $c->listing->unit }} · Code: <span class="font-mono font-bold">{{ $c->verificationCode?->code }}</span></p>
                    </div>
                    <a href="{{ route('claims.show', $c) }}" class="text-xs text-emerald-700 font-semibold">Details</a>
                </div>
            @empty
                <p class="text-sm text-gray-500 py-3">No active direct claims.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
