<x-guest-layout>
    <div class="mb-5">
        <span class="tgtg-pretitle">অ্যাকাউন্টে প্রবেশ</span>
        <h1 class="tgtg-display-h2 text-tgtg-ink mt-1">সোফরায় লগইন করুন</h1>
        <p class="text-base text-gray-600 mt-1">আপনার খাবারের তালিকা, সংগ্রহ ও ডেলিভারি পরিচালনা করুন।</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="ui-label">ইমেইল ঠিকানা</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="আপনার ইমেইল লিখুন" class="ui-input" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="text-[15px] sm:text-base font-semibold text-tgtg-ink">পাসওয়ার্ড</label>
                @if (Route::has('password.request'))
                    <a class="text-sm font-semibold text-tgtg-teal hover:underline" href="{{ route('password.request') }}">
                        পাসওয়ার্ড ভুলে গেছেন?
                    </a>
                @endif
            </div>
            <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••" class="ui-input" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <label for="remember_me" class="inline-flex items-center gap-2.5 cursor-pointer">
            <input id="remember_me" type="checkbox" class="w-4 h-4 rounded border-gray-300 text-tgtg-teal focus:ring-tgtg-teal" name="remember">
            <span class="text-base text-tgtg-ink">আমাকে লগইন অবস্থায় রাখুন</span>
        </label>

        <button type="submit" class="ui-btn-primary w-full">লগইন করুন</button>

        <p class="text-center text-base text-gray-600 pt-1">
            সোফরায় নতুন? <a href="{{ route('register') }}" class="font-bold text-tgtg-teal hover:underline">বিনামূল্যে অ্যাকাউন্ট তৈরি করুন</a>
        </p>
    </form>
</x-guest-layout>
