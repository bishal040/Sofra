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
    <body class="font-sans antialiased bg-tgtg-cream text-tgtg-ink">
        <div class="min-h-screen flex flex-col">
            <header class="bg-white border-b border-gray-200">
                <div class="max-w-[1360px] mx-auto px-3 sm:px-5 h-[60px] flex items-center justify-between gap-4">
                    <a href="{{ route('home') }}" class="flex items-center">
                        <img src="{{ asset('images/sofra-logo.png?v=2') }}" alt="সোফরা" class="h-12 w-auto object-contain">
                    </a>
                    <div class="flex items-center gap-4 text-base font-semibold text-gray-700">
                        <a href="{{ route('map.index') }}" class="hover:text-tgtg-teal transition-colors">লাইভ ম্যাপ</a>
                        <a href="{{ route('search.index') }}" class="hover:text-tgtg-teal transition-colors">খাবার খুঁজুন</a>
                        <button type="button"
                                data-no-i18n
                                data-lang-toggle
                                onclick="window.sofraToggleLocale && window.sofraToggleLocale()"
                                title="Switch Language (বাংলা / English)"
                                class="inline-flex items-center gap-0.5 p-1 rounded-full bg-tgtg-cream border border-[#064E3B]/15 hover:border-tgtg-teal transition-colors shrink-0">
                            <span data-lang-pill="bn" class="px-2 py-0.5 rounded-full text-xs font-bold bg-tgtg-teal text-white shadow-sm transition-colors">বাং</span>
                            <span data-lang-pill="en" class="px-2 py-0.5 rounded-full text-xs font-bold text-gray-500 transition-colors">EN</span>
                        </button>
                    </div>
                </div>
            </header>

            <main class="flex-1 flex items-center justify-center px-3 py-6 sm:py-8">
                <div class="w-full max-w-md ui-card p-5 sm:p-6 shadow-tgtg sofra-enter">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </body>
</html>
