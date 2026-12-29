<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">স্তর ও অর্জন ব্যাজসমূহ</h1>
            <p class="text-sm text-tgtg-muted">বর্তমান স্তর: <strong class="text-tgtg-ink">{{ $user->level?->name ?? 'ব্রোঞ্জ' }}</strong> ({{ $user->total_points }} পয়েন্ট)</p>
        </div>
    </x-slot>

    <div class="ui-card ui-card-body mb-5">
        <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal mb-3">অগ্রগতির ধাপসমূহ</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            @foreach($levels as $lvl)
                <div class="p-4 rounded-lg border {{ $user->level_id === $lvl->id ? 'border-tgtg-teal bg-tgtg-mint-soft' : 'border-[#e3e8e8] bg-tgtg-cream' }}">
                    <p class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">{{ $lvl->name }}</p>
                    <p class="text-sm text-tgtg-muted mt-0.5">{{ $lvl->min_points }}{{ $lvl->max_points ? ' – '.$lvl->max_points : '+' }} পয়েন্ট</p>
                    @if($user->level_id === $lvl->id)
                        <span class="ui-badge-green mt-2">বর্তমান ধাপ</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        @foreach($badges as $b)
            @php $earned = in_array($b->id, $earnedIds); @endphp
            <div class="ui-card ui-card-body {{ $earned ? 'border-tgtg-teal' : 'opacity-70' }} flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">{{ $b->name }}</h3>
                        <span class="{{ $earned ? 'ui-badge-green' : 'ui-badge-slate' }}">{{ $earned ? 'অর্জিত' : 'লক করা' }}</span>
                    </div>
                    <p class="text-base text-tgtg-muted mt-2">{{ $b->description }}</p>
                </div>
            </div>
        @endforeach
    </div>
</x-app-layout>
