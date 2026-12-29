<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">এনজিও বাল্ক সংগ্রহ রুট</h1>
            <p class="text-sm text-tgtg-muted">স্টপগুলো স্বয়ংক্রিয়ভাবে নিকটতম দূরত্ব অনুযায়ী সাজানো হয় এবং প্রতিটি স্টপ ৬-অঙ্কের কোড দিয়ে যাচাই করা হয়।</p>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <form method="POST" action="{{ route('ngo.store') }}" class="lg:col-span-5 ui-card ui-card-body space-y-4 self-start">
            @csrf
            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">নিয়মিত রুট তৈরি করুন</h2>

            <div>
                <label class="ui-label">রুটের নাম *</label>
                <input type="text" name="name" required placeholder="যেমন: ধানমন্ডি সন্ধ্যাকালীন সংগ্রহ" class="ui-input">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="ui-label">সংগ্রহের দিন</label>
                    <select name="collection_day" class="ui-select">
                        @foreach([1=>'সোমবার',2=>'মঙ্গলবার',3=>'বুধবার',4=>'বৃহস্পতিবার',5=>'শুক্রবার',6=>'শনিবার',7=>'রবিবার'] as $k => $v)
                            <option value="{{ $k }}">{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="ui-label">সংগ্রহের সময়</label>
                    <input type="time" name="collection_time" value="19:00" required class="ui-input">
                </div>
            </div>

            <div>
                <label class="ui-label">যানবাহনের ধারণক্ষমতা (পরিবেশন / কেজি) *</label>
                <input type="number" name="capacity" value="100" required class="ui-input">
                <input type="hidden" name="start_lat" value="{{ $defaultCenter['lat'] }}">
                <input type="hidden" name="start_lng" value="{{ $defaultCenter['lng'] }}">
            </div>

            <div>
                <p class="ui-label">সম্মত দাতা নির্বাচন করুন *</p>
                <div class="max-h-48 overflow-y-auto space-y-2 border border-[#e3e8e8] rounded-lg p-3 bg-tgtg-cream">
                    @forelse($optedInDonors as $donor)
                        <label class="flex items-center gap-2.5 text-base text-tgtg-ink cursor-pointer">
                            <input type="checkbox" name="donor_ids[]" value="{{ $donor->id }}" class="w-4 h-4 rounded border-[#c8d0d0] text-tgtg-teal">
                            <span>{{ $donor->name }} <span class="text-sm text-tgtg-muted">({{ $donor->donor_type?->label() }})</span></span>
                        </label>
                    @empty
                        <p class="text-sm text-tgtg-muted">কোনো সম্মত দাতা উপলব্ধ নেই।</p>
                    @endforelse
                </div>
            </div>

            <button type="submit" class="ui-btn-primary w-full">রুট তৈরি ও সাজান</button>
        </form>

        <div class="lg:col-span-7 space-y-4">
            @forelse($schedules as $s)
                <div class="ui-card ui-card-body space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">{{ $s->name }}</h3>
                            <p class="text-base text-tgtg-muted">ধারণক্ষমতা: {{ $s->capacity }} · সময়: {{ $s->collection_time }}</p>
                        </div>
                        <span class="ui-badge-green">{{ $s->status->label() }}</span>
                    </div>

                    @foreach($s->occurrences as $occ)
                        <div class="border-t border-[#e3e8e8] pt-3 space-y-2.5">
                            <p class="text-sm font-semibold text-[#3d4848]">অভিযান: {{ $occ->scheduled_at->format('M d, Y H:i') }} ({{ $occ->status->label() }})</p>
                            @foreach($occ->stops as $stop)
                                <div class="rounded-lg bg-tgtg-cream border border-[#e3e8e8] p-3.5 space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-base">
                                        <div>
                                            <span class="font-bold text-tgtg-ink">#{{ $stop->route_order }}</span>
                                            <span class="font-semibold text-tgtg-ink ml-1">{{ $stop->donor->name }}</span>
                                            <span class="text-sm text-tgtg-muted block sm:inline sm:ml-2">{{ $stop->address }}</span>
                                        </div>
                                        <span class="ui-badge-slate">{{ $stop->status->label() }}</span>
                                    </div>
                                    @if(in_array($stop->status->value, ['awaiting_confirmation', 'confirmed']))
                                        <form method="POST" action="{{ route('ngo.verify_stop', $stop) }}" class="flex flex-col sm:flex-row gap-2.5">
                                            @csrf
                                            <input type="text" name="code" maxlength="6" required placeholder="৬-অঙ্কের স্টপ কোড" class="ui-input font-mono sm:w-44">
                                            <input type="number" step="0.5" name="collected_quantity" value="{{ $stop->confirmed_quantity ?? 10 }}" placeholder="পরিমাণ" class="ui-input sm:w-28">
                                            <button type="submit" class="ui-btn-primary">স্টপ চেক-ইন করুন</button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @empty
                <div class="ui-card p-10 text-center">
                    <h3 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">এখনো কোনো বাল্ক সংগ্রহ রুট নেই</h3>
                    <p class="text-base text-tgtg-muted mt-1">নিয়মিত দাতার কাছ থেকে সংগ্রহের সময়সূচী করতে বাম পাশে একটি রুট তৈরি করুন।</p>
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
