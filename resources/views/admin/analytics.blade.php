<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div>
                <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">প্ল্যাটফর্ম বিশ্লেষণ ড্যাশবোর্ড</h1>
                <p class="text-sm text-tgtg-muted">তারিখের পরিসর: {{ $start }} থেকে {{ $end }} · CSV হিসেবে রপ্তানিযোগ্য</p>
            </div>
            <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5">
                <form method="GET" action="{{ route('admin.analytics') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <input type="date" name="start_date" value="{{ $start }}" class="ui-input sm:w-44">
                    <span class="hidden sm:inline text-tgtg-muted">থেকে</span>
                    <input type="date" name="end_date" value="{{ $end }}" class="ui-input sm:w-44">
                    <button type="submit" class="ui-btn-secondary">ফিল্টার প্রয়োগ করুন</button>
                </form>
                <a href="{{ route('admin.analytics.export', ['start_date' => $start, 'end_date' => $end]) }}" class="ui-btn-primary">CSV রপ্তানি করুন</a>
            </div>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-5">
        <div class="ui-card ui-card-body"><p class="text-sm font-medium text-tgtg-muted">মোট ব্যবহারকারী</p><p class="text-2xl sm:font-display font-black text-4xl leading-none text-tgtg-teal mt-1">{{ $summary['total_users'] }}</p></div>
        <div class="ui-card ui-card-body"><p class="text-sm font-medium text-tgtg-muted">তালিকা / মেয়াদোত্তীর্ণ</p><p class="text-2xl sm:font-display font-black text-4xl leading-none text-tgtg-teal mt-1">{{ $summary['total_listings'] }} <span class="text-base font-medium text-tgtg-muted">/ {{ $summary['expired_listings'] }}</span></p></div>
        <div class="ui-card ui-card-body"><p class="text-sm font-medium text-tgtg-muted">দাবির হার</p><p class="text-2xl sm:font-display font-black text-4xl leading-none text-tgtg-teal mt-1">{{ $summary['claim_rate_pct'] }}%</p></div>
        <div class="ui-card ui-card-body"><p class="text-sm font-medium text-tgtg-muted">পুনর্বণ্টিত খাদ্য</p><p class="text-2xl sm:font-display font-black text-4xl leading-none text-tgtg-teal mt-1">{{ $summary['kg_redistributed'] }} কেজি</p></div>
        <div class="ui-card ui-card-body"><p class="text-sm font-medium text-tgtg-muted">গড় দাবি করার সময়</p><p class="text-2xl sm:font-display font-black text-4xl leading-none text-tgtg-teal mt-1">{{ $summary['avg_time_to_claim_minutes'] }} মিনিট</p></div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-5">
        <div class="ui-card ui-card-body">
            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal mb-3">ভূমিকা অনুযায়ী ব্যবহারকারী</h2>
            <canvas id="usersRoleChart" height="150"></canvas>
        </div>
        <div class="ui-card ui-card-body">
            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal mb-3">পয়েন্ট স্তর বিভাজন</h2>
            <canvas id="levelDistChart" height="150"></canvas>
        </div>
        <div class="ui-card ui-card-body">
            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal mb-3">দৈনিক তালিকা বনাম দাবি</h2>
            <canvas id="dailyTrendsChart" height="150"></canvas>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-5">
        <div class="ui-card ui-card-body">
            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal mb-3">শীর্ষ দাতাবৃন্দ</h2>
            <ul class="divide-y divide-[#e3e8e8] text-base">
                @forelse($summary['top_donors'] ?? [] as $td)
                    <li class="py-3 flex justify-between"><span>{{ $td['name'] }} <span class="text-sm text-tgtg-muted capitalize">({{ $td['donor_type'] }})</span></span><strong class="font-mono text-tgtg-teal">{{ $td['points'] }} পয়েন্ট</strong></li>
                @empty
                    <li class="py-3 text-tgtg-muted">এখনো কোনো দাতার পয়েন্ট নথিভুক্ত হয়নি।</li>
                @endforelse
            </ul>
        </div>
        <div class="ui-card ui-card-body">
            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal mb-3">সবচেয়ে সক্রিয় গ্রহীতা</h2>
            <ul class="divide-y divide-[#e3e8e8] text-base">
                @forelse($summary['top_recipients'] ?? [] as $tr)
                    <li class="py-3 flex justify-between"><span>{{ $tr['name'] }}</span><strong class="font-mono text-tgtg-ink">{{ $tr['fulfilled_claims'] }} সম্পন্ন</strong></li>
                @empty
                    <li class="py-3 text-tgtg-muted">এই পরিসরে কোনো সম্পন্ন দাবি নেই।</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="ui-card ui-card-body">
        <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal mb-2">ভৌগোলিক ঘনত্বের হিটম্যাপ (আনুমানিক এলাকা)</h2>
        <div id="densityMap" class="w-full h-80 rounded-lg border border-[#e3e8e8] overflow-hidden"></div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const roleData = @json($summary['users_by_role']);
            const levelData = @json($summary['point_distribution']);
            const geoDensity = @json($summary['geo_density']);
            const roleLabels = { donor: 'দাতা', recipient: 'গ্রহীতা', volunteer: 'স্বেচ্ছাসেবক', ngo: 'এনজিও', admin: 'অ্যাডমিন' };

            if (window.Chart) {
                new window.Chart(document.getElementById('usersRoleChart'), {
                    type: 'doughnut',
                    data: {
                        labels: Object.keys(roleData).map(k => roleLabels[k] || k),
                        datasets: [{ data: Object.values(roleData), backgroundColor: ['#00615f', '#252d2d', '#fdaf7d', '#03a97b', '#ff7973'] }]
                    }
                });

                new window.Chart(document.getElementById('levelDistChart'), {
                    type: 'bar',
                    data: {
                        labels: levelData.map(x => x.level),
                        datasets: [{ label: 'ব্যবহারকারী', data: levelData.map(x => x.users), backgroundColor: '#00615f', borderRadius: 6 }]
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
                            { label: 'তালিকা', data: days.map(d => dl[d] || 0), borderColor: '#00615f', tension: 0.25 },
                            { label: 'দাবি', data: days.map(d => dc[d] || 0), borderColor: '#252d2d', tension: 0.25 },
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
                        color: '#00615f',
                        fillColor: '#67d695',
                        fillOpacity: 0.45
                    }).bindPopup(`${pt.count}টি তালিকা`).addTo(map);
                });
            }
        });
    </script>
</x-app-layout>
