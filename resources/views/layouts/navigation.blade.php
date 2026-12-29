@php
    $useSidebar = auth()->check() && ! (request()->routeIs('home') || ($fullBleed ?? false));
@endphp

@if($useSidebar)
    @php
        $u = auth()->user();
        $navLink = fn (bool $active) => $active
            ? 'flex items-center gap-3 px-3.5 py-2.5 min-h-[46px] rounded-xl bg-emerald-50 text-tgtg-teal font-bold text-[18px] transition-colors'
            : 'flex items-center gap-3 px-3.5 py-2.5 min-h-[46px] rounded-xl text-gray-700 hover:bg-gray-100 hover:text-tgtg-ink font-semibold text-[18px] transition-colors';
    @endphp

    <div x-show="sidebarOpen"
         x-cloak
         x-transition.opacity.duration.150ms
         @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-black/30 backdrop-blur-[1px] lg:hidden"></div>

    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-50 w-[264px] bg-white border-r border-gray-200 flex flex-col transition-transform duration-200 ease-out-expo lg:translate-x-0">
        <div class="h-1 bg-gradient-to-r from-tgtg-teal via-tgtg-emerald to-tgtg-yellow shrink-0"></div>
        <div class="min-h-[64px] px-4 py-2 border-b border-gray-200 flex items-center justify-between shrink-0">
            <a href="{{ route('home') }}" class="flex items-center">
                <img src="{{ asset('images/sofra-logo.png?v=2') }}" alt="সোফরা" class="h-12 w-auto object-contain">
            </a>
            <button @click="sidebarOpen = false" type="button" class="lg:hidden p-1.5 rounded-control text-gray-500 hover:bg-gray-100" aria-label="মেনু বন্ধ করুন">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        @if($u->isDonor())
            <div class="px-3 pt-3">
                <a href="{{ route('listings.create') }}" class="ui-btn-primary w-full min-h-[46px] py-2 text-[17px]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5"/></svg>
                    <span>উদ্বৃত্ত খাবার পোস্ট</span>
                </a>
            </div>
        @endif

        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
            <div class="space-y-1">
                <p class="px-3 text-sm font-bold text-gray-400 mb-1">খুঁজুন</p>
                <a href="{{ route('dashboard') }}" class="{{ $navLink(request()->routeIs('dashboard')) }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6"/></svg>
                    <span>ড্যাশবোর্ড</span>
                </a>
                <a href="{{ route('map.index') }}" class="{{ $navLink(request()->routeIs('map.*')) }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.4-2.7A1 1 0 013 16.4V5.6a1 1 0 011.4-.9L9 7m0 13l6-3m-6 3V7m6 10l4.6 2.3a1 1 0 001.4-.9V7.6a1 1 0 00-.6-.9L15 4m0 13V4m0 0L9 7"/></svg>
                    <span>লাইভ খাদ্য ম্যাপ</span>
                </a>
                <a href="{{ route('search.index') }}" class="{{ $navLink(request()->routeIs('search.*')) }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/></svg>
                    <span>খাবার খুঁজুন</span>
                </a>
            </div>

            <div class="space-y-1">
                <p class="px-3 text-sm font-bold text-gray-400 mb-1">কার্যক্রম</p>

                @if($u->isDonor())
                    <a href="{{ route('listings.index') }}" class="{{ $navLink(request()->routeIs('listings.index', 'listings.edit')) }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10"/></svg>
                        <span>আমার তালিকা</span>
                    </a>
                    <a href="{{ route('schedules.index') }}" class="{{ $navLink(request()->routeIs('schedules.*')) }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>নিয়মিত সময়সূচি</span>
                    </a>
                    <a href="{{ route('ngo.donor.stops') }}" class="{{ $navLink(request()->routeIs('ngo.donor.*')) }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>এনজিও পিকআপ</span>
                    </a>
                    <a href="{{ route('dashboard.impact') }}" class="{{ $navLink(request()->routeIs('dashboard.impact')) }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <span>প্রভাব প্রতিবেদন</span>
                    </a>
                @endif

                @if(in_array($u->role?->value, ['recipient', 'ngo']))
                    <a href="{{ route('claims.index') }}" class="{{ $navLink(request()->routeIs('claims.*')) }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        <span>আমার সংগ্রহ</span>
                    </a>
                @endif

                @if($u->isRole('recipient'))
                    <a href="{{ route('dietary.edit') }}" class="{{ $navLink(request()->routeIs('dietary.*')) }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        <span>খাদ্যাভ্যাস</span>
                    </a>
                @endif

                @if(in_array($u->role?->value, ['recipient', 'volunteer']))
                    <a href="{{ route('alerts.index') }}" class="{{ $navLink(request()->routeIs('alerts.*')) }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>সতর্কতা এলাকা</span>
                    </a>
                @endif

                @if($u->isRole('volunteer'))
                    <a href="{{ route('volunteer.dashboard') }}" class="{{ $navLink(request()->routeIs('volunteer.*')) }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.6a1 1 0 01.9.5l2.3 4.5a1 1 0 01.2.6V16a1 1 0 01-1 1h-1"/></svg>
                        <span>ডেলিভারি তালিকা</span>
                    </a>
                @endif

                @if($u->isRole('ngo'))
                    <a href="{{ route('ngo.index') }}" class="{{ $navLink(request()->routeIs('ngo.index')) }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        <span>বাল্ক সংগ্রহ রুট</span>
                    </a>
                @endif

                @if($u->isAdmin())
                    <a href="{{ route('admin.console') }}" class="{{ $navLink(request()->routeIs('admin.console')) }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                        <span>অ্যাডমিন কনসোল</span>
                    </a>
                    <a href="{{ route('admin.analytics') }}" class="{{ $navLink(request()->routeIs('admin.analytics')) }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
                        <span>অ্যানালিটিক্স</span>
                    </a>
                @endif
            </div>

            <div class="space-y-1">
                <p class="px-3 text-sm font-bold text-gray-400 mb-1">কমিউনিটি</p>
                <a href="{{ route('leaderboard.index') }}" class="{{ $navLink(request()->routeIs('leaderboard.*')) }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                    <span>লিডারবোর্ড</span>
                </a>
                <a href="{{ route('points.index') }}" class="{{ $navLink(request()->routeIs('points.*')) }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span class="flex-1">পয়েন্ট</span>
                    <span class="text-sm text-gray-500 font-bold tabular-nums">{{ $u->total_points }}</span>
                </a>
                <a href="{{ route('badges.index') }}" class="{{ $navLink(request()->routeIs('badges.*')) }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                    <span>লেভেল ও ব্যাজ</span>
                </a>
                <a href="{{ route('disputes.index') }}" class="{{ $navLink(request()->routeIs('disputes.*')) }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>বিরোধ নিষ্পত্তি</span>
                </a>
                <a href="{{ route('notifications.index') }}" class="{{ $navLink(request()->routeIs('notifications.*')) }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    <span class="flex-1">বিজ্ঞপ্তি</span>
                    <span x-show="unread > 0" x-cloak x-text="window.toBn ? window.toBn(unread) : unread" class="px-2 py-0.5 text-xs font-bold rounded-full bg-tgtg-coral text-white"></span>
                </a>
            </div>
        </nav>

        <div class="p-3 border-t border-gray-200 bg-gray-50/70 shrink-0">
            <div class="flex items-center justify-between gap-2">
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 min-w-0 hover:opacity-80">
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-tgtg-teal font-bold text-base">{{ mb_substr($u->name, 0, 1) }}</span>
                    <div class="min-w-0">
                        <p class="text-[16px] font-bold text-tgtg-ink truncate">{{ $u->name }}</p>
                        <p class="text-xs text-gray-500 truncate">{{ $u->role?->label() }}</p>
                    </div>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="p-2 rounded-control text-gray-500 hover:text-red-600 hover:bg-gray-100 transition-colors" title="লগআউট">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>
