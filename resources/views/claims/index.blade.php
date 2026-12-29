<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-gray-900">My Claims (F-07)</h2>
    </x-slot>

    <div class="rounded-xl bg-white border overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Listing</th>
                    <th class="px-4 py-3">Qty</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Pickup Code</th>
                    <th class="px-4 py-3">Deadline</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($claims as $c)
                    <tr>
                        <td class="px-4 py-3 font-medium"><a href="{{ route('claims.show', $c) }}" class="text-emerald-700 hover:underline">{{ $c->listing->title }}</a></td>
                        <td class="px-4 py-3">{{ $c->quantity_claimed }} {{ $c->listing->unit }}</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs bg-gray-100">{{ $c->status->label() }}</span></td>
                        <td class="px-4 py-3 font-mono font-bold">{{ $c->verificationCode?->code }}</td>
                        <td class="px-4 py-3">{{ $c->pickup_deadline->format('M d, H:i') }}</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('claims.show', $c) }}" class="text-emerald-700 font-semibold hover:underline">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">You have not claimed any food yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $claims->links() }}</div>
</x-app-layout>
