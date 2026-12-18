<x-app-layout :full-bleed="true">
    @php
        $bnDigits = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
        $toBn = fn ($v) => str_replace(['0','1','2','3','4','5','6','7','8','9'], $bnDigits, (string) $v);
        $mealPhotos = [
            'images/sofra-bd-biryani.jpg',
            'images/sofra-bd-khichuri.jpg',
            'images/sofra-bd-bakery.jpg',
            'images/sofra-bd-produce.jpg',
        ];
    @endphp

    <!-- =========================================================
         ১. হিরো সেকশন: রিচ বেন্টো ফটো কোলাজ + তাৎক্ষণিক সার্চ (জিরো ফাঁকা জায়গা)
         ========================================================= -->
    <section class="bg-tgtg-cream border-b border-gray-200">
        <div class="w-full px-[5%] py-8 sm:py-10 lg:py-12 grid grid-cols-1 lg:grid-cols-12 gap-7 lg:gap-9 items-center">
            <div class="lg:col-span-6 space-y-5">
                <div class="sofra-enter inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-[15px] font-bold text-emerald-900" style="--delay: 0ms">
                    <span class="sofra-live-dot"></span>
                    <span>এখনই <strong data-count="{{ $activeCount }}" class="text-tgtg-teal">{{ $toBn($activeCount) }}</strong>টি বিনামূল্যের খাবার সংগ্রহের জন্য প্রস্তুত</span>
                </div>

                <h1 class="sofra-enter tgtg-display-hero text-tgtg-ink" style="--delay: 70ms">
                    উদ্বৃত্ত খাবার নয় অপচয় — পৌঁছে যাক <span class="text-tgtg-teal">ক্ষুধার্ত মানুষের</span> পাতে।
                </h1>

                <p class="sofra-enter text-[18px] sm:text-[19px] text-gray-600 leading-relaxed" style="--delay: 140ms">
                    বাংলাদেশের রেস্তোরাঁ, অনুষ্ঠান ও পরিবার থেকে প্রতিদিন নষ্ট হওয়া তাজা খাবার নিরাপদ ও সম্মানজনক উপায়ে শিক্ষার্থী, স্বল্পআয়ের পরিবার, স্বেচ্ছাসেবক ও এনজিও-র কাছে পৌঁছে দিচ্ছে সোফরা।
                </p>

                <!-- তাৎক্ষণিক সার্চ বার -->
                <form action="{{ route('search.index') }}" method="GET" class="sofra-enter" style="--delay: 200ms">
                    <div class="flex flex-col sm:flex-row gap-2 p-1.5 rounded-card bg-white border border-gray-200 shadow-sm">
                        <div class="relative flex-1">
                            <svg class="w-5 h-5 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
                            <input type="text" name="q" placeholder="বিরিয়ানি, খিচুড়ি, রুটি বা এলাকা লিখুন…" class="w-full rounded-control border-0 bg-transparent pl-11 pr-3 py-2.5 text-[17px] text-tgtg-ink placeholder:text-gray-400 focus:ring-2 focus:ring-tgtg-teal/20">
                        </div>
                        <button type="submit" class="ui-btn-primary shrink-0 px-6 min-h-[48px]">
                            খাবার খুঁজুন
                        </button>
                    </div>
                </form>

                <!-- জনপ্রিয় এলাকা ও লাইভ ম্যাপ শর্টকাট -->
                <div class="sofra-enter flex flex-wrap items-center gap-2 text-[15px]" style="--delay: 250ms">
                    <span class="font-semibold text-gray-500">জনপ্রিয় এলাকা:</span>
                    @foreach (['ধানমন্ডি', 'মিরপুর', 'উত্তরা', 'গুলশান', 'চট্টগ্রাম'] as $area)
                        <a href="{{ route('search.index', ['q' => $area]) }}" class="px-3 py-1 rounded-md bg-white border border-gray-200 text-gray-700 hover:border-tgtg-teal hover:text-tgtg-teal font-semibold transition-colors">{{ $area }}</a>
                    @endforeach
                    <a href="{{ route('map.index') }}" class="font-bold text-tgtg-teal hover:underline ml-1">লাইভ ম্যাপ →</a>
                </div>

                <!-- ৩টি ভরসার তথ্য -->
                <div class="sofra-enter grid grid-cols-3 gap-3 pt-2" style="--delay: 300ms">
                    <div class="rounded-card bg-white border border-gray-200 p-3.5">
                        <p class="font-bold text-2xl text-tgtg-teal">৳০</p>
                        <p class="text-sm text-gray-600 font-medium">সম্পূর্ণ বিনামূল্যে</p>
                    </div>
                    <div class="rounded-card bg-white border border-gray-200 p-3.5">
                        <p class="font-bold text-2xl text-tgtg-ink">৬-অঙ্ক</p>
                        <p class="text-sm text-gray-600 font-medium">নিরাপদ কোড যাচাই</p>
                    </div>
                    <div class="rounded-card bg-white border border-gray-200 p-3.5">
                        <p class="font-bold text-2xl text-tgtg-coral">~২০০ মি.</p>
                        <p class="text-sm text-gray-600 font-medium">ঠিকানা গোপনীয়তা</p>
                    </div>
                </div>
            </div>

            <!-- ডান পাশে রিচ বেন্টো ফটো কোলাজ (৩টি ছবি একসাথে সংগঠিত) -->
            <div class="lg:col-span-6 sofra-enter" style="--delay: 120ms">
                <div class="grid grid-cols-12 gap-3">
                    <div class="col-span-12 relative rounded-panel overflow-hidden border border-gray-200 shadow-tgtg group">
                        <img src="{{ asset('images/sofra-hero-table.jpg') }}"
                             alt="প্রতিবেশীদের সাথে তাজা খাবার ভাগাভাগির কমিউনিটি টেবিল"
                             class="w-full h-56 sm:h-[16.5rem] object-cover group-hover:scale-105 transition-transform duration-700 ease-out-expo">
                        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 via-black/30 to-transparent px-4 py-3 flex items-center justify-between text-white">
                            <span class="font-bold text-base sm:text-lg">সম্মানের সাথে খাবার ভাগাভাগি</span>
                            <span class="text-xs sm:text-sm bg-emerald-500/90 px-2.5 py-0.5 rounded-full font-bold">শূন্য অপচয়</span>
                        </div>
                    </div>
                    <div class="col-span-6 relative rounded-card overflow-hidden border border-gray-200 shadow-sm group">
                        <img src="{{ asset('images/sofra-bd-biryani.jpg') }}"
                             alt="বাংলাদেশি কাচ্চি বিরিয়ানি"
                             class="w-full h-36 sm:h-[10.5rem] object-cover group-hover:scale-105 transition-transform duration-700 ease-out-expo">
                        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/75 to-transparent px-3 py-2 text-white text-sm font-bold">
                            তাজা রান্না করা খাবার
                        </div>
                    </div>
                    <div class="col-span-6 relative rounded-card overflow-hidden border border-gray-200 shadow-sm group">
                        <img src="{{ asset('images/sofra-community-handoff.jpg') }}"
                             alt="স্বেচ্ছাসেবকের হাতে নিরাপদ হস্তান্তর"
                             class="w-full h-36 sm:h-[10.5rem] object-cover group-hover:scale-105 transition-transform duration-700 ease-out-expo">
                        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/75 to-transparent px-3 py-2 text-white text-sm font-bold">
                            নিরাপদ কমিউনিটি হস্তান্তর
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================
         ২. বাংলাদেশের খাবারের ধরন (৪টি পূর্ণ ছবিসহ অর্গানাইজড কার্ড)
         ========================================================= -->
    <section class="bg-white py-10 sm:py-12 border-b border-gray-200">
        <div class="w-full px-[5%]">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-6" data-reveal>
                <div>
                    <span class="tgtg-pretitle">প্রতিদিনের তাজা খাবার</span>
                    <h2 class="tgtg-display-h1 text-tgtg-ink mt-0.5">কী ধরনের উদ্বৃত্ত খাবার শেয়ার করা হয়?</h2>
                </div>
                <a href="{{ route('search.index') }}" class="text-base font-bold text-tgtg-teal hover:underline">সব ক্যাটাগরি দেখুন →</a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach ([
                    ['কাচ্চি ও বিরিয়ানি', 'রেস্তোরাঁ ও অনুষ্ঠানের তাজা বিরিয়ানি ও পোলাও', 'images/sofra-bd-biryani.jpg', 'Biryani'],
                    ['ভুনা খিচুড়ি ও ভাত', 'ঘরোয়া ও হোটেলের পুষ্টিকর খিচুড়ি ও তরকারি', 'images/sofra-bd-khichuri.jpg', 'Khichuri'],
                    ['তাজা বেকারি ও রুটি', 'বেকারির অবিক্রীত পাউরুটি, বন ও পরোটা', 'images/sofra-bd-bakery.jpg', 'Bakery'],
                    ['মৌসুমি শাকসবজি ও ফল', 'বাজার ও পরিবারের তাজা শাকসবজি ও ফলমূল', 'images/sofra-bd-produce.jpg', 'Produce'],
                ] as $idx => [$title, $desc, $img, $q])
                    <a href="{{ route('search.index', ['q' => $q]) }}"
                       data-reveal data-reveal-delay="{{ $idx * 60 }}"
                       class="group relative rounded-card overflow-hidden border border-gray-200 shadow-sm hover:shadow-tgtg transition-all duration-300 aspect-[4/3] flex items-end">
                        <img src="{{ asset($img) }}" alt="{{ $title }}" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out-expo">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/30 to-transparent"></div>
                        <div class="relative z-10 p-4 text-white">
                            <h3 class="font-bold text-xl leading-snug group-hover:text-tgtg-yellow transition-colors">{{ $title }}</h3>
                            <p class="text-sm text-white/85 mt-0.5 leading-snug">{{ $desc }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <!-- =========================================================
         ৩. এখনই আপনার আশেপাশে প্রস্তুত খাবার (ছবিসহ ভিজ্যুয়াল কার্ড)
         ========================================================= -->
    <section class="bg-tgtg-cream py-10 sm:py-12 border-b border-gray-200" x-data="{ filter: 'all' }">
        <div class="w-full px-[5%]">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-3 mb-6" data-reveal>
                <div>
                    <span class="tgtg-pretitle">সরাসরি আপডেট</span>
                    <h2 class="tgtg-display-h1 text-tgtg-ink mt-0.5">এখনই সংগ্রহযোগ্য বিনামূল্যের খাবার</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="filter = 'all'" :class="filter === 'all' ? 'ui-pill-filter-active' : 'ui-pill-filter'">সব খাবার</button>
                    <button type="button" @click="filter = 'delivery'" :class="filter === 'delivery' ? 'ui-pill-filter-active' : 'ui-pill-filter'">স্বেচ্ছাসেবক ডেলিভারি</button>
                    <button type="button" @click="filter = 'urgent'" :class="filter === 'urgent' ? 'ui-pill-filter-active' : 'ui-pill-filter'">জরুরি (&lt;৯০ মি.)</button>
                    <a href="{{ route('map.index') }}" class="ui-btn-secondary min-h-[44px] px-4 py-1.5 text-base">ম্যাপে দেখুন →</a>
                </div>
            </div>

            @if($recentListings->isEmpty())
                <div data-reveal class="ui-card p-6 sm:p-8 flex flex-col md:flex-row items-center justify-between gap-6">
                    <div class="space-y-2 text-center md:text-left">
                        <h3 class="tgtg-display-h2 text-tgtg-ink">এই মুহূর্তে কোনো খাবার তালিকাভুক্ত নেই</h3>
                        <p class="text-base text-gray-600 max-w-xl">সারাদিন নতুন তাজা খাবার যুক্ত হয় — অথবা খাদ্যদাতা হিসেবে নিবন্ধন করে এখনই আপনার উদ্বৃত্ত খাবার শেয়ার করুন।</p>
                    </div>
                    <div class="flex flex-wrap justify-center gap-3 shrink-0">
                        <a href="{{ route('register') }}" class="ui-btn-primary">খাবার দান করুন</a>
                        <a href="{{ route('map.index') }}" class="ui-btn-secondary">লাইভ ম্যাপ খুলুন</a>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach($recentListings as $idx => $item)
                        @php
                            $mins = max(0, (int) $item->remainingMinutes());
                            $urgencyPct = min(100, max(12, (int) round(($mins / 240) * 100)));
                            $hasDelivery = $item->delivery_welcome ? 'true' : 'false';
                            $isUrgent = $mins <= 90 ? 'true' : 'false';
                            $cardPhoto = $mealPhotos[$idx % count($mealPhotos)];
                        @endphp
                        <a href="{{ route('listings.show', $item) }}"
                           x-show="filter === 'all' || (filter === 'delivery' && {{ $hasDelivery }}) || (filter === 'urgent' && {{ $isUrgent }})"
                           x-transition.opacity.duration.200ms
                           data-reveal data-reveal-delay="{{ ($idx % 3) * 60 }}"
                           class="group ui-card-interactive overflow-hidden flex flex-col">
                            <div class="relative h-40 overflow-hidden bg-gray-100">
                                <img src="{{ asset($cardPhoto) }}" alt="{{ $item->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out-expo">
                                <div class="absolute top-3 left-3">
                                    <span class="px-2.5 py-1 rounded-md bg-white/95 backdrop-blur-sm text-tgtg-teal text-xs font-bold shadow-sm">{{ $item->category?->name }}</span>
                                </div>
                                <div class="absolute top-3 right-3">
                                    <span class="px-2.5 py-1 rounded-md {{ $mins <= 60 ? 'bg-tgtg-coral text-white' : 'bg-black/75 text-white' }} text-xs font-bold shadow-sm">{{ $toBn($mins) }} মি. বাকি</span>
                                </div>
                            </div>

                            <div class="p-4 flex-1 space-y-2.5">
                                <h3 class="font-bold text-xl text-tgtg-ink group-hover:text-tgtg-teal transition-colors leading-snug">{{ $item->title }}</h3>
                                <p class="text-base text-gray-600">
                                    <strong class="font-bold text-tgtg-ink">{{ $toBn($item->available_quantity) }} {{ $item->unit }}</strong> · {{ $item->donor?->publicName() }}
                                </p>

                                @if($item->delivery_welcome || $item->caution)
                                    <div class="flex flex-wrap gap-1.5">
                                        @if($item->delivery_welcome)
                                            <span class="ui-badge-blue text-xs py-0.5 px-2.5">স্বেচ্ছাসেবক ডেলিভারি</span>
                                        @endif
                                        @if($item->caution)
                                            <span class="ui-badge-amber text-xs py-0.5 px-2.5">সতর্কতা প্রযোজ্য</span>
                                        @endif
                                    </div>
                                @endif

                                <div class="sofra-route-rail">
                                    <div class="sofra-route-rail-fill" style="width: {{ $urgencyPct }}%"></div>
                                </div>
                            </div>

                            <div class="px-4 py-3 bg-gray-50 border-t border-gray-100 flex items-center justify-between gap-2 text-sm">
                                <span class="truncate text-gray-600">{{ $item->donor?->isHouseholdDonor() ? 'আশেপাশের আনুমানিক এলাকা' : $item->address }}</span>
                                <span class="font-bold text-tgtg-teal shrink-0 group-hover:translate-x-1 transition-transform">সংগ্রহ করুন →</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <!-- =========================================================
         ৪. সিস্টেমের ৫টি ভূমিকা + ৫টি কমিউনিটি ছবির গ্যালারি স্ট্রিপ
         ========================================================= -->
    <section id="roles-flow" class="bg-white border-b border-gray-200 py-10 sm:py-12 scroll-mt-14"
             x-data="{
                role: 'donor',
                roles: {
                    donor: {
                        img: '{{ asset('images/sofra-role-donor.jpg') }}',
                        alt: 'বাংলাদেশি রেস্তোরাঁর শেফ উদ্বৃত্ত খাবার প্যাক করছেন',
                        badge: 'ভূমিকা ০১ · খাদ্যদাতা',
                        title: 'মাত্র ৩০ সেকেন্ডে উদ্বৃত্ত খাবার নিরাপদে দান করুন',
                        desc: 'রেস্তোরাঁ, বেকারি বা বাসাবাড়ির তাজা উদ্বৃত্ত খাবার নিরাপদ মেয়াদ ও অ্যালার্জেন তথ্যসহ পোস্ট করুন। নিয়মিত দানের জন্য অটো শিডিউল এবং পয়েন্ট ও ব্যাজ অর্জন করুন।',
                        features: ['স্বয়ংক্রিয় মেয়াদ নির্ধারণ ও নিরাপত্তা যাচাই', 'সাপ্তাহিক নিয়মিত দানের শিডিউল সুবিধা', 'পয়েন্ট, লেভেল (ব্রোঞ্জ থেকে ডায়মন্ড) ও ইমপ্যাক্ট ড্যাশবোর্ড'],
                        cta: 'খাদ্যদাতা হিসেবে যোগ দিন',
                        href: '{{ route('register') }}'
                    },
                    recipient: {
                        img: '{{ asset('images/sofra-role-family.jpg') }}',
                        alt: 'বাংলাদেশি পরিবার সম্মানের সাথে একসাথে খাবার গ্রহণ করছে',
                        badge: 'ভূমিকা ০২ · খাদ্যগ্রহীতা',
                        title: 'সম্পূর্ণ বিনামূল্যে ও সম্মানের সাথে কাছাকাছি খাবার সংগ্রহ',
                        desc: 'র‍্যাঙ্কড স্মার্ট সার্চ ও লাইভ ম্যাপে নিজের খাদ্যাভ্যাস ও অ্যালার্জি অনুযায়ী খাবার খুঁজুন। ৬-অঙ্কের গোপন কোডে কোনো জড়তা ছাড়াই খাবার সংগ্রহ করুন।',
                        features: ['দূরত্ব, জরুরিতা ও সুনামের ভিত্তিতে স্মার্ট সার্চ', 'সর্বোচ্চ ৩টি ওয়াচ জোন ও তাৎক্ষণিক বিজ্ঞপ্তি', 'ব্যক্তিগত তথ্য ও অ্যালার্জি সুরক্ষা ব্যবস্থা'],
                        cta: 'কাছাকাছি খাবার খুঁজুন',
                        href: '{{ route('map.index') }}'
                    },
                    volunteer: {
                        img: '{{ asset('images/sofra-role-volunteer.jpg') }}',
                        alt: 'বাংলাদেশি শিক্ষার্থী স্বেচ্ছাসেবক সাইকেলে খাবার ডেলিভারি করছেন',
                        badge: 'ভূমিকা ০৩ · স্বেচ্ছাসেবক ডেলিভারি',
                        title: 'অসহায় ও বয়স্ক পরিবারের দোরগোড়ায় খাবার পৌঁছে দিন',
                        desc: 'আপনার যাতায়াতের পথে আশেপাশের ডেলিভারি অনুরোধ গ্রহণ করুন। পিকআপ ও ডেলিভারির জন্য আলাদা দুই ধাপের কোড যাচাইয়ের মাধ্যমে নিরাপদ হস্তান্তর নিশ্চিত হয়।',
                        features: ['লাইভ ডেলিভারি পুল ও সহজ গ্রহণ প্রক্রিয়া', 'দুই ধাপের কোড যাচাই (পিকআপ ও ডেলিভারি)', 'কমিউনিটি লিডারবোর্ডে পয়েন্ট ও স্বীকৃতি'],
                        cta: 'স্বেচ্ছাসেবক হিসেবে যুক্ত হোন',
                        href: '{{ route('register') }}'
                    },
                    ngo: {
                        img: '{{ asset('images/sofra-role-ngo.jpg') }}',
                        alt: 'বাংলাদেশি এনজিও স্বেচ্ছাসেবকরা বড় পরিসরে খাবারের বক্স গুছিয়ে রাখছেন',
                        badge: 'ভূমিকা ০৪ · এনজিও ও আশ্রয়কেন্দ্র',
                        title: 'নির্ধারিত রুটে বড় পরিমাণে নিয়মিত খাবার সংগ্রহ',
                        desc: 'ফুড ব্যাংক, মাদ্রাসা বা আশ্রয়কেন্দ্রের জন্য অংশীদার রেস্তোরাঁগুলো থেকে নিয়মিত বাল্ক কালেকশন রুট তৈরি করুন এবং দক্ষতার সাথে বিতরণ করুন।',
                        features: ['একাধিক দাতা নিয়ে স্বয়ংক্রিয় রুট পরিকল্পনা', 'নিয়মিত সাপ্তাহিক বাল্ক সংগ্রহের সময়সূচি', 'প্রতিটি স্টপে নিরাপদ হস্তান্তর নিশ্চিতকরণ'],
                        cta: 'এনজিও হিসেবে নিবন্ধন করুন',
                        href: '{{ route('register') }}'
                    },
                    safety: {
                        img: '{{ asset('images/sofra-community-handoff.jpg') }}',
                        alt: 'নিরাপদ কোড যাচাইয়ের মাধ্যমে খাবারের বক্স হস্তান্তর',
                        badge: 'ভূমিকা ০৫ · নিরাপত্তা ও মডারেশন',
                        title: 'প্রতিটি খাবারের মান, গোপনীয়তা ও বিশ্বাসযোগ্যতা সুরক্ষিত',
                        desc: 'প্রতি ৫ মিনিটে মেয়াদোত্তীর্ণ খাবার স্বয়ংক্রিয়ভাবে সরিয়ে ফেলা হয়। পারস্পরিক রেটিং, গোপন চ্যাট ফিল্টার ও অ্যাডমিন মডারেশন প্ল্যাটফর্মকে নিরাপদ রাখে।',
                        features: ['প্রতি ৫ মিনিটে স্বয়ংক্রিয় এক্সপায়ারি চেক', 'পারিবারিক ঠিকানায় ~২০০ মিটার গোপনীয়তা অফসেট', 'ফোন নম্বর/লিংক গোপন রেখে নিরাপদ চ্যাট ও বিরোধ নিষ্পত্তি'],
                        cta: 'লাইভ প্ল্যাটফর্ম দেখুন',
                        href: '{{ route('search.index') }}'
                    }
                }
             }">
        <div class="w-full px-[5%]">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-3 mb-5" data-reveal>
                <div>
                    <span class="tgtg-pretitle">সমন্বিত কমিউনিটি ব্যবস্থা</span>
                    <h2 class="tgtg-display-h1 text-tgtg-ink mt-0.5">একই প্ল্যাটফর্মে ৫টি ভূমিকা</h2>
                </div>
                <div class="flex items-center gap-2 overflow-x-auto pb-1">
                    <button type="button" @click="role = 'donor'" :class="role === 'donor' ? 'ui-pill-filter-active shrink-0' : 'ui-pill-filter shrink-0'">খাদ্যদাতা</button>
                    <button type="button" @click="role = 'recipient'" :class="role === 'recipient' ? 'ui-pill-filter-active shrink-0' : 'ui-pill-filter shrink-0'">খাদ্যগ্রহীতা</button>
                    <button type="button" @click="role = 'volunteer'" :class="role === 'volunteer' ? 'ui-pill-filter-active shrink-0' : 'ui-pill-filter shrink-0'">স্বেচ্ছাসেবক</button>
                    <button type="button" @click="role = 'ngo'" :class="role === 'ngo' ? 'ui-pill-filter-active shrink-0' : 'ui-pill-filter shrink-0'">এনজিও</button>
                    <button type="button" @click="role = 'safety'" :class="role === 'safety' ? 'ui-pill-filter-active shrink-0' : 'ui-pill-filter shrink-0'">নিরাপত্তা</button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
                <div data-reveal class="lg:col-span-5 flex flex-col gap-3">
                    <div class="rounded-panel overflow-hidden border border-gray-200 shadow-tgtg bg-gray-100 flex-1">
                        <img :src="roles[role].img"
                             :alt="roles[role].alt"
                             class="w-full h-64 sm:h-[20rem] object-cover transition-opacity duration-300">
                    </div>
                    <!-- ৫টি ভূমিকার ক্লিকেবল ফটো থাম্বনেইল স্ট্রিপ -->
                    <div class="grid grid-cols-5 gap-2">
                        @foreach ([
                            ['donor', 'images/sofra-role-donor.jpg', 'খাদ্যদাতা'],
                            ['recipient', 'images/sofra-role-family.jpg', 'পরিবার'],
                            ['volunteer', 'images/sofra-role-volunteer.jpg', 'স্বেচ্ছাসেবক'],
                            ['ngo', 'images/sofra-role-ngo.jpg', 'এনজিও'],
                            ['safety', 'images/sofra-community-handoff.jpg', 'নিরাপত্তা'],
                        ] as [$key, $thumb, $label])
                            <button type="button" @click="role = '{{ $key }}'"
                                    :class="role === '{{ $key }}' ? 'ring-2 ring-tgtg-teal opacity-100' : 'opacity-65 hover:opacity-100'"
                                    class="relative rounded-lg overflow-hidden aspect-[4/3] transition-all cursor-pointer">
                                <img src="{{ asset($thumb) }}" alt="{{ $label }}" class="w-full h-full object-cover">
                                <span class="absolute inset-x-0 bottom-0 bg-black/65 text-white text-[11px] font-bold py-0.5 text-center">{{ $label }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div data-reveal data-reveal-delay="70" class="lg:col-span-7 flex">
                    <div class="ui-card p-6 sm:p-7 flex-1 flex flex-col justify-between space-y-4">
                        <div class="space-y-3.5">
                            <span class="ui-badge-green" x-text="roles[role].badge"></span>
                            <h3 class="tgtg-display-h2 text-tgtg-ink" x-text="roles[role].title"></h3>
                            <p class="text-[17px] sm:text-[18px] text-gray-600 leading-relaxed" x-text="roles[role].desc"></p>

                            <ul class="space-y-2.5 pt-1">
                                <template x-for="feat in roles[role].features" :key="feat">
                                    <li class="flex items-start gap-2.5 text-[16px] sm:text-[17px] text-tgtg-ink font-medium">
                                        <svg class="w-5 h-5 text-tgtg-teal shrink-0 mt-1" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        <span x-text="feat"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>

                        <div class="pt-4 border-t border-gray-100">
                            <a :href="roles[role].href" class="ui-btn-primary w-full sm:w-auto">
                                <span x-text="roles[role].cta"></span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/></svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =========================================================
         ৫. ইন্টারেক্টিভ প্রভাব ক্যালকুলেটর + ৪ ধাপের প্রক্রিয়া
         ========================================================= -->
    <section id="impact-simulator" class="bg-tgtg-teal-dark sofra-arch-grid text-white py-10 sm:py-14"
             x-data="{
                mealsPerWeek: 35,
                bn(n) { return window.toBn ? window.toBn(n.toLocaleString('en-US')) : n; }
             }">
        <div class="w-full px-[5%] grid grid-cols-1 lg:grid-cols-12 gap-7 items-center">
            <div class="lg:col-span-7 space-y-4" data-reveal>
                <span class="inline-flex items-center gap-2 text-sm font-bold text-tgtg-yellow">ইন্টারেক্টিভ প্রভাব হিসাব</span>
                <h2 class="tgtg-display-h1 text-white">আপনার সামান্য উদ্যোগ কত মানুষের ক্ষুধা মেটাতে পারে?</h2>

                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="mealsPerWeek = 10" :class="mealsPerWeek === 10 ? 'bg-tgtg-yellow text-tgtg-deep border-tgtg-yellow' : 'bg-white/10 text-white border-white/20 hover:bg-white/20'" class="px-3.5 py-1.5 rounded-control border text-sm sm:text-base font-bold transition-colors">পরিবার (১০/সপ্তাহ)</button>
                    <button type="button" @click="mealsPerWeek = 35" :class="mealsPerWeek === 35 ? 'bg-tgtg-yellow text-tgtg-deep border-tgtg-yellow' : 'bg-white/10 text-white border-white/20 hover:bg-white/20'" class="px-3.5 py-1.5 rounded-control border text-sm sm:text-base font-bold transition-colors">হোটেল/ক্যাফে (৩৫/সপ্তাহ)</button>
                    <button type="button" @click="mealsPerWeek = 90" :class="mealsPerWeek === 90 ? 'bg-tgtg-yellow text-tgtg-deep border-tgtg-yellow' : 'bg-white/10 text-white border-white/20 hover:bg-white/20'" class="px-3.5 py-1.5 rounded-control border text-sm sm:text-base font-bold transition-colors">রেস্তোরাঁ (৯০/সপ্তাহ)</button>
                    <button type="button" @click="mealsPerWeek = 180" :class="mealsPerWeek === 180 ? 'bg-tgtg-yellow text-tgtg-deep border-tgtg-yellow' : 'bg-white/10 text-white border-white/20 hover:bg-white/20'" class="px-3.5 py-1.5 rounded-control border text-sm sm:text-base font-bold transition-colors">কমিউনিটি সেন্টার (১৮০/সপ্তাহ)</button>
                </div>

                <div class="rounded-card bg-white/10 backdrop-blur-sm border border-white/15 p-5 space-y-4">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <label for="sofraMealSlider" class="text-base sm:text-lg font-semibold text-white">প্রতি সপ্তাহে শেয়ার করা খাবার</label>
                        <span class="font-bold text-3xl text-tgtg-yellow" x-text="bn(mealsPerWeek) + ' প্লেট'"></span>
                    </div>

                    <input id="sofraMealSlider" type="range" min="5" max="200" step="5" x-model.number="mealsPerWeek"
                           class="w-full h-2.5 rounded-full bg-white/20 accent-[#F5C443] cursor-pointer">

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="rounded-control bg-tgtg-forest/80 border border-white/15 p-3.5">
                            <p class="text-sm text-white/80">মাসিক খাবারের প্লেট</p>
                            <p class="font-bold text-3xl text-emerald-300 mt-0.5" x-text="bn(mealsPerWeek * 4)"></p>
                        </div>
                        <div class="rounded-control bg-tgtg-forest/80 border border-white/15 p-3.5">
                            <p class="text-sm text-white/80">দরিদ্র পরিবারের সাশ্রয়</p>
                            <p class="font-bold text-3xl text-tgtg-yellow mt-0.5" x-text="'৳' + bn(mealsPerWeek * 4 * 120)"></p>
                        </div>
                        <div class="rounded-control bg-tgtg-forest/80 border border-white/15 p-3.5">
                            <p class="text-sm text-white/80">কার্বন রোধ (মাসিক)</p>
                            <p class="font-bold text-3xl text-white mt-0.5" x-text="bn(Math.round(mealsPerWeek * 4 * 0.45 * 2.5)) + ' কেজি'"></p>
                        </div>
                    </div>
                </div>
            </div>

            <div id="how-it-works" class="lg:col-span-5 space-y-3 scroll-mt-14" data-reveal data-reveal-delay="80">
                <p class="text-sm font-bold text-emerald-300">কীভাবে সোফরা কাজ করে</p>
                @foreach ([
                    ['০১', 'উদ্বৃত্ত খাবার পোস্ট করুন', 'নিরাপদ মেয়াদ, পরিমাণ ও অ্যালার্জেন তথ্যসহ খাবার প্রকাশ করুন।'],
                    ['০২', 'লাইভ ম্যাপে খুঁজুন', 'দূরত্ব ও জরুরিতা অনুযায়ী আশেপাশের বিনামূল্যের খাবার দেখুন।'],
                    ['০৩', '৬-অঙ্কের কোডে সংগ্রহ', 'নিঃসংকোচে রিজার্ভ করুন এবং নিরাপদ কোডে খাবার গ্রহণ করুন।'],
                    ['০৪', 'প্রভাব ও স্বীকৃতি অর্জন', 'রক্ষা করা খাবার, কার্বন হ্রাস ও কমিউনিটি ব্যাজ ট্র্যাক করুন।'],
                ] as [$num, $title, $desc])
                    <div class="flex items-start gap-3 p-3.5 rounded-card bg-white/[0.08] border border-white/15 hover:bg-white/[0.12] transition-colors">
                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-control bg-tgtg-yellow text-tgtg-deep font-bold text-base shrink-0">{{ $num }}</span>
                        <div>
                            <h3 class="font-bold text-lg text-white leading-snug">{{ $title }}</h3>
                            <p class="text-sm sm:text-[15px] text-white/80 mt-0.5 leading-snug">{{ $desc }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- =========================================================
         ৬. সমাপনী আহ্বান
         ========================================================= -->
    <section class="bg-tgtg-cream py-8 sm:py-10">
        <div class="w-full px-[5%]">
            <div data-reveal class="ui-card p-6 sm:p-7 flex flex-col md:flex-row md:items-center justify-between gap-5">
                <div>
                    <h2 class="tgtg-display-h2 text-tgtg-ink">আজ রাতে আপনার রান্নাঘরে কি বাড়তি খাবার আছে?</h2>
                    <p class="text-base sm:text-[17px] text-gray-600 mt-1">ফেলে না দিয়ে সোফরায় শেয়ার করুন — আপনার এক প্লেট খাবার একজন প্রতিবেশীর মুখে হাসি ফোটাবে।</p>
                </div>
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
                    @auth
                        <a href="{{ route('dashboard') }}" class="ui-btn-primary">ড্যাশবোর্ডে যান</a>
                    @else
                        <a href="{{ route('register') }}" class="ui-btn-primary">বিনামূল্যে যুক্ত হোন</a>
                        <a href="{{ route('map.index') }}" class="ui-btn-secondary">লাইভ ম্যাপ দেখুন</a>
                    @endauth
                </div>
            </div>
        </div>
    </section>
</x-app-layout>
