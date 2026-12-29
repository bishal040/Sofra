<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">বিরোধ #{{ $dispute->id }}</h1>
            <a href="{{ route('disputes.index') }}" class="ui-btn-secondary self-start sm:self-auto">বিরোধসমূহে ফিরে যান</a>
        </div>
    </x-slot>

    <div class="ui-card ui-card-body space-y-4 max-w-3xl">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-base">
            <div class="p-3 rounded-lg bg-tgtg-cream border border-[#e3e8e8]"><span class="text-sm text-tgtg-muted block">অভিযোগকারী</span><strong>{{ $dispute->reporter->name }}</strong></div>
            <div class="p-3 rounded-lg bg-tgtg-cream border border-[#e3e8e8]"><span class="text-sm text-tgtg-muted block">অভিযুক্ত</span><strong>{{ $dispute->respondent->name }}</strong></div>
            <div class="p-3 rounded-lg bg-tgtg-cream border border-[#e3e8e8]"><span class="text-sm text-tgtg-muted block">অবস্থা</span><strong>{{ $dispute->status->label() }}</strong></div>
        </div>

        <div class="text-base space-y-2">
            <p><strong class="text-tgtg-ink">কারণ:</strong> <span class="capitalize">{{ str_replace('_', ' ', $dispute->reason_category) }}</span></p>
            <p class="text-[#3d4848] leading-relaxed">{{ $dispute->description }}</p>
        </div>

        @if($dispute->evidence->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                @foreach($dispute->evidence as $ev)
                    <img src="{{ asset('storage/'.$ev->file_path) }}" alt="প্রমাণ" class="rounded-lg border border-[#e3e8e8] h-40 w-full object-cover">
                @endforeach
            </div>
        @endif

        @if($dispute->resolution)
            <div class="p-4 rounded-lg bg-tgtg-mint-soft border border-[#a9dfc0] text-base text-tgtg-deep space-y-1">
                <p><strong>অ্যাডমিনের সিদ্ধান্ত:</strong> {{ $dispute->resolution->label() }} · <strong>পদক্ষেপ:</strong> {{ $dispute->consequence?->label() }}</p>
                <p>{{ $dispute->resolution_note }}</p>
            </div>
        @endif
    </div>
</x-app-layout>
