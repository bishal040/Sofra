<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">এনজিও বাল্ক সংগ্রহ স্টপসমূহ</h1>
                <p class="text-sm text-tgtg-muted">আসন্ন এনজিও পিকআপগুলো ২৪ ঘণ্টা আগেই নিশ্চিত বা প্রত্যাখ্যান করুন।</p>
            </div>
            <form method="POST" action="{{ route('ngo.donor.opt_in') }}" class="flex items-center gap-3">
                @csrf
                <label class="inline-flex items-center gap-2 text-base text-tgtg-ink cursor-pointer">
                    <input type="checkbox" name="ngo_opt_in" value="1" @checked(auth()->user()->ngo_opt_in) class="w-4 h-4 rounded border-[#c8d0d0] text-tgtg-teal">
                    <span>এনজিও রুটে যুক্ত হোন</span>
                </label>
                <button type="submit" class="ui-btn-sm bg-tgtg-teal text-white hover:bg-tgtg-emerald">সংরক্ষণ করুন</button>
            </form>
        </div>
    </x-slot>

    <div class="space-y-4">
        @forelse($stops as $stop)
            <div class="ui-card ui-card-body flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-1">
                    <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">{{ $stop->occurrence->schedule->ngo->organization_name ?? 'এনজিও রুট' }} — {{ $stop->occurrence->schedule->name }}</h2>
                    <p class="text-base text-tgtg-muted">নির্ধারিত সময়: {{ $stop->occurrence->scheduled_at->format('M d, Y H:i') }} · অবস্থা: <strong>{{ $stop->status->label() }}</strong></p>
                    @if($stop->verificationCode)
                        <p class="text-base text-tgtg-ink">স্টপ যাচাইকরণ কোড: <strong class="font-mono text-tgtg-teal-dark">{{ $stop->verificationCode->code }}</strong></p>
                    @endif
                </div>
                @if($stop->status->value === 'awaiting_confirmation')
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                        <form method="POST" action="{{ route('ngo.donor.confirm', $stop) }}" class="flex items-center gap-2">
                            @csrf
                            <input type="hidden" name="action" value="confirm">
                            <input type="number" step="0.5" name="confirmed_quantity" value="15" required class="ui-input w-28">
                            <button type="submit" class="ui-btn-primary">নিশ্চিত করুন</button>
                        </form>
                        <form method="POST" action="{{ route('ngo.donor.confirm', $stop) }}">
                            @csrf
                            <input type="hidden" name="action" value="decline">
                            <button type="submit" class="ui-btn-secondary w-full">প্রত্যাখ্যান করুন</button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <div class="ui-card p-10 text-center">
                <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">কোনো নির্ধারিত এনজিও পিকআপ স্টপ নেই</h2>
                <p class="text-base text-tgtg-muted mt-1">কোনো এনজিও আপনার অবস্থানকে সংগ্রহ রুটে যুক্ত করলে তা এখানে দেখা যাবে।</p>
            </div>
        @endforelse
    </div>
</x-app-layout>
