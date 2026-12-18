<x-app-layout>
    @php
        $bnDigits = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
        $toBn = fn ($v) => str_replace(['0','1','2','3','4','5','6','7','8','9'], $bnDigits, (string) $v);
    @endphp

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <div>
                <h1 class="font-bold text-2xl sm:text-3xl text-tgtg-ink">উদ্বৃত্ত খাবার খুঁজুন</h1>
                <p class="text-[15px] text-gray-600 mt-0.5">
                    দূরত্ব ({{ $toBn((int)($weights['proximity']*100)) }}%), জরুরিতা ({{ $toBn((int)($weights['urgency']*100)) }}%), পরিমাণ ({{ $toBn((int)($weights['quantity']*100)) }}%) ও সুনাম ({{ $toBn((int)($weights['reputation']*100)) }}%) অনুযায়ী সাজানো
                </p>
            </div>
            <a href="{{ route('map.index') }}" class="ui-btn-secondary self-start sm:self-auto">লাইভ ম্যাপ দেখুন</a>
        </div>
    </x-slot>

    <form method="GET" action="{{ route('search.index') }}" class="ui-card ui-card-body mb-4 space-y-3.5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
            <div class="lg:col-span-4">
                <label class="ui-label">খাবারের নাম বা এলাকা</label>
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="বিরিয়ানি, খিচুড়ি, রুটি, সবজি…" class="ui-input">
            </div>
            <div class="lg:col-span-3">
                <label class="ui-label">খাবারের ধরন</label>
                <select name="category_id" class="ui-select">
                    <option value="">সব ধরন</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(($filters['category_id'] ?? '') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label class="ui-label">দূরত্ব (কিমি)</label>
                <input type="number" step="0.5" name="radius_km" value="{{ $filters['radius_km'] ?? 15 }}" class="ui-input">
            </div>
            <div class="lg:col-span-2">
                <label class="ui-label">সর্বনিম্ন সময় (মি.)</label>
                <input type="number" name="min_remaining_minutes" value="{{ $filters['min_remaining_minutes'] ?? '' }}" placeholder="৬০" class="ui-input">
            </div>
            <div class="lg:col-span-1 flex items-end">
                <button type="submit" class="ui-btn-primary w-full">খুঁজুন</button>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pt-3 border-t border-gray-100 text-[15px] text-gray-700">
            <input type="hidden" name="lat" id="searchLat" value="{{ $filters['lat'] ?? $defaultCenter['lat'] }}">
            <input type="hidden" name="lng" id="searchLng" value="{{ $filters['lng'] ?? $defaultCenter['lng'] }}">
            <div class="flex flex-wrap gap-4">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="delivery_welcome" value="1" @checked(!empty($filters['delivery_welcome'])) class="w-4 h-4 rounded border-gray-300 text-tgtg-teal focus:ring-tgtg-teal">
                    <span>স্বেচ্ছাসেবক ডেলিভারি সুবিধা</span>
                </label>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="override_allergens" value="1" @checked(!empty($filters['override_allergens'])) class="w-4 h-4 rounded border-gray-300 text-tgtg-coral focus:ring-tgtg-coral">
                    <span>অ্যালার্জেন সতর্কতাসহ সব খাবার দেখুন</span>
                </label>
            </div>
            <button type="button" onclick="navigator.geolocation?.getCurrentPosition(p => { document.getElementById('searchLat').value=p.coords.latitude; document.getElementById('searchLng').value=p.coords.longitude; })" class="text-[15px] font-bold text-tgtg-teal hover:underline self-start sm:self-auto">
                আমার বর্তমান অবস্থান ব্যবহার করুন
            </button>
        </div>
    </form>

    @if($listings->isEmpty())
        <div class="ui-card p-8 text-center">
            <h2 class="font-bold text-xl text-tgtg-ink">কোনো খাবার পাওয়া যায়নি</h2>
            <p class="text-base text-gray-600 mt-1">দূরত্ব বাড়িয়ে অথবা ক্যাটাগরি পরিবর্তন করে আবার চেষ্টা করুন।</p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($listings as $item)
                @php
                    $mins = max(0, (int) $item->remainingMinutes());
                    $urgencyPct = min(100, max(12, (int) round(($mins / 240) * 100)));
                @endphp
                <div class="group ui-card-interactive overflow-hidden flex flex-col justify-between">
                    <div class="p-4 space-y-2.5 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="ui-badge-green">{{ $item->category?->name }}</span>
                            <span class="text-sm font-bold {{ $mins <= 60 ? 'text-tgtg-coral' : 'text-gray-600' }} whitespace-nowrap">{{ $toBn($item->distance_km) }} কিমি · {{ $toBn($mins) }} মি. বাকি</span>
                        </div>

                        <div>
                            <h2 class="font-bold text-xl text-tgtg-ink group-hover:text-tgtg-teal transition-colors leading-snug">
                                <a href="{{ route('listings.show', $item) }}">{{ $item->title }}</a>
                            </h2>
                            <div class="flex items-center justify-between text-[15px] text-gray-600 mt-1">
                                <span><strong class="font-bold text-tgtg-ink">{{ $toBn($item->available_quantity) }} {{ $item->unit }}</strong> উপলব্ধ</span>
                                <span class="text-sm text-gray-500 font-semibold">স্কোর {{ $toBn(number_format($item->composite_score, 2)) }}</span>
                            </div>
                        </div>

                        @if($item->caution || !empty($item->allergen_warnings) || $item->dietaryTags->isNotEmpty())
                            <div class="flex flex-wrap gap-1.5">
                                @if($item->caution)
                                    <span class="ui-badge-amber">সতর্কতা প্রযোজ্য</span>
                                @endif
                                @if(!empty($item->allergen_warnings))
                                    <span class="ui-badge-red">অ্যালার্জেন: {{ implode(', ', $item->allergen_warnings) }}</span>
                                @endif
                                @foreach($item->dietaryTags as $dt)
                                    <span class="ui-badge-slate">{{ $dt->name }}</span>
                                @endforeach
                            </div>
                        @endif

                        <div class="sofra-route-rail">
                            <div class="sofra-route-rail-fill" style="width: {{ $urgencyPct }}%"></div>
                        </div>
                    </div>

                    <div class="px-4 py-2.5 bg-gray-50/80 border-t border-gray-100 flex items-center justify-between gap-3">
                        <span class="text-sm text-gray-600 truncate">{{ $item->donor?->publicName() }}</span>
                        <a href="{{ route('listings.show', $item) }}" class="text-[15px] font-bold text-tgtg-teal hover:underline shrink-0">সংগ্রহ করুন →</a>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-5">{{ $listings->links() }}</div>
    @endif
</x-app-layout>
