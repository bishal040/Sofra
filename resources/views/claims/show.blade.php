<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Claim #{{ $claim->id }}</p>
                <h2 class="text-xl sm:text-2xl font-extrabold text-stone-900 tracking-tight">{{ $claim->listing->title }}</h2>
                <p class="text-xs sm:text-sm text-stone-500 mt-0.5">{{ $claim->quantity_claimed }} {{ $claim->listing->unit }} · Pickup by {{ $claim->pickup_deadline->format('M d, Y H:i') }}</p>
            </div>
            <span class="sofra-badge px-3.5 py-1.5 text-sm bg-emerald-100 text-emerald-900">{{ $claim->status->label() }}</span>
        </div>
    </x-slot>

    @php
        $user = auth()->user();
        $isDonor = $user->id === $claim->listing->user_id;
        $isClaimant = $user->id === $claim->user_id;
        $delivery = $claim->deliveryAssignment;
        $isVolunteer = $delivery && $delivery->volunteer_id === $user->id;
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-8 space-y-5">
            <!-- Handoff Verification Ticket -->
            <div class="sofra-card p-5 sm:p-6 space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-stone-100">
                    <h3 class="font-bold text-stone-900">Handoff Verification</h3>
                    <span class="text-xs text-stone-500">Dual-party 6-digit confirmation</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="rounded-xl bg-stone-50 p-3 border border-stone-100">
                        <span class="text-stone-500 block">Donor</span>
                        <strong class="text-stone-900 text-sm">{{ $claim->listing->donor->name }}</strong>
                    </div>
                    <div class="rounded-xl bg-stone-50 p-3 border border-stone-100">
                        <span class="text-stone-500 block">Claimant</span>
                        <strong class="text-stone-900 text-sm">{{ $claim->claimant->name }}</strong>
                    </div>
                    <div class="rounded-xl bg-stone-50 p-3 border border-stone-100">
                        <span class="text-stone-500 block">Pickup Address</span>
                        <strong class="text-stone-900 text-xs">{{ $canViewExact ? $claim->listing->address : 'Revealed on confirm' }}</strong>
                    </div>
                </div>

                @if($delivery)
                    <div class="rounded-xl bg-sky-50 border border-sky-200 px-4 py-3 text-sm text-sky-950 flex flex-wrap items-center justify-between gap-2">
                        <span>🚴 <strong>Volunteer Delivery:</strong> {{ $delivery->status->label() }} @if($delivery->volunteer) ({{ $delivery->volunteer->name }}) @endif</span>
                        @if($delivery->dropoff_address)
                            <span class="text-xs text-sky-800">Drop-off: {{ $delivery->dropoff_address }}</span>
                        @endif
                    </div>
                @endif

                @if($isClaimant && $claim->verificationCode)
                    <div class="rounded-2xl bg-gradient-to-br from-emerald-900 to-teal-800 text-white p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <p class="text-xs uppercase tracking-wider font-semibold text-emerald-200">{{ $delivery ? 'Delivery Code B — Show to Volunteer' : 'Pickup Code — Show to Donor' }}</p>
                            <p class="text-3xl sm:text-4xl font-mono font-extrabold tracking-[0.25em] mt-1.5">{{ $claim->verificationCode->code }}</p>
                            <p class="text-xs text-emerald-200/90 mt-1">Attempts used: {{ $claim->verificationCode->attempts }} / 5</p>
                        </div>
                        <div>
                            @if($claim->isActive() && !$claim->recipient_confirmed_at)
                                <form method="POST" action="{{ route('handoff.confirm_receipt', $claim) }}">
                                    @csrf
                                    <button type="submit" class="sofra-btn-amber w-full sm:w-auto">✓ Acknowledge Receipt</button>
                                </form>
                            @elseif($claim->recipient_confirmed_at)
                                <span class="sofra-badge bg-white/15 text-white px-3 py-1.5">✓ Acknowledged {{ $claim->recipient_confirmed_at->format('H:i') }}</span>
                            @endif
                        </div>
                    </div>
                @endif

                @if($isVolunteer && $delivery?->pickupCode && in_array($delivery->status->value, ['accepted', 'en_route']))
                    <div class="rounded-2xl bg-sky-900 text-white p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <p class="text-xs uppercase tracking-wider font-semibold text-sky-200">Volunteer Pickup Code A — Show to Donor</p>
                            <p class="text-3xl font-mono font-extrabold tracking-[0.25em] mt-1">{{ $delivery->pickupCode->code }}</p>
                        </div>
                        @if($delivery->status->value === 'accepted')
                            <form method="POST" action="{{ route('volunteer.en_route', $delivery) }}">
                                @csrf
                                <button type="submit" class="sofra-btn-amber">🚴 Mark En Route</button>
                            </form>
                        @endif
                    </div>
                @endif

                @if($isDonor && $claim->isActive() && !$delivery)
                    <form method="POST" action="{{ route('handoff.verify_direct', $claim) }}" class="flex flex-col sm:flex-row gap-2.5 pt-2">
                        @csrf
                        <input type="text" name="code" maxlength="6" required placeholder="Enter recipient 6-digit code" class="sofra-input font-mono text-base tracking-[0.2em] sm:max-w-xs">
                        <button type="submit" class="sofra-btn-primary">Confirm Pickup Handoff</button>
                    </form>
                @endif

                @if($isDonor && $delivery && in_array($delivery->status->value, ['accepted', 'en_route']))
                    <form method="POST" action="{{ route('handoff.verify_pickup', $delivery) }}" class="flex flex-col sm:flex-row gap-2.5 pt-2">
                        @csrf
                        <input type="text" name="code" maxlength="6" required placeholder="Enter volunteer Code A" class="sofra-input font-mono text-base tracking-[0.2em] sm:max-w-xs">
                        <button type="submit" class="sofra-btn-primary">Verify Volunteer Pickup (Code A)</button>
                    </form>
                @endif

                @if($isVolunteer && $delivery->status->value === 'picked_up')
                    <form method="POST" action="{{ route('handoff.verify_delivery', $delivery) }}" class="flex flex-col sm:flex-row gap-2.5 pt-2">
                        @csrf
                        <input type="text" name="code" maxlength="6" required placeholder="Enter recipient Code B" class="sofra-input font-mono text-base tracking-[0.2em] sm:max-w-xs">
                        <button type="submit" class="sofra-btn-primary">Confirm Drop-off (Code B)</button>
                    </form>
                @endif

                @if($isClaimant && $claim->isActive())
                    <form method="POST" action="{{ route('claims.cancel', $claim) }}" class="pt-3 border-t border-stone-100">
                        @csrf
                        <button type="submit" class="text-xs font-semibold text-red-600 hover:text-red-800 hover:underline">Cancel this claim and return food to the community</button>
                    </form>
                @endif
            </div>

            <!-- In-platform Polling Chat -->
            @if($claim->chatThread)
                <div class="sofra-card p-5 sm:p-6"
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
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <h3 class="font-bold text-stone-900">Private Claim Chat</h3>
                        <span class="sofra-badge bg-stone-100 text-stone-600">🔒 Phone, email & URLs auto-redacted</span>
                    </div>

                    <div class="space-y-2.5 max-h-80 overflow-y-auto rounded-2xl border border-stone-200 p-4 bg-stone-50/70 mb-3">
                        <template x-if="messages.length === 0">
                            <p class="text-xs text-stone-400 text-center py-8">No messages yet. Coordinate pickup time or directions safely here.</p>
                        </template>
                        <template x-for="m in messages" :key="m.id">
                            <div :class="m.is_mine ? 'flex justify-end' : 'flex justify-start'">
                                <div class="max-w-[82%] rounded-2xl px-4 py-2.5 text-sm shadow-sm" :class="m.is_mine ? 'bg-emerald-700 text-white rounded-br-sm' : 'bg-white border border-stone-200 text-stone-800 rounded-bl-sm'">
                                    <p class="text-[11px] mb-0.5" :class="m.is_mine ? 'text-emerald-200' : 'text-stone-400'" x-text="m.sender_name + ' · ' + m.sent_at"></p>
                                    <p x-text="m.body" class="leading-relaxed"></p>
                                </div>
                            </div>
                        </template>
                    </div>

                    <template x-if="readOnly">
                        <p class="text-xs text-stone-500 italic bg-stone-50 rounded-xl px-3.5 py-2.5 border border-stone-200">This chat is read-only because the transaction concluded (retained 90 days for dispute protection).</p>
                    </template>
                    <template x-if="!readOnly">
                        <form @submit.prevent="send()" class="flex gap-2">
                            <input type="text" x-model="body" maxlength="1000" placeholder="Write a message..." class="sofra-input flex-1">
                            <button type="submit" :disabled="sending" class="sofra-btn-primary shrink-0">Send</button>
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
                <div class="sofra-card p-5 space-y-3">
                    <h3 class="font-bold text-stone-900">Rate {{ $targetUser->name }}</h3>
                    @if($alreadyRated)
                        <p class="text-sm text-emerald-700 font-medium">✓ Thank you! Your rating has been recorded.</p>
                    @else
                        <form method="POST" action="{{ route('ratings.store', $claim) }}" class="space-y-3">
                            @csrf
                            <input type="hidden" name="rated_id" value="{{ $targetUser->id }}">
                            <select name="score" required class="sofra-input">
                                <option value="5">★★★★★ (5 — Excellent)</option>
                                <option value="4">★★★★☆ (4 — Good)</option>
                                <option value="3">★★★☆☆ (3 — Okay)</option>
                                <option value="2">★★☆☆☆ (2 — Poor)</option>
                                <option value="1">★☆☆☆☆ (1 — Very Poor)</option>
                            </select>
                            <textarea name="feedback" maxlength="500" rows="2" placeholder="Optional feedback (max 500 chars)..." class="sofra-input"></textarea>
                            <button type="submit" class="sofra-btn-amber w-full">Submit Rating</button>
                        </form>
                    @endif
                </div>
            @endif

            <div class="sofra-card p-5" x-data="{ open: false }">
                <button @click="open = !open" type="button" class="text-sm font-bold text-red-700 hover:text-red-900">⚖️ Open a Claim Dispute</button>
                <form x-show="open" x-cloak method="POST" action="{{ route('disputes.store', $claim) }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                    @csrf
                    <select name="reason_category" required class="sofra-input">
                        <option value="no_show">No-show</option>
                        <option value="spoiled_food">Spoiled food</option>
                        <option value="wrong_quantity">Wrong quantity</option>
                        <option value="misrepresented">Misrepresented listing</option>
                        <option value="rude_conduct">Conduct issue</option>
                        <option value="other">Other</option>
                    </select>
                    <textarea name="description" rows="3" required placeholder="Explain what happened (within 48h)..." class="sofra-input"></textarea>
                    <input type="file" name="photos[]" multiple accept="image/*" class="text-xs text-stone-600">
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-red-600 text-white text-sm font-semibold hover:bg-red-700">Submit Dispute</button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
