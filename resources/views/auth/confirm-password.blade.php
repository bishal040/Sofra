<x-guest-layout>
    <div class="mb-4 text-sm text-tgtg-muted">
        এটি অ্যাপ্লিকেশনের একটি সুরক্ষিত অংশ। এগিয়ে যাওয়ার আগে অনুগ্রহ করে আপনার পাসওয়ার্ড নিশ্চিত করুন।
    </div>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="'পাসওয়ার্ড'" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex justify-end mt-4">
            <x-primary-button>
                নিশ্চিত করুন
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