@else
    <!-- কাস্টম সোফরা পিল-ডক নেভিগেশন বার -->
    <header x-data="{ mobileOpen: false }" data-scroll-header class="bg-white/92 backdrop-blur-xl border-b border-[#064E3B]/10 sticky top-0 z-40 transition-shadow duration-200">
        <!-- সূক্ষ্ম বাংলা হেরিটেজ টপ অ্যাকসেন্ট লাইন -->
        <div class="h-[3px] w-full bg-gradient-to-r from-tgtg-teal via-tgtg-emerald to-tgtg-yellow"></div>

        <div class="w-full px-[5%]">
            <div class="flex items-center justify-between min-h-[70px] py-2 gap-4">
                <!-- কাস্টম ব্র্যান্ড লোগো -->
                <a href="{{ route('home') }}" class="flex items-center shrink-0 group">
                    <img src="{{ asset('images/sofra-logo.png?v=2') }}" alt="সোফরা" class="h-12 sm:h-14 w-auto object-contain transition-transform duration-200 group-hover:scale-[1.03]">
                </a>

                <!-- কাস্টম সেন্টার পিল ডক -->
                <nav class="hidden lg:flex items-center gap-1 p-1.5 rounded-full bg-tgtg-cream border border-[#064E3B]/10 shadow-inner">
                    <a href="{{ route('map.index') }}"
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-[19px] font-bold transition-all duration-200 {{ request()->routeIs('map.*') ? 'bg-white text-tgtg-teal shadow-sm' : 'text-gray-700 hover:text-tgtg-teal hover:bg-white/70' }}">
                        <span class="sofra-live-dot !w-2 !h-2"></span>
                        <span>লাইভ ম্যাপ</span>
                    </a>
                    <a href="{{ route('search.index') }}"
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-[19px] font-bold transition-all duration-200 {{ request()->routeIs('search.*') ? 'bg-white text-tgtg-teal shadow-sm' : 'text-gray-700 hover:text-tgtg-teal hover:bg-white/70' }}">
                        <span>খাবার খুঁজুন</span>
                    </a>
                    <a href="{{ route('home') }}#roles-flow"
                       class="inline-flex items-center px-4 py-2 rounded-full text-[19px] font-bold text-gray-700 hover:text-tgtg-teal hover:bg-white/70 transition-all duration-200">
                        <span>কারা যুক্ত</span>
                    </a>
                    <a href="{{ route('home') }}#how-it-works"
                       class="inline-flex items-center px-4 py-2 rounded-full text-[19px] font-bold text-gray-700 hover:text-tgtg-teal hover:bg-white/70 transition-all duration-200">
                        <span>কীভাবে কাজ করে</span>
                    </a>
                </nav>

                <!-- কাস্টম রাইট অ্যাকশন -->
                <div class="hidden md:flex items-center gap-3 shrink-0">
                    <!-- ভাষা পরিবর্তন বাটন (বাং / EN) -->
                    <button type="button"
                            data-no-i18n
                            data-lang-toggle
                            onclick="window.sofraToggleLocale && window.sofraToggleLocale()"
                            title="Switch Language (বাংলা / English)"
                            class="inline-flex items-center gap-0.5 p-1 rounded-full bg-tgtg-cream border border-[#064E3B]/15 hover:border-tgtg-teal transition-colors shrink-0">
                        <span data-lang-pill="bn" class="px-2 py-0.5 rounded-full text-xs font-bold bg-tgtg-teal text-white shadow-sm transition-colors">বাং</span>
                        <span data-lang-pill="en" class="px-2 py-0.5 rounded-full text-xs font-bold text-gray-500 transition-colors">EN</span>
                    </button>

                    @auth
                        <a href="{{ route('dashboard') }}" class="ui-btn-primary rounded-full px-6 min-h-[48px] text-[18px]">
                            আমার ড্যাশবোর্ড
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="px-4 py-2 rounded-full text-[19px] font-bold text-gray-700 hover:text-tgtg-teal hover:bg-tgtg-cream transition-colors">
                            লগইন
                        </a>
                        <a href="{{ route('register') }}" class="ui-btn-primary rounded-full px-6 min-h-[48px] text-[18px]">
                            <span>খাবার দান করুন</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/></svg>
                        </a>
                    @endauth
                </div>

                <!-- মোবাইল ভাষা ও মেনু বাটন -->
                <div class="flex items-center gap-2 lg:hidden">
                    <button type="button"
                            data-no-i18n
                            data-lang-toggle
                            onclick="window.sofraToggleLocale && window.sofraToggleLocale()"
                            title="Switch Language (বাংলা / English)"
                            class="inline-flex items-center gap-0.5 p-1 rounded-full bg-tgtg-cream border border-[#064E3B]/15">
                        <span data-lang-pill="bn" class="px-2 py-0.5 rounded-full text-xs font-bold bg-tgtg-teal text-white">বাং</span>
                        <span data-lang-pill="en" class="px-2 py-0.5 rounded-full text-xs font-bold text-gray-500">EN</span>
                    </button>
                    <button @click="mobileOpen = !mobileOpen" type="button" class="inline-flex items-center justify-center w-11 h-11 rounded-xl border border-gray-200 bg-tgtg-cream text-tgtg-ink hover:border-tgtg-teal transition-colors" aria-label="মেনু">
                        <svg x-show="!mobileOpen" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                        <svg x-show="mobileOpen" x-cloak class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- মোবাইল ড্রয়ার -->
        <div x-show="mobileOpen" x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             class="lg:hidden bg-white border-t border-gray-200 px-[5%] py-4 space-y-1.5 shadow-lg">
            <a href="{{ route('home') }}" class="block px-4 py-2.5 rounded-xl text-[19px] font-bold text-gray-800 hover:bg-tgtg-cream">হোম</a>
            <a href="{{ route('map.index') }}" class="flex items-center gap-2.5 px-4 py-2.5 rounded-xl text-[19px] font-bold text-gray-800 hover:bg-tgtg-cream">
                <span class="sofra-live-dot !w-2 !h-2"></span>
                <span>লাইভ খাদ্য ম্যাপ</span>
            </a>
            <a href="{{ route('search.index') }}" class="block px-4 py-2.5 rounded-xl text-[19px] font-bold text-gray-800 hover:bg-tgtg-cream">খাবার খুঁজুন</a>
            <a href="{{ route('home') }}#roles-flow" @click="mobileOpen = false" class="block px-4 py-2.5 rounded-xl text-[19px] font-bold text-gray-800 hover:bg-tgtg-cream">কারা যুক্ত</a>
            <a href="{{ route('home') }}#how-it-works" @click="mobileOpen = false" class="block px-4 py-2.5 rounded-xl text-[19px] font-bold text-gray-800 hover:bg-tgtg-cream">কীভাবে কাজ করে</a>
            <div class="grid grid-cols-2 gap-3 pt-3 mt-2 border-t border-gray-100">
                @auth
                    <a href="{{ route('dashboard') }}" class="ui-btn-primary col-span-2 w-full rounded-full">আমার ড্যাশবোর্ড</a>
                @else
                    <a href="{{ route('login') }}" class="ui-btn-secondary w-full rounded-full">লগইন</a>
                    <a href="{{ route('register') }}" class="ui-btn-primary w-full rounded-full">খাবার দান করুন</a>
                @endauth
            </div>
        </div>
    </header>
@endif
