<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-gray-900">Levels & Achievement Badges (F-11)</h2>
        <p class="text-sm text-gray-500">Current Level: {{ $user->level?->badge_icon }} <strong>{{ $user->level?->name ?? 'Bronze' }}</strong> ({{ $user->total_points }} pts)</p>
    </x-slot>

    <div class="rounded-xl bg-white border p-5 mb-6">
        <h3 class="font-semibold text-gray-900 mb-3">Progression Tiers</h3>
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            @foreach($levels as $lvl)
                <div class="p-3 rounded-lg border text-center {{ $user->level_id === $lvl->id ? 'border-emerald-500 bg-emerald-50' : 'bg-gray-50' }}">
                    <p class="text-2xl">{{ $lvl->badge_icon }}</p>
                    <p class="font-semibold text-sm mt-1">{{ $lvl->name }}</p>
                    <p class="text-xs text-gray-500">{{ $lvl->min_points }}{{ $lvl->max_points ? '–'.$lvl->max_points : '+' }} pts</p>
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($badges as $b)
            @php $earned = in_array($b->id, $earnedIds); @endphp
            <div class="rounded-xl border p-4 {{ $earned ? 'bg-emerald-50 border-emerald-300' : 'bg-white opacity-60' }}">
                <p class="text-3xl">{{ $b->icon }}</p>
                <h4 class="font-semibold text-gray-900 mt-2">{{ $b->name }}</h4>
                <p class="text-xs text-gray-600 mt-1">{{ $b->description }}</p>
                <p class="text-xs mt-2 font-medium {{ $earned ? 'text-emerald-700' : 'text-gray-400' }}">{{ $earned ? '✓ Earned' : 'Locked' }}</p>
            </div>
        @endforeach
    </div>
</x-app-layout>
