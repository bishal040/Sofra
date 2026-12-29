<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">নিয়মিত অনুদানের সময়সূচী</h1>
            <p class="text-sm text-tgtg-muted">নির্ধারিত সময়ে আপনাকে নিশ্চিত, পরিবর্তন বা বাদ দেওয়ার জন্য জানানো হবে — এবং ৩০ মিনিটের মধ্যে সাড়া না দিলে তা স্বয়ংক্রিয়ভাবে প্রকাশিত হয়ে যাবে।</p>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <form method="POST" action="{{ route('schedules.store') }}" class="lg:col-span-5 ui-card ui-card-body space-y-4 self-start">
            @csrf
            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">নতুন নিয়মিত টেমপ্লেট</h2>

            <div>
                <label class="ui-label">খাবারের শিরোনাম *</label>
                <input type="text" name="title" required placeholder="যেমন: প্রতিদিনের বেকারি পাউরুটি" class="ui-input">
            </div>

            <div>
                <label class="ui-label">ক্যাটাগরি *</label>
                <select name="food_category_id" class="ui-select">
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="ui-label">পরিমাণ</label>
                    <input type="number" step="0.5" name="quantity" value="10" required class="ui-input">
                </div>
                <div>
                    <label class="ui-label">একক</label>
                    <input type="text" name="unit" value="পরিবেশন" required class="ui-input">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="ui-label">স্বয়ংক্রিয় প্রকাশের সময়</label>
                    <input type="time" name="auto_post_time" value="20:00" required class="ui-input">
                </div>
                <div>
                    <label class="ui-label">নিরাপদ সময়কাল (ঘণ্টা)</label>
                    <input type="number" step="0.5" name="safe_duration_hours" value="6" required class="ui-input">
                </div>
            </div>

            <div>
                <p class="ui-label">পুনরাবৃত্তির দিনসমূহ</p>
                <div class="flex flex-wrap gap-2">
                    @foreach([1=>'সোম',2=>'মঙ্গল',3=>'বুধ',4=>'বৃহঃ',5=>'শুক্র',6=>'শনি',7=>'রবি'] as $dNum => $dLab)
                        <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-[#e3e8e8] bg-tgtg-cream text-sm font-medium cursor-pointer">
                            <input type="checkbox" name="recurrence_days[]" value="{{ $dNum }}" @checked($dNum <= 5) class="w-4 h-4 rounded border-[#c8d0d0] text-tgtg-teal">
                            <span>{{ $dLab }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="ui-label">সংগ্রহের ঠিকানা *</label>
                <input type="text" name="address" required placeholder="সংগ্রহের ঠিকানা" class="ui-input">
                <input type="hidden" name="lat" value="{{ $defaultCenter['lat'] }}">
                <input type="hidden" name="lng" value="{{ $defaultCenter['lng'] }}">
            </div>

            <label class="flex items-center gap-2.5 text-base text-tgtg-ink cursor-pointer">
                <input type="checkbox" name="is_cooked" value="1" checked class="w-4 h-4 rounded border-[#c8d0d0] text-tgtg-teal">
                <span>রান্না করা / প্রস্তুতকৃত খাবার</span>
            </label>

            <button type="submit" class="ui-btn-primary w-full">সময়সূচী তৈরি করুন</button>
        </form>

        <div class="lg:col-span-7 space-y-4">
            @forelse($schedules as $s)
                <div class="ui-card ui-card-body space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h3 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">{{ $s->template->title }}</h3>
                            <p class="text-base text-tgtg-muted">{{ $s->template->quantity }} {{ $s->template->unit }} · প্রকাশের সময় {{ $s->auto_post_time }} · নিরাপদ {{ $s->safe_duration_hours }} ঘণ্টা</p>
                            <span class="ui-badge-slate mt-1">{{ $s->status->label() }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('schedules.toggle', $s) }}">
                                @csrf
                                <button class="ui-btn-sm border border-[#c8d0d0] bg-white text-tgtg-ink hover:bg-tgtg-cream">{{ $s->status->value === 'active' ? 'বিরতি দিন' : 'পুনরায় চালু করুন' }}</button>
                            </form>
                            <form method="POST" action="{{ route('schedules.destroy', $s) }}">
                                @csrf @method('DELETE')
                                <button class="ui-btn-sm border border-red-200 bg-tgtg-coral-soft text-red-700 hover:bg-red-100">মুছে ফেলুন</button>
                            </form>
                        </div>
                    </div>

                    @if($s->occurrences->isNotEmpty())
                        <div class="pt-3 border-t border-[#e3e8e8] space-y-2">
                            @foreach($s->occurrences as $occ)
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 rounded-lg bg-tgtg-cream border border-[#e3e8e8] p-3 text-sm">
                                    <span class="text-tgtg-ink">{{ $occ->scheduled_at->format('M d, H:i') }} — <strong>{{ $occ->status->label() }}</strong></span>
                                    @if($occ->status->value === 'awaiting_response')
                                        <div class="flex gap-2">
                                            <form method="POST" action="{{ route('schedules.respond', $occ) }}">@csrf<input type="hidden" name="action" value="confirm"><button class="ui-btn-sm bg-tgtg-teal text-white">নিশ্চিত করুন</button></form>
                                            <form method="POST" action="{{ route('schedules.respond', $occ) }}">@csrf<input type="hidden" name="action" value="skip"><button class="ui-btn-sm bg-[#e3e8e8] text-tgtg-ink">বাদ দিন</button></form>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="ui-card p-10 text-center">
                    <h3 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">এখনো কোনো নিয়মিত সময়সূচী নেই</h3>
                    <p class="text-base text-tgtg-muted mt-1">নিয়মিত উদ্বৃত্ত খাবার দান স্বয়ংক্রিয় করতে বাম দিকে একটি নিয়মিত টেমপ্লেট তৈরি করুন।</p>
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
