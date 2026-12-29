<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-bold text-gray-900">Disputes (F-09)</h2></x-slot>

    <div class="rounded-xl bg-white border overflow-x-auto">
        <table class="min-w-full divide-y text-sm">
            <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                <tr><th class="px-4 py-3">ID</th><th class="px-4 py-3">Listing</th><th class="px-4 py-3">Reason</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Resolution</th><th class="px-4 py-3"></th></tr>
            </thead>
            <tbody class="divide-y">
                @forelse($disputes as $d)
                    <tr>
                        <td class="px-4 py-3">#{{ $d->id }}</td>
                        <td class="px-4 py-3">{{ $d->claim->listing->title }}</td>
                        <td class="px-4 py-3">{{ $d->reason_category }}</td>
                        <td class="px-4 py-3">{{ $d->status->label() }}</td>
                        <td class="px-4 py-3">{{ $d->resolution?->label() ?? 'Pending' }}</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('disputes.show', $d) }}" class="text-emerald-700 font-semibold">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No disputes found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
