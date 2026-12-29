<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">নোটিফিকেশন ও পছন্দসমূহ</h1>
                <p class="text-sm text-tgtg-muted">অ্যাপের ভেতরের সতর্কতা, ইমেইল/এসএমএস চ্যানেল এবং নীরব সময় পরিচালনা করুন।</p>
            </div>
            <form method="POST" action="{{ route('notifications.read_all') }}">
                @csrf
                <button type="submit" class="ui-btn-secondary">সব পঠিত হিসেবে চিহ্নিত করুন</button>
            </form>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-8 ui-card divide-y divide-[#e3e8e8]">
            @forelse($notifications as $n)
                <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-3 {{ $n->read ? 'opacity-75' : 'bg-tgtg-mint-soft/40' }}">
                    <div class="space-y-1">
                        <h2 class="text-base font-bold text-tgtg-ink">{{ $n->title }}</h2>
                        <p class="text-base text-[#3d4848]">{{ $n->body }}</p>
                        <p class="text-sm text-tgtg-muted">{{ $n->created_at->diffForHumans() }} · {{ $n->delivery_state->label() }}</p>
                    </div>
                    @if(!$n->read)
                        <form method="POST" action="{{ route('notifications.read', $n) }}" class="shrink-0">
                            @csrf
                            <button type="submit" class="ui-btn-sm bg-tgtg-teal text-white hover:bg-tgtg-emerald">খুলুন</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="p-10 text-center text-base text-tgtg-muted">এখনো কোনো নোটিফিকেশন নেই।</p>
            @endforelse
            @if($notifications->hasPages())
                <div class="p-4">{{ $notifications->links() }}</div>
            @endif
        </div>

        <form method="POST" action="{{ route('notifications.preferences') }}" class="lg:col-span-4 ui-card ui-card-body space-y-4 self-start">
            @csrf
            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">চ্যানেল ও নীরব সময়</h2>
            @php $firstPref = $preferences->first(); @endphp

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="ui-label">নীরব সময় শুরু</label>
                    <input type="time" name="quiet_start" value="{{ $firstPref?->quiet_start ? substr($firstPref->quiet_start, 0, 5) : '' }}" class="ui-input">
                </div>
                <div>
                    <label class="ui-label">নীরব সময় শেষ (০৭:০০)</label>
                    <input type="time" name="quiet_end" value="{{ $firstPref?->quiet_end ? substr($firstPref->quiet_end, 0, 5) : '' }}" class="ui-input">
                </div>
            </div>

            <div class="divide-y divide-[#e3e8e8] text-base">
                @foreach($categories as $cat)
                    @php $p = $preferences->get($cat); @endphp
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <span class="capitalize font-medium text-tgtg-ink">{{ $cat }}</span>
                        <div class="flex items-center gap-4 text-sm">
                            <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="categories[{{ $cat }}][email]" value="1" @checked($p ? $p->email_enabled : true) class="w-4 h-4 rounded border-[#c8d0d0] text-tgtg-teal"> <span>ইমেইল</span></label>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="categories[{{ $cat }}][sms]" value="1" @checked($p ? $p->sms_enabled : false) class="w-4 h-4 rounded border-[#c8d0d0] text-tgtg-teal"> <span>এসএমএস</span></label>
                        </div>
                    </div>
                @endforeach
            </div>

            <button type="submit" class="ui-btn-primary w-full">পছন্দসমূহ সংরক্ষণ করুন</button>
        </form>
    </div>
</x-app-layout>
