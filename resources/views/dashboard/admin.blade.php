<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-display font-medium text-2xl sm:text-3xl leading-tight text-tgtg-ink tracking-[-0.015em]">অ্যাডমিনিস্ট্রেটর সারসংক্ষেপ</h1>
                <p class="text-sm text-tgtg-muted mt-0.5">৩০-দিনের প্ল্যাটফর্ম চিত্র, মডারেশন তালিকা এবং বিশ্লেষণ</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.console') }}" class="ui-btn-secondary">অ্যাডমিন কনসোল</a>
                <a href="{{ route('admin.analytics') }}" class="ui-btn-primary">বিশ্লেষণ ও সিএসভি</a>
            </div>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div data-reveal data-reveal-delay="0" class="ui-card-interactive sofra-spotlight ui-card-body">
            <p class="text-xs font-medium text-tgtg-muted">মোট ব্যবহারকারী</p>
            <p class="font-display font-medium text-3xl sm:text-4xl text-tgtg-ink mt-2 tabular-nums" data-count="{{ $summary['total_users'] }}">{{ $summary['total_users'] }}</p>
        </div>
        <div data-reveal data-reveal-delay="60" class="ui-card-interactive sofra-spotlight ui-card-body">
            <p class="text-xs font-medium text-tgtg-muted">পুনর্বণ্টিত খাবার (৩০ দিন)</p>
            <p class="font-display font-medium text-3xl sm:text-4xl text-tgtg-teal mt-2 tabular-nums" data-count="{{ $summary['kg_redistributed'] }}" data-count-decimals="1" data-count-suffix=" কেজি">{{ $summary['kg_redistributed'] }} কেজি</p>
        </div>
        <div data-reveal data-reveal-delay="120" class="ui-card-interactive sofra-spotlight ui-card-body">
            <p class="text-xs font-medium text-tgtg-muted">মডারেশন তালিকা</p>
            <p class="font-display font-medium text-3xl sm:text-4xl text-[#9A4E16] mt-2 tabular-nums" data-count="{{ $summary['moderation_queue_depth'] }}">{{ $summary['moderation_queue_depth'] }}</p>
        </div>
        <div data-reveal data-reveal-delay="180" class="ui-card-interactive sofra-spotlight ui-card-body">
            <p class="text-xs font-medium text-tgtg-muted">চলমান অভিযোগ / ঘটনা</p>
            <p class="font-display font-medium text-3xl sm:text-4xl text-tgtg-coral mt-2 tabular-nums">{{ $summary['open_disputes'] }} / {{ $summary['open_incidents'] }}</p>
        </div>
    </div>
</x-app-layout>
