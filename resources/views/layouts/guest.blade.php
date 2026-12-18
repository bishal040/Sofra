<!DOCTYPE html>
<html lang="bn">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>সোফরা — খাবার ভাগাভাগি, আশার আলো</title>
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
                    <div class="flex items-center gap-5 text-base font-semibold text-gray-700">
                        <a href="{{ route('map.index') }}" class="hover:text-tgtg-teal transition-colors">লাইভ ম্যাপ</a>
                        <a href="{{ route('search.index') }}" class="hover:text-tgtg-teal transition-colors">খাবার খুঁজুন</a>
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
