<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-bold text-gray-900">Admin Overview</h2>
            <div class="flex gap-2">
                <a href="{{ route('admin.console') }}" class="px-4 py-2 rounded-lg bg-amber-600 text-white text-sm font-semibold">Open Moderation & Config Console</a>
                <a href="{{ route('admin.analytics') }}" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold">Platform Analytics & CSV</a>
            </div>
        </div>
    </x-slot>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl bg-white border p-4"><p class="text-xs text-gray-500">Total Users</p><p class="text-2xl font-bold">{{ $summary['total_users'] }}</p></div>
        <div class="rounded-xl bg-white border p-4"><p class="text-xs text-gray-500">Food Redistributed (30d)</p><p class="text-2xl font-bold text-emerald-700">{{ $summary['kg_redistributed'] }} kg</p></div>
        <div class="rounded-xl bg-white border p-4"><p class="text-xs text-gray-500">Moderation Queue</p><p class="text-2xl font-bold text-amber-600">{{ $summary['moderation_queue_depth'] }}</p></div>
        <div class="rounded-xl bg-white border p-4"><p class="text-xs text-gray-500">Open Disputes / Incidents</p><p class="text-2xl font-bold text-red-600">{{ $summary['open_disputes'] }} / {{ $summary['open_incidents'] }}</p></div>
    </div>
</x-app-layout>
