<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">অতিরিক্ত খাবার পোস্ট করুন</h1>
                <p class="text-sm text-tgtg-muted">রান্না করা খাবার তৈরির ১২ ঘণ্টার মধ্যে থাকতে হবে। বাসাবাড়ির অবস্থান গোপনীয়তার জন্য প্রায় ২০০ মিটার সরিয়ে দেখানো হয়।</p>
            </div>
            <a href="{{ route('listings.index') }}" class="ui-btn-secondary self-start sm:self-auto">আমার তালিকা</a>
        </div>
    </x-slot>

    <form method="POST" action="{{ route('listings.store') }}" enctype="multipart/form-data" class="max-w-4xl space-y-5">
        @csrf

        <div class="ui-card ui-card-body space-y-4">
            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal border-b border-[#e3e8e8] pb-3">১. খাবার ও নিরাপত্তার বিবরণ</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="ui-label">খাবারের নাম *</label>
                    <input type="text" name="title" value="{{ old('title') }}" required class="ui-input" placeholder="যেমন: তাজা চিকেন বিরিয়ানি প্যাক">
                </div>

                <div>
                    <label class="ui-label">ক্যাটাগরি *</label>
                    <select name="food_category_id" required class="ui-select">
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}" @selected(old('food_category_id') == $c->id)>{{ $c->name }} (সর্বোচ্চ {{ $c->max_safe_hours }} ঘণ্টা)</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="ui-label">পরিমাণ *</label>
                        <input type="number" step="0.5" min="0.1" name="quantity" value="{{ old('quantity', 5) }}" required class="ui-input">
                    </div>
                    <div>
                        <label class="ui-label">একক *</label>
                        <select name="unit" class="ui-select">
                            @foreach(\App\Enums\FoodUnit::cases() as $u)
                                <option value="{{ $u->value }}" @selected(old('unit', 'servings') === $u->value)>{{ $u->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="ui-label">তৈরির সময় *</label>
                    <input type="datetime-local" name="prepared_at" value="{{ old('prepared_at', now()->subMinutes(15)->format('Y-m-d\TH:i')) }}" required class="ui-input">
                </div>

                <div>
                    <label class="ui-label">নিরাপদ থাকার সময়সীমা *</label>
                    <input type="datetime-local" name="safe_until" value="{{ old('safe_until', now()->addHours(6)->format('Y-m-d\TH:i')) }}" required class="ui-input">
                </div>

                <div>
                    <label class="ui-label">পিকআপের সময়সীমা (মিনিট)</label>
                    <input type="number" min="15" max="720" name="pickup_window_minutes" value="{{ old('pickup_window_minutes', 120) }}" class="ui-input">
                </div>

                <div>
                    <label class="ui-label">খাবারের ছবি (ঐচ্ছিক)</label>
                    <input type="file" name="photo" accept="image/*" class="block w-full text-sm text-[#3d4848] file:mr-3 file:py-2.5 file:px-4 file:rounded-lg file:border file:border-[#c8d0d0] file:font-medium file:bg-white file:text-tgtg-ink hover:file:bg-tgtg-cream">
                </div>
            </div>

            <div>
                <label class="ui-label">বিবরণ ও পিকআপ নির্দেশনা</label>
                <textarea name="description" rows="2" class="ui-input" placeholder="প্যাকেজিং, ঝালের মাত্রা বা বিশেষ কোনো নির্দেশনা...">{{ old('description') }}</textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="ui-label">উপকরণ (ঐচ্ছিক)</label>
                    <input type="text" name="ingredients" value="{{ old('ingredients') }}" class="ui-input" placeholder="যেমন: চাল, মুরগি, মসলা">
                </div>
                <div>
                    <label class="ui-label">সংরক্ষণ অবস্থা (কাঁচা সামুদ্রিক মাছ ও দুগ্ধজাত খাবারের জন্য আবশ্যক)</label>
                    <input type="text" name="preparation_conditions" value="{{ old('preparation_conditions') }}" class="ui-input" placeholder="যেমন: সিল করা বক্সে ৪°সে তাপমাত্রায় ঠান্ডা রাখা">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-2">
                <div>
                    <p class="ui-label">উপস্থিত অ্যালার্জেন (প্রধান ৯টি)</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($allergens as $a)
                            <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-[#e3e8e8] bg-tgtg-cream text-sm font-medium text-tgtg-ink cursor-pointer hover:bg-tgtg-cream-alt">
                                <input type="checkbox" name="allergen_tag_ids[]" value="{{ $a->id }}" class="w-4 h-4 rounded border-[#c8d0d0] text-red-600">
                                <span>{{ $a->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <p class="ui-label">খাদ্যাভ্যাস ট্যাগ</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($dietaryTags as $dt)
                            <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-[#e3e8e8] bg-tgtg-cream text-sm font-medium text-tgtg-ink cursor-pointer hover:bg-tgtg-cream-alt">
                                <input type="checkbox" name="dietary_tag_ids[]" value="{{ $dt->id }}" class="w-4 h-4 rounded border-[#c8d0d0] text-tgtg-teal">
                                <span>{{ $dt->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="ui-card ui-card-body space-y-4">
            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal border-b border-[#e3e8e8] pb-3">২. পিকআপের অবস্থান</h2>

            <div>
                <label class="ui-label">পিকআপের ঠিকানা *</label>
                <input type="text" name="address" value="{{ old('address') }}" required class="ui-input" placeholder="বাড়ি/রোড, ধানমন্ডি, ঢাকা">
                <p class="text-sm text-tgtg-muted mt-1">সঠিক পিকআপ অবস্থান নির্ধারণ করতে ম্যাপে ক্লিক করুন বা পিনটি টেনে বসান।</p>
            </div>

            <div id="pinPickerMap" class="w-full h-64 rounded-lg border border-[#e3e8e8] overflow-hidden"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="ui-label">অক্ষাংশ (Latitude)</label>
                    <input type="text" id="latInput" name="lat" value="{{ old('lat', $defaultCenter['lat']) }}" class="ui-input font-mono">
                </div>
                <div>
                    <label class="ui-label">দ্রাঘিমাংশ (Longitude)</label>
                    <input type="text" id="lngInput" name="lng" value="{{ old('lng', $defaultCenter['lng']) }}" class="ui-input font-mono">
                </div>
            </div>
        </div>

        <div class="ui-card ui-card-body space-y-4">
            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal border-b border-[#e3e8e8] pb-3">৩. অপশন ও নিরাপত্তা নিশ্চিতকরণ</h2>

            <div class="space-y-3 text-base text-tgtg-ink">
                <label class="flex items-center gap-3 cursor-pointer"><input type="checkbox" name="is_cooked" value="1" @checked(old('is_cooked', true)) class="w-4 h-4 rounded border-[#c8d0d0] text-tgtg-teal"><span>এটি রান্না করা / প্রস্তুতকৃত খাবার (সর্বোচ্চ ১২ ঘণ্টা নিরাপদ)</span></label>
                <label class="flex items-center gap-3 cursor-pointer"><input type="checkbox" name="delivery_welcome" value="1" @checked(old('delivery_welcome', true)) class="w-4 h-4 rounded border-[#c8d0d0] text-tgtg-teal"><span>স্বেচ্ছাসেবক ডেলিভারি পিকআপ অনুমোদন করুন</span></label>
                <label class="flex items-center gap-3 cursor-pointer"><input type="checkbox" name="partial_claims_allowed" value="1" @checked(old('partial_claims_allowed', true)) class="w-4 h-4 rounded border-[#c8d0d0] text-tgtg-teal"><span>আংশিক পরিমাণ সংগ্রহের অনুমতি দিন</span></label>
            </div>

            <label class="flex items-start gap-3 p-4 rounded-lg bg-tgtg-peach-soft border border-amber-300 text-base text-amber-950 cursor-pointer">
                <input type="checkbox" name="disclaimer_accepted" value="1" @checked(old('disclaimer_accepted')) class="mt-1 w-4 h-4 rounded border-amber-400 text-amber-700">
                <span><strong>খাদ্য নিরাপত্তা ঘোষণাপত্র</strong> (বাসাবাড়ির রান্না করা খাবারের জন্য আবশ্যক): আমি নিশ্চিত করছি যে এই খাবারটি স্বাস্থ্যসম্মতভাবে প্রস্তুত করা হয়েছে, নিরাপদে সংরক্ষণ করা হয়েছে এবং মানুষের খাওয়ার উপযোগী।</span>
            </label>

            <div>
                <button type="submit" class="ui-btn-primary w-full sm:w-auto px-6">খাবারের তালিকা প্রকাশ করুন</button>
            </div>
        </div>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const latEl = document.getElementById('latInput');
            const lngEl = document.getElementById('lngInput');
            const start = [parseFloat(latEl.value) || {{ $defaultCenter['lat'] }}, parseFloat(lngEl.value) || {{ $defaultCenter['lng'] }}];
            const map = window.L.map('pinPickerMap').setView(start, 13);
            window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(map);
            let marker = window.L.marker(start, { draggable: true }).addTo(map);

            const sync = (latlng) => {
                latEl.value = latlng.lat.toFixed(6);
                lngEl.value = latlng.lng.toFixed(6);
            };
            marker.on('dragend', e => sync(e.target.getLatLng()));
            map.on('click', e => { marker.setLatLng(e.latlng); sync(e.latlng); });
        });
    </script>
</x-app-layout>
