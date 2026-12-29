<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <p class="text-sm font-semibold text-tgtg-teal">সংগ্রহ #{{ $claim->id }}</p>
                <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">{{ $claim->listing->title }}</h1>
                <p class="text-sm text-tgtg-muted">{{ $claim->quantity_claimed }} {{ $claim->listing->unit }} · পিকআপের সময়সীমা: {{ $claim->pickup_deadline->format('M d, Y H:i') }}</p>
            </div>
            <span class="ui-badge-green self-start sm:self-auto">{{ $claim->status->label() }}</span>
        </div>
    </x-slot>

    @php
        $user = auth()->user();
        $isDonor = $user->id === $claim->listing->user_id;
        $isClaimant = $user->id === $claim->user_id;
        $delivery = $claim->deliveryAssignment;
        $isVolunteer = $delivery && $delivery->volunteer_id === $user->id;
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-8 space-y-5">
            <!-- Flat Handoff Verification Card -->
            <div class="ui-card ui-card-body space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#e3e8e8] pb-3">
                    <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">হস্তান্তর যাচাইকরণ</h2>
                    <span class="text-sm text-tgtg-muted">৬-অঙ্কের কোড নিশ্চিতকরণ</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-base">
                    <div class="rounded-lg bg-tgtg-cream border border-[#e3e8e8] p-3.5">
                        <span class="text-sm text-tgtg-muted block">দাতা</span>
                        <strong class="text-tgtg-ink">{{ $claim->listing->donor->name }}</strong>
                    </div>
                    <div class="rounded-lg bg-tgtg-cream border border-[#e3e8e8] p-3.5">
                        <span class="text-sm text-tgtg-muted block">গ্রহীতা</span>
                        <strong class="text-tgtg-ink">{{ $claim->claimant->name }}</strong>
                    </div>
                    <div class="rounded-lg bg-tgtg-cream border border-[#e3e8e8] p-3.5">
                        <span class="text-sm text-tgtg-muted block">পিকআপের ঠিকানা</span>
                        <strong class="text-tgtg-ink text-sm">{{ $canViewExact ? $claim->listing->address : 'নিশ্চিতকরণের পর দেখানো হবে' }}</strong>
                    </div>
                </div>

                @if($delivery)
                    <div class="rounded-lg bg-sky-50 border border-sky-200 p-4 text-base text-sky-950 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <span><strong>স্বেচ্ছাসেবক ডেলিভারি:</strong> {{ $delivery->status->label() }} @if($delivery->volunteer) ({{ $delivery->volunteer->name }}) @endif</span>
                        @if($delivery->dropoff_address)
                            <span class="text-sm text-sky-900">ডেলিভারি ঠিকানা: {{ $delivery->dropoff_address }}</span>
                        @endif
                    </div>
                @endif

                @if($isClaimant && $claim->verificationCode)
                    <div class="rounded-2xl bg-tgtg-forest text-tgtg-cream p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border border-[#0f5250]">
                        <div>
                            <p class="tgtg-pretitle text-tgtg-mint">{{ $delivery ? 'ডেলিভারি কোড B — স্বেচ্ছাসেবককে দেখান' : 'পিকআপ কোড — দাতাকে দেখান' }}</p>
                            <p class="text-4xl sm:text-5xl font-mono font-bold tracking-[0.22em] text-tgtg-yellow mt-1.5">{{ $claim->verificationCode->code }}</p>
                            <p class="text-sm text-[#c8d0d0] mt-1.5">যাচাইকরণ চেষ্টা ব্যবহৃত হয়েছে: {{ $claim->verificationCode->attempts }} / ৫</p>
                        </div>
                        <div>
                            @if($claim->isActive() && !$claim->recipient_confirmed_at)
                                <form method="POST" action="{{ route('handoff.confirm_receipt', $claim) }}">
                                    @csrf
                                    <button type="submit" class="ui-btn-mint w-full sm:w-auto">প্রাপ্তি স্বীকার করুন</button>
                                </form>
                            @elseif($claim->recipient_confirmed_at)
                                <span class="ui-badge bg-tgtg-teal text-tgtg-mint border border-[#0f5250]">{{ $claim->recipient_confirmed_at->format('H:i') }} সময়ে প্রাপ্তি স্বীকৃত</span>
                            @endif
                        </div>
                    </div>
                @endif

                @if($isVolunteer && $delivery?->pickupCode && in_array($delivery->status->value, ['accepted', 'en_route']))
                    <div class="rounded-2xl bg-tgtg-forest text-tgtg-cream p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border border-[#0f5250]">
                        <div>
                            <p class="tgtg-pretitle text-tgtg-mint">স্বেচ্ছাসেবক পিকআপ কোড A — দাতাকে দেখান</p>
                            <p class="text-4xl font-mono font-bold tracking-[0.22em] text-tgtg-yellow mt-1.5">{{ $delivery->pickupCode->code }}</p>
                        </div>
                        @if($delivery->status->value === 'accepted')
                            <form method="POST" action="{{ route('volunteer.en_route', $delivery) }}">
                                @csrf
                                <button type="submit" class="ui-btn-mint w-full sm:w-auto">পথে আছি হিসেবে চিহ্নিত করুন</button>
                            </form>
                        @endif
                    </div>
                @endif

                @if($isDonor && $claim->isActive() && !$delivery)
                    <form method="POST" action="{{ route('handoff.verify_direct', $claim) }}" class="flex flex-col sm:flex-row gap-3 pt-2">
                        @csrf
                        <input type="text" name="code" maxlength="6" required placeholder="৬-অঙ্কের কোড লিখুন" class="ui-input font-mono tracking-widest sm:max-w-xs">
                        <button type="submit" class="ui-btn-primary">পিকআপ হস্তান্তর নিশ্চিত করুন</button>
                    </form>
                @endif

                @if($isDonor && $delivery && in_array($delivery->status->value, ['accepted', 'en_route']))
                    <form method="POST" action="{{ route('handoff.verify_pickup', $delivery) }}" class="flex flex-col sm:flex-row gap-3 pt-2">
                        @csrf
                        <input type="text" name="code" maxlength="6" required placeholder="স্বেচ্ছাসেবকের কোড A লিখুন" class="ui-input font-mono tracking-widest sm:max-w-xs">
                        <button type="submit" class="ui-btn-primary">স্বেচ্ছাসেবক পিকআপ যাচাই করুন (কোড A)</button>
                    </form>
                @endif

                @if($isVolunteer && $delivery->status->value === 'picked_up')
                    <form method="POST" action="{{ route('handoff.verify_delivery', $delivery) }}" class="flex flex-col sm:flex-row gap-3 pt-2">
                        @csrf
                        <input type="text" name="code" maxlength="6" required placeholder="গ্রহীতার কোড B লিখুন" class="ui-input font-mono tracking-widest sm:max-w-xs">
                        <button type="submit" class="ui-btn-primary">ডেলিভারি নিশ্চিত করুন (কোড B)</button>
                    </form>
                @endif

                @if($isClaimant && $claim->isActive())
                    <form method="POST" action="{{ route('claims.cancel', $claim) }}" class="pt-3 border-t border-[#e3e8e8]">
                        @csrf
                        <button type="submit" class="text-sm font-semibold text-red-600 hover:underline">এই সংগ্রহটি বাতিল করুন</button>
                    </form>
                @endif
            </div>

            <!-- In-platform Polling Chat -->
            @if($claim->chatThread)
                <div class="ui-card ui-card-body space-y-3"
                     x-data="{
                        messages: @js($claim->chatThread->messages->map(fn($m) => ['id'=>$m->id,'sender_name'=>$m->sender?->display_name ?: $m->sender?->name,'body'=>$m->body,'redacted'=>(bool)$m->redacted,'sent_at'=>$m->sent_at->format('H:i'),'is_mine'=>$m->sender_id === auth()->id()])),
                        readOnly: @js((bool) $claim->chatThread->read_only),
                        body: '',
                        sending: false,
                        poll() {
                            const lastId = this.messages.length ? this.messages[this.messages.length - 1].id : 0;
                            fetch('{{ route('messages.index', $claim->chatThread) }}?after_id=' + lastId)
                                .then(r => r.ok ? r.json() : null)
                                .then(d => {
                                    if (!d) return;
                                    this.readOnly = d.read_only;
                                    d.messages.forEach(m => { if (!this.messages.some(x => x.id === m.id)) this.messages.push(m); });
                                }).catch(() => {});
                        },
                        send() {
                            if (!this.body.trim() || this.sending || this.readOnly) return;
                            this.sending = true;
                            fetch('{{ route('messages.store', $claim->chatThread) }}', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                                body: JSON.stringify({ body: this.body })
                            })
                            .then(r => r.json())
                            .then(m => { if (m.id) { this.messages.push(m); this.body = ''; } })
                            .finally(() => this.sending = false);
                        }
                     }"
                     x-init="setInterval(() => poll(), 5000)">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">সংগ্রহ চ্যাট</h2>
                        <span class="text-sm text-tgtg-muted">ফোন নম্বর, ইমেইল এবং ওয়েব লিংক স্বয়ংক্রিয়ভাবে গোপন রাখা হয়</span>
                    </div>

                    <div class="space-y-3 max-h-80 overflow-y-auto rounded-lg border border-[#e3e8e8] p-4 bg-tgtg-cream">
                        <template x-if="messages.length === 0">
                            <p class="text-base text-tgtg-muted text-center py-8">এখনও কোনো বার্তা নেই। এখানে পিকআপের বিস্তারিত সমন্বয় করুন।</p>
                        </template>
                        <template x-for="m in messages" :key="m.id">
                            <div :class="m.is_mine ? 'flex justify-end' : 'flex justify-start'">
                                <div class="max-w-[85%] rounded-lg px-4 py-2.5 text-base" :class="m.is_mine ? 'bg-tgtg-teal text-white' : 'bg-white border border-[#e3e8e8] text-tgtg-ink'">
                                    <p class="text-xs mb-1" :class="m.is_mine ? 'text-tgtg-mint-soft' : 'text-tgtg-muted'" x-text="m.sender_name + ' · ' + m.sent_at"></p>
                                    <p x-text="m.body"></p>
                                </div>
                            </div>
                        </template>
                    </div>

                    <template x-if="readOnly">
                        <p class="text-sm text-tgtg-muted bg-tgtg-cream-alt rounded-lg px-4 py-3 border border-[#e3e8e8]">সংগ্রহটি সম্পন্ন হওয়ায় এই চ্যাটটি এখন শুধু পড়ার জন্য খোলা আছে (৯০ দিন সংরক্ষিত থাকবে)।</p>
                    </template>
                    <template x-if="!readOnly">
                        <form @submit.prevent="send()" class="flex flex-col sm:flex-row gap-2.5">
                            <input type="text" x-model="body" maxlength="1000" placeholder="বার্তা লিখুন..." class="ui-input flex-1">
                            <button type="submit" :disabled="sending" class="ui-btn-primary">বার্তা পাঠান</button>
                        </form>
                    </template>
                </div>
            @endif
        </div>

        <div class="lg:col-span-4 space-y-5">
            @if($claim->status->value === 'fulfilled')
                @php
                    $targetUser = $isDonor ? $claim->claimant : $claim->listing->donor;
                    $alreadyRated = $claim->ratings->where('rater_id', $user->id)->where('rated_id', $targetUser->id)->isNotEmpty();
                @endphp
                <div class="ui-card ui-card-body space-y-3">
                    <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">{{ $targetUser->name }}-কে রেটিং দিন</h2>
                    @if($alreadyRated)
                        <p class="text-base text-tgtg-teal font-medium">এই হস্তান্তরের জন্য আপনার রেটিং জমা দেওয়া হয়েছে।</p>
                    @else
                        <form method="POST" action="{{ route('ratings.store', $claim) }}" class="space-y-3">
                            @csrf
                            <input type="hidden" name="rated_id" value="{{ $targetUser->id }}">
                            <div>
                                <label class="ui-label">রেটিং</label>
                                <select name="score" required class="ui-select">
                                    <option value="5">৫ স্টার — চমৎকার</option>
                                    <option value="4">৪ স্টার — ভালো</option>
                                    <option value="3">৩ স্টার — মোটামুটি</option>
                                    <option value="2">২ স্টার — খারাপ</option>
                                    <option value="1">১ স্টার — খুবই খারাপ</option>
                                </select>
                            </div>
                            <div>
                                <label class="ui-label">মতামত (ঐচ্ছিক)</label>
                                <textarea name="feedback" maxlength="500" rows="2" placeholder="সর্বোচ্চ ৫০০ অক্ষর..." class="ui-input"></textarea>
                            </div>
                            <button type="submit" class="ui-btn-primary w-full">রেটিং জমা দিন</button>
                        </form>
                    @endif
                </div>
            @endif

            <div class="ui-card ui-card-body" x-data="{ open: false }">
                <button @click="open = !open" type="button" class="text-base font-bold text-red-700 hover:underline">সংগ্রহ সংক্রান্ত অভিযোগ দায়ের করুন</button>
                <form x-show="open" x-cloak method="POST" action="{{ route('disputes.store', $claim) }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="ui-label">কারণ</label>
                        <select name="reason_category" required class="ui-select">
                            <option value="no_show">নির্ধারিত সময়ে উপস্থিত হননি</option>
                            <option value="spoiled_food">নষ্ট খাবার</option>
                            <option value="wrong_quantity">ভুল পরিমাণ</option>
                            <option value="misrepresented">ভুল তথ্য প্রদান</option>
                            <option value="rude_conduct">অসদাচরণ</option>
                            <option value="other">অন্যান্য</option>
                        </select>
                    </div>
                    <div>
                        <label class="ui-label">বিবরণ</label>
                        <textarea name="description" rows="3" required placeholder="কী ঘটেছে তা বিস্তারিত লিখুন (৪৮ ঘণ্টার মধ্যে)..." class="ui-input"></textarea>
                    </div>
                    <div>
                        <label class="ui-label">প্রমাণের ছবি (সর্বোচ্চ ৩টি)</label>
                        <input type="file" name="photos[]" multiple accept="image/*" class="block text-sm text-[#3d4848]">
                    </div>
                    <button type="submit" class="ui-btn-danger w-full">অভিযোগ জমা দিন</button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
