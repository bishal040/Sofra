<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-bold text-gray-900">Points & Ledger (F-10)</h2>
                <p class="text-sm text-gray-500">Total Effective Points: <strong>{{ $user->total_points }}</strong> · Level: {{ $user->level?->badge_icon }} {{ $user->level?->name ?? 'Bronze' }}</p>
            </div>
            <a href="{{ route('badges.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">View Levels & Badges →</a>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 rounded-xl bg-white border overflow-x-auto">
            <table class="min-w-full divide-y text-sm">
                <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                    <tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Reason</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Points</th></tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($transactions as $tx)
                        <tr>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ $tx->created_at->format('M d, H:i') }}</td>
                            <td class="px-4 py-3">{{ $tx->reason ?? $tx->rule?->name }}</td>
                            <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs {{ $tx->status->value === 'withheld' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-50 text-emerald-800' }}">{{ $tx->status->label() }}</span></td>
                            <td class="px-4 py-3 text-right font-semibold {{ $tx->points < 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $tx->points > 0 ? '+'.$tx->points : $tx->points }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-gray-500">No point transactions yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $transactions->links() }}</div>
        </div>

        <div class="rounded-xl bg-white border p-5">
            <h3 class="font-semibold text-gray-900 mb-3">Active Point Rules</h3>
            <ul class="space-y-2 text-sm">
                @foreach($rules as $r)
                    <li class="flex justify-between border-b pb-2">
                        <span>{{ $r->name }}</span>
                        <strong class="text-emerald-700">+{{ $r->points }}</strong>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</x-app-layout>
