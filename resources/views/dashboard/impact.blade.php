<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-display font-medium text-2xl sm:text-3xl leading-tight text-tgtg-ink tracking-[-0.015em]">দাতার প্রভাব প্রতিবেদন</h1>
                <p class="text-sm text-tgtg-muted mt-0.5">১ ঘণ্টা ক্যাশ করা · সর্বশেষ হালনাগাদ {{ \Illuminate\Support\Carbon::parse($impact['refreshed_at'])->diffForHumans() }}</p>
            </div>
            <a href="{{ route('dashboard.impact', ['refresh' => 1]) }}" class="ui-btn-secondary self-start sm:self-auto">তথ্য রিফ্রেশ করুন</a>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        <div data-reveal data-reveal-delay="0" class="ui-card-interactive sofra-spotlight ui-card-body">
            <p class="text-xs font-medium text-tgtg-muted">বাঁচানো খাবার</p>
            <p class="font-display font-medium text-3xl text-tgtg-teal mt-2 tabular-nums" data-count="{{ $impact['food_saved_kg'] }}" data-count-decimals="1" data-count-suffix=" কেজি">{{ $impact['food_saved_kg'] }} কেজি</p>
        </div>
        <div data-reveal data-reveal-delay="50" class="ui-card-interactive sofra-spotlight ui-card-body">
            <p class="text-xs font-medium text-tgtg-muted">CO₂e নিঃসরণ রোধ</p>
            <p class="font-display font-medium text-3xl text-tgtg-emerald mt-2 tabular-nums" data-count="{{ $impact['co2_saved_kg'] }}" data-count-decimals="1" data-count-suffix=" কেজি">{{ $impact['co2_saved_kg'] }} কেজি</p>
        </div>
        <div data-reveal data-reveal-delay="100" class="ui-card-interactive sofra-spotlight ui-card-body">
            <p class="text-xs font-medium text-tgtg-muted">সমতুল্য খাবার (বেলা)</p>
            <p class="font-display font-medium text-3xl text-tgtg-ink mt-2 tabular-nums" data-count="{{ $impact['meals'] }}">{{ $impact['meals'] }}</p>
        </div>
        <div data-reveal data-reveal-delay="150" class="ui-card-interactive sofra-spotlight ui-card-body">
            <p class="text-xs font-medium text-tgtg-muted">ধারাবাহিকতা (বর্তমান / সেরা)</p>
            <p class="font-display font-medium text-3xl text-tgtg-ink mt-2 tabular-nums">{{ $impact['current_streak'] }} / {{ $impact['longest_streak'] }} দিন</p>
        </div>
        <div data-reveal data-reveal-delay="200" class="ui-card-interactive sofra-spotlight ui-card-body">
            <p class="text-xs font-medium text-tgtg-muted">প্ল্যাটফর্ম গড়ের তুলনায়</p>
            <p class="font-display font-medium text-3xl text-tgtg-ink mt-2 tabular-nums">{{ $impact['average_ratio'] }}×</p>
            <p class="text-xs text-tgtg-muted mt-1 tabular-nums">গড় {{ $impact['platform_avg_kg'] }} কেজি</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
        <div data-reveal class="lg:col-span-2 ui-card ui-card-body">
            <h2 class="font-display font-medium text-xl text-tgtg-ink mb-4">মাসিক উদ্ধারকৃত খাবার (কেজি)</h2>
            <canvas id="impactMonthlyChart" height="125"></canvas>
        </div>

        <div data-reveal data-reveal-delay="90" class="ui-card ui-card-body flex flex-col justify-between space-y-5">
            <div>
                <h2 class="font-display font-medium text-xl text-tgtg-ink mb-4">লেভেল ও ব্যাজ</h2>
                <div class="p-4 rounded-xl bg-tgtg-cream border border-[#182220]/[0.08]">
                    <p class="font-display font-medium text-2xl text-tgtg-teal">{{ $impact['level'] }}</p>
                    <p class="text-sm text-tgtg-muted mt-0.5 tabular-nums">মোট {{ $impact['points'] }} পয়েন্ট</p>
                </div>
                @if($impact['next_level'])
                    <div class="mt-4">
                        <div class="flex justify-between text-xs text-tgtg-muted mb-2 font-medium tabular-nums">
                            <span>{{ $impact['next_level'] }} লেভেলে অগ্রগতি</span>
                            <span>{{ $impact['level_progress_pct'] }}%</span>
                        </div>
                        <div class="sofra-route-rail h-2">
                            <div class="sofra-route-rail-fill" style="width: {{ $impact['level_progress_pct'] }}%"></div>
                        </div>
                    </div>
                @endif
            </div>
            <div class="flex flex-wrap gap-2">
                @forelse($impact['badges'] as $b)
                    <span class="ui-badge-green" title="{{ $b['description'] }}">{{ $b['name'] }}</span>
                @empty
                    <p class="text-sm text-tgtg-muted">মাইলফলক ব্যাজ অর্জন করতে খাবার দান সম্পন্ন করুন।</p>
                @endforelse
            </div>
        </div>
    </div>

    <div data-reveal class="ui-card ui-card-body">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h2 class="font-display font-medium text-xl text-tgtg-ink">৯০-দিনের দান কার্যক্রম</h2>
            <span class="font-mono text-xs text-tgtg-muted">১টি ঘর = ১ দিন</span>
        </div>
        <div class="grid grid-cols-10 sm:grid-cols-15 md:grid-cols-18 gap-1.5">
            @foreach($impact['heatmap'] as $cell)
                @php
                    $bg = match (true) {
                        $cell['count'] >= 3 => 'bg-tgtg-teal',
                        $cell['count'] === 2 => 'bg-tgtg-emerald',
                        $cell['count'] === 1 => 'bg-tgtg-mint',
                        default => 'bg-[#EAE5DC]',
                    };
                @endphp
                <div class="h-5 rounded {{ $bg }} transition-transform duration-150 hover:scale-110" title="{{ $cell['date'] }}: {{ $cell['count'] }}টি দান"></div>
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
                            label: 'বাঁচানো খাবার (কেজি)',
                            data: trend.map(t => t.kg),
                            backgroundColor: '#123C35',
                            hoverBackgroundColor: '#196B57',
                            borderRadius: 6,
                        }],
                    },
                    options: {
                        responsive: true,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { grid: { display: false } },
                            y: { beginAtZero: true, grid: { color: 'rgba(24, 34, 32, 0.06)' } }
                        }
                    }
                });
            }
        });
    </script>
</x-app-layout>
