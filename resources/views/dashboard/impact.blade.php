<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-stone-900 tracking-tight">Donor Impact Dashboard</h2>
                <p class="text-xs text-stone-500 mt-0.5">Cached 1 hour · Refreshed {{ \Illuminate\Support\Carbon::parse($impact['refreshed_at'])->diffForHumans() }}</p>
            </div>
            <a href="{{ route('dashboard.impact', ['refresh' => 1]) }}" class="sofra-btn-secondary">↻ Refresh Metrics</a>
        </div>
    </x-slot>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        <div class="sofra-card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Food Saved</p><p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $impact['food_saved_kg'] }} kg</p></div>
        <div class="sofra-card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-stone-500">CO₂e Prevented</p><p class="text-2xl font-extrabold text-teal-700 mt-1">{{ $impact['co2_saved_kg'] }} kg</p></div>
        <div class="sofra-card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Equivalent Meals</p><p class="text-2xl font-extrabold text-stone-900 mt-1">{{ $impact['meals'] }}</p></div>
        <div class="sofra-card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Streak (Cur / Best)</p><p class="text-2xl font-extrabold text-amber-600 mt-1">{{ $impact['current_streak'] }} / {{ $impact['longest_streak'] }}d</p></div>
        <div class="sofra-card p-5 col-span-2 lg:col-span-1"><p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Vs. Average</p><p class="text-2xl font-extrabold text-indigo-700 mt-1">{{ $impact['average_ratio'] }}×</p><p class="text-[11px] text-stone-400">Avg: {{ $impact['platform_avg_kg'] }} kg</p></div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="lg:col-span-2 sofra-card p-6">
            <h3 class="font-bold text-stone-900 mb-4">Monthly Food Rescued (kg)</h3>
            <canvas id="impactMonthlyChart" height="125"></canvas>
        </div>

        <div class="sofra-card p-6 flex flex-col justify-between">
            <div>
                <h3 class="font-bold text-stone-900 mb-3">Level & Badges</h3>
                <div class="flex items-center gap-3 p-4 rounded-2xl bg-emerald-50/70 border border-emerald-100">
                    <span class="text-3xl">{{ $impact['level_icon'] }}</span>
                    <div>
                        <p class="text-xl font-extrabold text-stone-900">{{ $impact['level'] }}</p>
                        <p class="text-xs text-emerald-800 font-semibold">{{ $impact['points'] }} total points</p>
                    </div>
                </div>
                @if($impact['next_level'])
                    <div class="mt-4">
                        <div class="flex justify-between text-xs text-stone-500 mb-1.5 font-medium">
                            <span>Progress to {{ $impact['next_level'] }}</span>
                            <span>{{ $impact['level_progress_pct'] }}%</span>
                        </div>
                        <div class="w-full bg-stone-200 rounded-full h-2.5 overflow-hidden">
                            <div class="bg-emerald-600 h-2.5 rounded-full transition-all" style="width: {{ $impact['level_progress_pct'] }}%"></div>
                        </div>
                    </div>
                @endif
            </div>
            <div class="mt-5 flex flex-wrap gap-2">
                @forelse($impact['badges'] as $b)
                    <span class="sofra-badge bg-emerald-50 border border-emerald-200 text-emerald-900 py-1" title="{{ $b['description'] }}">{{ $b['icon'] }} {{ $b['name'] }}</span>
                @empty
                    <p class="text-xs text-stone-500">Complete donations to unlock milestone badges.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="sofra-card p-6">
        <div class="flex items-center justify-between mb-3">
            <h3 class="font-bold text-stone-900">90-Day Donation Calendar Heatmap</h3>
            <span class="text-xs text-stone-400">Less ⬜ 🟩 🌲 More</span>
        </div>
        <div class="grid gap-1.5" style="grid-template-columns: repeat(18, minmax(0, 1fr));">
            @foreach($impact['heatmap'] as $cell)
                @php
                    $bg = match (true) {
                        $cell['count'] >= 3 => 'bg-emerald-700',
                        $cell['count'] === 2 => 'bg-emerald-500',
                        $cell['count'] === 1 => 'bg-emerald-300',
                        default => 'bg-stone-100',
                    };
                @endphp
                <div class="h-4 sm:h-5 rounded {{ $bg }}" title="{{ $cell['date'] }}: {{ $cell['count'] }} donation(s)"></div>
            @endforeach
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const trend = @json($impact['monthly_trend']);
            const ctx = document.getElementById('impactMonthlyChart');
            if (ctx && window.Chart) {
                new window.Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: trend.map(t => t.month),
                        datasets: [{
                            label: 'Food Saved (kg)',
                            data: trend.map(t => t.kg),
                            backgroundColor: '#047857',
                            borderRadius: 8,
                        }],
                    },
                    options: { responsive: true, scales: { y: { beginAtZero: true } } }
                });
            }
        });
    </script>
</x-app-layout>
