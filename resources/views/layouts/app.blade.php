<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>সোফরা — খাবার ভাগাভাগি, আশার আলো</title>
        <script>window.__SOFRA_LOCALE = @json(app()->getLocale());</script>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Noto+Sans+Bengali:wght@400;500;600;700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-tgtg-cream text-tgtg-ink selection:bg-emerald-100 selection:text-tgtg-teal"
          x-data="{ sidebarOpen: false, unread: 0 }"
          x-init="
            @auth
            const poll = () => fetch('{{ route('notifications.poll') }}').then(r => r.ok ? r.json() : null).then(d => { if (d) unread = d.unread_count; }).catch(() => {});
            poll();
            setInterval(poll, 15000);
            @endauth
          ">
        @include('layouts.navigation')

        @php
            $isHome = request()->routeIs('home') || ($fullBleed ?? false);
            $useSidebar = auth()->check() && ! $isHome;
        @endphp

        <div class="{{ $useSidebar ? 'lg:pl-[256px]' : '' }} min-h-screen flex flex-col">
            @if($useSidebar)
                <header data-scroll-header class="bg-white/95 backdrop-blur-md border-b border-gray-200 sticky top-0 z-30 transition-shadow duration-200">
                    <div class="w-full px-[5%] min-h-[56px] py-2 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <button @click="sidebarOpen = true" type="button" class="lg:hidden inline-flex items-center justify-center w-10 h-10 -ml-1 rounded-control border border-gray-200 text-gray-700 hover:bg-gray-50 shrink-0" aria-label="মেনু খুলুন">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                            </button>
                            <div class="min-w-0 flex-1">
                                @isset($header)
                                    {{ $header }}
                                @else
                                    <h1 class="font-bold text-xl sm:text-2xl text-tgtg-ink">সোফরা</h1>
                                @endisset
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button"
                                    data-no-i18n
                                    data-lang-toggle
                                    onclick="window.sofraToggleLocale && window.sofraToggleLocale()"
                                    title="Switch Language (বাংলা / English)"
                                    class="inline-flex items-center gap-0.5 p-1 rounded-full bg-tgtg-cream border border-[#064E3B]/15 hover:border-tgtg-teal transition-colors shrink-0">
                                <span data-lang-pill="bn" class="px-2 py-0.5 rounded-full text-xs font-bold bg-tgtg-teal text-white shadow-sm transition-colors">বাং</span>
                                <span data-lang-pill="en" class="px-2 py-0.5 rounded-full text-xs font-bold text-gray-500 transition-colors">EN</span>
                            </button>
                            <a href="{{ route('map.index') }}" class="hidden md:inline-flex items-center gap-2 px-3.5 py-1.5 min-h-[40px] rounded-control border border-gray-200 bg-white text-[15px] font-semibold text-gray-700 hover:bg-gray-50 hover:text-tgtg-teal transition-colors">
                                <span class="sofra-live-dot !w-2 !h-2"></span>
                                <span>লাইভ ম্যাপ</span>
                            </a>
                            <a href="{{ route('notifications.index') }}" class="relative inline-flex items-center justify-center w-10 h-10 rounded-control border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 transition-colors" title="বিজ্ঞপ্তি">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                <span x-show="unread > 0" x-cloak x-text="window.toBn ? window.toBn(unread) : unread" class="absolute -top-1 -right-1 min-w-[20px] h-[20px] px-1 rounded-full bg-tgtg-coral text-white text-xs font-bold flex items-center justify-center"></span>
                            </a>
                            <a href="{{ route('profile.edit') }}" class="hidden sm:inline-flex items-center px-3.5 py-1.5 min-h-[40px] rounded-control border border-gray-200 bg-white text-[15px] font-semibold text-gray-700 hover:bg-gray-50 transition-colors">
                                অ্যাকাউন্ট
                            </a>
                        </div>
                    </div>
                </header>
            @else
                @isset($header)
                    <header class="bg-white border-b border-gray-200">
                        <div class="w-full max-w-[1360px] mx-auto py-4 px-[5%]">
                            {{ $header }}
                        </div>
                    </header>
                @endisset
            @endif

            @if($isHome)
                <main class="flex-1 w-full">
                    @if (session('status'))
                        <div class="max-w-[1360px] mx-auto px-3 sm:px-5 pt-3">
                            <div x-data="{ show: true }" x-show="show" x-transition.opacity class="rounded-card bg-emerald-50 border border-emerald-200 px-4 py-3 text-base text-emerald-900 flex items-center justify-between gap-3">
                                <span class="font-semibold">{{ session('status') }}</span>
                                <button @click="show = false" type="button" class="text-sm font-semibold text-emerald-700 hover:underline">বন্ধ করুন</button>
                            </div>
                        </div>
                    @endif
                    {{ $slot }}
                </main>
            @else
                <main class="flex-1 w-full px-[5%] py-6 sm:py-8">
                    @if (session('status'))
                        <div x-data="{ show: true }" x-show="show" x-transition.opacity class="mb-4 rounded-card bg-emerald-50 border border-emerald-200 px-4 py-3 text-base text-emerald-900 flex items-center justify-between gap-3">
                            <span class="font-semibold">{{ session('status') }}</span>
                            <button @click="show = false" type="button" class="text-sm font-semibold text-emerald-700 hover:underline">বন্ধ করুন</button>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-4 rounded-card bg-red-50 border border-red-200 px-4 py-3 text-base text-red-800">
                            <p class="font-bold mb-1">অনুগ্রহ করে নিচের তথ্যগুলো যাচাই করুন</p>
                            <ul class="list-disc list-inside space-y-0.5 text-[15px]">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            @endif

            <!-- সংক্ষিপ্ত ও পরিচ্ছন্ন বাংলা ফুটার -->
            <footer class="bg-white border-t border-gray-200 text-gray-700 mt-auto">
                <div class="w-full px-[5%] py-9">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-7 items-start pb-7 border-b border-gray-200">
                        <div class="md:col-span-5 space-y-2.5">
                            <a href="{{ route('home') }}" class="inline-flex items-center">
                                <img src="{{ asset('images/sofra-logo.png?v=2') }}" alt="সোফরা" class="h-16 sm:h-20 w-auto object-contain">
                            </a>
                            <p class="text-[20px] text-gray-600 max-w-md leading-relaxed">
                                খাবার ভাগাভাগি, আশার আলো — বাংলাদেশের প্রতিটি এলাকায় উদ্বৃত্ত খাবার ক্ষুধার্ত মানুষের কাছে সম্মানের সাথে পৌঁছে দেওয়ার কমিউনিটি প্ল্যাটফর্ম।
                            </p>
                        </div>

                        <div class="md:col-span-4 grid grid-cols-2 gap-6 text-[20px]">
                            <div class="space-y-2.5">
                                <p class="font-bold text-[22px] text-tgtg-ink">প্ল্যাটফর্ম</p>
                                <ul class="space-y-2 font-medium">
                                    <li><a href="{{ route('map.index') }}" class="hover:text-tgtg-teal transition-colors">লাইভ খাদ্য ম্যাপ</a></li>
                                    <li><a href="{{ route('search.index') }}" class="hover:text-tgtg-teal transition-colors">উদ্বৃত্ত খাবার খুঁজুন</a></li>
                                    <li><a href="{{ route('home') }}#how-it-works" class="hover:text-tgtg-teal transition-colors">কীভাবে কাজ করে</a></li>
                                </ul>
                            </div>
                            <div class="space-y-2.5">
                                <p class="font-bold text-[22px] text-tgtg-ink">কমিউনিটি</p>
                                <ul class="space-y-2 font-medium">
                                    @auth
                                        <li><a href="{{ route('dashboard') }}" class="hover:text-tgtg-teal transition-colors">ড্যাশবোর্ড</a></li>
                                        <li><a href="{{ route('leaderboard.index') }}" class="hover:text-tgtg-teal transition-colors">লিডারবোর্ড</a></li>
                                        <li><a href="{{ route('badges.index') }}" class="hover:text-tgtg-teal transition-colors">ব্যাজ ও প্রভাব</a></li>
                                    @else
                                        <li><a href="{{ route('register') }}" class="hover:text-tgtg-teal transition-colors">খাবার দান করুন</a></li>
                                        <li><a href="{{ route('register') }}" class="hover:text-tgtg-teal transition-colors">স্বেচ্ছাসেবক হোন</a></li>
                                        <li><a href="{{ route('login') }}" class="hover:text-tgtg-teal transition-colors">লগইন</a></li>
                                    @endauth
                                </ul>
                            </div>
                        </div>

                        <div class="md:col-span-3 flex flex-col items-start md:items-end gap-2">
                            <span class="text-[22px] font-bold text-tgtg-teal">ক্ষুধামুক্ত বাংলাদেশ গড়ার অঙ্গীকার</span>
                            <span class="text-[19px] text-gray-600 font-medium">১ কেজি খাবার রক্ষা = ২.৫ কেজি কার্বন রোধ</span>
                        </div>
                    </div>

                    <div class="pt-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-[18px] text-gray-600 font-medium">
                        <span>© ২০২৬ সোফরা বাংলাদেশ — সর্বস্বত্ব সংরক্ষিত</span>
                        <span>ক্ষুধা ও দারিদ্র্য বিমোচনে সম্মিলিত উদ্যোগ</span>
                    </div>
                </div>
            </footer>
        </div>
    </body>
</html>
