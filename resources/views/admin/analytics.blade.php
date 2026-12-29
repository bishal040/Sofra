<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-stone-900 tracking-tight">Platform Analytics Dashboard</h2>
                <p class="text-xs text-stone-500 mt-0.5">Range: {{ $start }} to {{ $end }} · Exportable to CSV</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('admin.analytics') }}" class="flex flex-wrap items-center gap-2 text-xs">
                    <input type="date" name="start_date" value="{{ $start }}" class="sofra-input w-auto py-1.5 min-h-[38px] text-xs">
                    <span class="text-stone-400">to</span>
                    <input type="date" name="end_date" value="{{ $end }}" class="sofra-input w-auto py-1.5 min-h-[38px] text-xs">
                    <button type="submit" class="sofra-btn-secondary min-h-[38px] py-1.5">Apply</button>
                </form>
                <a href="{{ route('admin.analytics.export', ['start_date' => $start, 'end_date' => $end]) }}" class="sofra-btn-primary min-h-[38px] py-1.5">⬇ Export CSV</a>
            </div>
        </div>
    </x-slot>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        <div class="sofra-card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Total Users</p><p class="text-2xl font-extrabold text-stone-900 mt-1">{{ $summary['total_users'] }}</p></div>
        <div class="sofra-card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Listings / Expired</p><p class="text-2xl font-extrabold text-stone-900 mt-1">{{ $summary['total_listings'] }} <span class="text-sm font-medium text-stone-400">/ {{ $summary['expired_listings'] }}</span></p></div>
        <div class="sofra-card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Claim Rate</p><p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $summary['claim_rate_pct'] }}%</p></div>
        <div class="sofra-card p-5"><p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Food Rescued</p><p class="text-2xl font-extrabold text-teal-700 mt-1">{{ $summary['kg_redistributed'] }} kg</p></div>
        <div class="sofra-card p-5 col-span-2 lg:col-span-1"><p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Avg Time-to-Claim</p><p class="text-2xl font-extrabold text-amber-600 mt-1">{{ $summary['avg_time_to_claim_minutes'] }} min</p></div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="sofra-card p-5">
            <h3 class="font-bold text-stone-900 mb-3">Users by Role</h3>
            <canvas id="usersRoleChart" height="150"></canvas>
        </div>
        <div class="sofra-card p-5">
            <h3 class="font-bold text-stone-900 mb-3">Point Level Distribution</h3>
            <canvas id="levelDistChart" height="150"></canvas>
        </div>
        <div class="sofra-card p-5">
            <h3 class="font-bold text-stone-900 mb-3">Daily Listings vs. Claims</h3>
            <canvas id="dailyTrendsChart" height="150"></canvas>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <div class="sofra-card p-5">
            <h3 class="font-bold text-stone-900 mb-3">Top Donors</h3>
            <ul class="divide-y divide-stone-100 text-sm">
                @forelse($summary['top_donors'] ?? [] as $td)
                    <li class="py-2.5 flex justify-between"><span>{{ $td['name'] }} <span class="text-xs text-stone-400 capitalize">({{ $td['donor_type'] }})</span></span><strong class="font-mono text-emerald-700">{{ $td['points'] }} pts</strong></li>
                @empty
                    <li class="py-3 text-stone-500 text-xs">No donor points yet.</li>
                @endforelse
            </ul>
        </div>
        <div class="sofra-card p-5">
            <h3 class="font-bold text-stone-900 mb-3">Most Active Recipients</h3>
            <ul class="divide-y divide-stone-100 text-sm">
                @forelse($summary['top_recipients'] ?? [] as $tr)
                    <li class="py-2.5 flex justify-between"><span>{{ $tr['name'] }}</span><strong class="font-mono text-stone-800">{{ $tr['fulfilled_claims'] }} fulfilled</strong></li>
                @empty
                    <li class="py-3 text-stone-500 text-xs">No fulfilled claims in this range.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="sofra-card p-5">
        <h3 class="font-bold text-stone-900 mb-2">Geographic Density Heatmap (Approximate Areas)</h3>
        <div id="densityMap" class="w-full h-80 rounded-2xl border border-stone-200 overflow-hidden"></div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const roleData = @json($summary['users_by_role']);
            const levelData = @json($summary['point_distribution']);
            const geoDensity = @json($summary['geo_density']);

            if (window.Chart) {
                new window.Chart(document.getElementById('usersRoleChart'), {
                    type: 'doughnut',
                    data: {
                        labels: Object.keys(roleData),
                        datasets: [{ data: Object.values(roleData), backgroundColor: ['#047857', '#0284c7', '#d97706', '#7c3aed', '#dc2626'] }]
                    }
                });

                new window.Chart(document.getElementById('levelDistChart'), {
                    type: 'bar',
                    data: {
                        labels: levelData.map(x => x.level),
                        datasets: [{ label: 'Users', data: levelData.map(x => x.users), backgroundColor: '#0d9488', borderRadius: 8 }]
                    },
                    options: { scales: { y: { beginAtZero: true } } }
                });

                const dl = @json($summary['daily_listings'] ?? []);
                const dc = @json($summary['daily_claims'] ?? []);
                const days = Array.from(new Set([...Object.keys(dl), ...Object.keys(dc)])).sort();
                new window.Chart(document.getElementById('dailyTrendsChart'), {
                    type: 'line',
                    data: {
                        labels: days,
                        datasets: [
                            { label: 'Listings', data: days.map(d => dl[d] || 0), borderColor: '#047857', tension: 0.3 },
                            { label: 'Claims', data: days.map(d => dc[d] || 0), borderColor: '#0284c7', tension: 0.3 },
                        ]
                    },
                    options: { scales: { y: { beginAtZero: true } } }
                });
            }

            if (window.L) {
                const map = window.L.map('densityMap').setView([23.8103, 90.4125], 12);
                window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(map);
                geoDensity.forEach(pt => {
                    window.L.circleMarker([pt.lat, pt.lng], {
                        radius: Math.min(35, 8 + pt.count * 4),
                        color: '#047857',
                        fillColor: '#10b981',
                        fillOpacity: 0.45
                    }).bindPopup(`${pt.count} listing(s)`).addTo(map);
                });
            }
        });
    </script>
</x-app-layout>
