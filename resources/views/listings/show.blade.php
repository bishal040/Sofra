<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="ui-badge-green">{{ $listing->category?->name }}</span>
                    <span class="ui-badge-slate">{{ $listing->status->label() }}</span>
                </div>
                <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">{{ $listing->title }}</h1>
                <p class="text-sm text-tgtg-muted">শেয়ার করেছেন <strong class="text-tgtg-ink">{{ $listing->donor?->publicName() }}</strong> · {{ $listing->donor?->donor_type?->label() }}</p>
            </div>
            <a href="{{ route('search.index') }}" class="ui-btn-secondary self-start sm:self-auto">অনুসন্ধানে ফিরে যান</a>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-8 space-y-5">
            <div class="ui-card ui-card-body space-y-5">
                @if($listing->photo_path)
                    <img src="{{ asset('storage/'.$listing->photo_path) }}" alt="{{ $listing->title }}" class="w-full h-64 sm:h-80 object-cover rounded-lg border border-[#e3e8e8]">
                @endif

                @if($listing->caution)
                    <div class="rounded-lg bg-tgtg-peach-soft border border-amber-300 p-4 text-base text-amber-950">
                        <p class="font-bold">খাদ্য নিরাপত্তা সতর্কতা</p>
                        <p class="text-sm text-amber-900 mt-0.5">এই খাবারটি উচ্চ-ঝুঁকিপূর্ণ হিসেবে চিহ্নিত। সংগ্রহের সময় সতেজতা, সিল এবং সংরক্ষণ তাপমাত্রা যাচাই করে নিন।</p>
                    </div>
                @endif

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="rounded-lg bg-tgtg-cream border border-[#e3e8e8] p-3.5">
                        <p class="text-sm text-tgtg-muted">উপলব্ধ পরিমাণ</p>
                        <p class="font-display font-black uppercase tracking-normal text-2xl leading-tight text-tgtg-teal mt-0.5">{{ $listing->available_quantity }} {{ $listing->unit }}</p>
                    </div>
                    <div class="rounded-lg bg-tgtg-mint-soft border border-[#a9dfc0] p-3.5">
                        <p class="text-sm text-tgtg-teal-dark">বাকি সময়</p>
                        <p class="text-xl font-bold text-tgtg-teal-dark mt-0.5">{{ $listing->remainingMinutes() }} মিনিট</p>
                    </div>
                    <div class="rounded-lg bg-tgtg-cream border border-[#e3e8e8] p-3.5">
                        <p class="text-sm text-tgtg-muted">নিরাপদ থাকবে</p>
                        <p class="text-base font-bold text-tgtg-ink mt-1">{{ $listing->safe_until->format('M d, H:i') }}</p>
                    </div>
                    <div class="rounded-lg bg-tgtg-cream border border-[#e3e8e8] p-3.5">
                        <p class="text-sm text-tgtg-muted">পিকআপ সময়সীমা</p>
                        <p class="text-base font-bold text-tgtg-ink mt-1">{{ $listing->pickup_window_minutes }} মিনিট</p>
                    </div>
                </div>

                @if($listing->description)
                    <p class="text-base text-[#3d4848] leading-relaxed">{{ $listing->description }}</p>
                @endif

                @if($listing->ingredients || $listing->preparation_conditions)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-lg bg-tgtg-cream border border-[#e3e8e8] p-4 text-base">
                        @if($listing->ingredients)
                            <div><span class="text-sm font-semibold text-tgtg-muted block">উপকরণ</span><span class="text-tgtg-ink">{{ $listing->ingredients }}</span></div>
                        @endif
                        @if($listing->preparation_conditions)
                            <div><span class="text-sm font-semibold text-tgtg-muted block">সংরক্ষণ অবস্থা</span><span class="text-tgtg-ink">{{ $listing->preparation_conditions }}</span></div>
                        @endif
                    </div>
                @endif

                @if($listing->allergenTags->isNotEmpty() || $listing->dietaryTags->isNotEmpty())
                    <div class="flex flex-wrap gap-2">
                        @foreach($listing->allergenTags as $a)
                            <span class="ui-badge-red">অ্যালার্জেন: {{ $a->name }}</span>
                        @endforeach
                        @foreach($listing->dietaryTags as $dt)
                            <span class="ui-badge-green">{{ $dt->name }}</span>
                        @endforeach
                    </div>
                @endif

                <div class="pt-4 border-t border-[#e3e8e8]">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">পিকআপ এলাকা</h2>
                        @if($displayCoords['is_approximate'])
                            <span class="ui-badge-amber">আনুমানিক ~২০০ মিটার গোপনীয় এলাকা</span>
                        @endif
                    </div>
                    <p class="text-base text-[#3d4848] mb-3">{{ $displayAddress }}</p>
                    <div id="listingDetailMap" class="w-full h-60 rounded-lg border border-[#e3e8e8] overflow-hidden"></div>
                </div>
            </div>

            @auth
                @if(auth()->id() !== $listing->user_id)
                    <div class="ui-card ui-card-body" x-data="{ open: false }">
                        <button @click="open = !open" type="button" class="text-base font-semibold text-red-700 hover:underline">
                            খাদ্য নিরাপত্তা সংক্রান্ত অভিযোগ জানান
                        </button>
                        <form x-show="open" x-cloak method="POST" action="{{ route('incidents.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                            @csrf
                            <input type="hidden" name="food_listing_id" value="{{ $listing->id }}">
                            <div>
                                <label class="ui-label">অভিযোগের কারণ</label>
                                <select name="reason_category" class="ui-select">
                                    <option value="spoiled">নষ্ট / অনিরাপদ খাবার</option>
                                    <option value="allergen_unlisted">অতালিকাভুক্ত অ্যালার্জেন</option>
                                    <option value="improper_storage">অসঠিক সংরক্ষণ / তাপমাত্রা</option>
                                    <option value="contaminated">দূষিত খাবার</option>
                                    <option value="other">অন্যান্য নিরাপত্তা সমস্যা</option>
                                </select>
                            </div>
                            <div>
                                <label class="ui-label">বিস্তারিত বিবরণ</label>
                                <textarea name="description" rows="2" required placeholder="নিরাপত্তা সমস্যাটি বিস্তারিত লিখুন..." class="ui-input"></textarea>
                            </div>
                            <input type="file" name="photo" accept="image/*" class="block text-sm text-[#3d4848]">
                            <button type="submit" class="ui-btn-danger">অভিযোগ জমা দিন</button>
                        </form>
                    </div>
                @endif
            @endauth
        </div>

        <div class="lg:col-span-4 space-y-4">
            @auth
                @if($myClaim)
                    <div class="ui-card ui-card-body space-y-3 border-[#a9dfc0] bg-tgtg-mint-soft/40">
                        <span class="ui-badge-green">সক্রিয় সংগ্রহ</span>
                        <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">আপনি এই খাবারটি দাবি করেছেন</h2>
                        <p class="text-base text-[#3d4848]">অবস্থা: <strong>{{ $myClaim->status->label() }}</strong></p>
                        <a href="{{ route('claims.show', $myClaim) }}" class="ui-btn-primary w-full">পিকআপ কোড ও চ্যাট খুলুন</a>
                    </div>
                @elseif(in_array(auth()->user()->role?->value, ['recipient', 'ngo']) && $listing->isAvailable())
                    <form method="POST" action="{{ route('claims.store', $listing) }}" x-data="{ delivery: false }" class="ui-card ui-card-body space-y-4 lg:sticky lg:top-20">
                        @csrf
                        <div>
                            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">এই খাবারটি সংগ্রহ করুন</h2>
                            <p class="text-sm text-tgtg-muted mt-0.5">আপনার ৬-অঙ্কের পিকআপ কোড এবং ব্যক্তিগত চ্যাট তৈরি হবে।</p>
                        </div>

                        <div>
                            <label class="ui-label">পরিমাণ ({{ $listing->unit }})</label>
                            <input type="number" step="0.5" min="0.5" max="{{ $listing->available_quantity }}" name="quantity_claimed" value="{{ $listing->partial_claims_allowed ? min(2, $listing->available_quantity) : $listing->available_quantity }}" @readonly(!$listing->partial_claims_allowed) required class="ui-input font-semibold">
                        </div>

                        @if($listing->delivery_welcome)
                            <div class="rounded-lg bg-tgtg-cream border border-[#e3e8e8] p-3.5 space-y-3">
                                <label class="flex items-center gap-2.5 text-base font-medium text-tgtg-ink cursor-pointer">
                                    <input type="checkbox" name="delivery_requested" value="1" x-model="delivery" class="w-4 h-4 rounded border-[#c8d0d0] text-tgtg-teal">
                                    <span>স্বেচ্ছাসেবক ডেলিভারি অনুরোধ করুন</span>
                                </label>
                                <div x-show="delivery" x-cloak>
                                    <label class="ui-label">ডেলিভারির ঠিকানা</label>
                                    <input type="text" name="dropoff_address" placeholder="আপনার ডেলিভারির ঠিকানা লিখুন" class="ui-input">
                                </div>
                            </div>
                        @endif

                        <button type="submit" class="ui-btn-primary w-full">সংগ্রহ নিশ্চিত করুন ও কোড নিন</button>
                    </form>
                @endif

                @if(auth()->user()->isAdmin() && $listing->status->value === 'active')
                    <form method="POST" action="{{ route('admin.listings.force_expire', $listing) }}" class="ui-card ui-card-body space-y-3 border-amber-300 bg-tgtg-peach-soft/40">
                        @csrf
                        <h3 class="text-base font-bold text-tgtg-ink">অ্যাডমিন: জোরপূর্বক মেয়াদোত্তীর্ণ করুন</h3>
                        <input type="text" name="note" required placeholder="অডিট নোট লিখুন..." class="ui-input">
                        <button type="submit" class="ui-btn-dark w-full">মেয়াদোত্তীর্ণ করুন</button>
                    </form>
                @endif
            @else
                <div class="ui-card ui-card-body space-y-3 text-center">
                    <p class="text-base text-[#3d4848]">এই অতিরিক্ত খাবারটি সংগ্রহ করতে গ্রহীতা বা এনজিও হিসেবে সাইন ইন করুন।</p>
                    <a href="{{ route('login') }}" class="ui-btn-primary w-full">সংগ্রহ করতে সাইন ইন করুন</a>
                    <a href="{{ route('register') }}" class="ui-btn-secondary w-full">নতুন অ্যাকাউন্ট তৈরি করুন</a>
                </div>
            @endauth
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const c = [{{ $displayCoords['lat'] }}, {{ $displayCoords['lng'] }}];
            const map = window.L.map('listingDetailMap').setView(c, 14);
            window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(map);
            @if($displayCoords['is_approximate'])
                window.L.circle(c, { radius: 220, color: '#ff7973', fillOpacity: 0.2 }).addTo(map);
            @else
                window.L.marker(c).addTo(map);
            @endif
        });
    </script>
</x-app-layout>
