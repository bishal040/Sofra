<x-guest-layout>
    <div class="mb-6">
        <span class="tgtg-pretitle text-tgtg-emerald">অ্যাকাউন্ট পুনরুদ্ধার</span>
        <h1 class="tgtg-display-h2 text-tgtg-teal mt-1">পাসওয়ার্ড রিসেট করুন</h1>
        <p class="text-base text-tgtg-muted mt-2">
            আপনার ইমেইল ঠিকানা দিন, আমরা নতুন পাসওয়ার্ড সেট করার জন্য একটি লিংক পাঠিয়ে দেব।
        </p>
    </div>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" :value="'ইমেইল'" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <x-primary-button class="w-full text-lg">
            পাসওয়ার্ড রিসেট লিংক পাঠান
        </x-primary-button>

        <p class="text-center text-base text-tgtg-muted">
            <a href="{{ route('login') }}" class="font-bold text-tgtg-teal underline underline-offset-4">সাইন ইন পেজে ফিরে যান</a>
        </p>
    </form>
</x-guest-layout>
