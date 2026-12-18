<section>
    <header>
        <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">
            পাসওয়ার্ড হালনাগাদ করুন
        </h2>

        <p class="mt-1 text-sm text-tgtg-muted">
            আপনার অ্যাকাউন্ট সুরক্ষিত রাখতে একটি দীর্ঘ ও শক্তিশালী পাসওয়ার্ড ব্যবহার করুন।
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('put')

        <div>
            <x-input-label for="update_password_current_password" value="বর্তমান পাসওয়ার্ড" />
            <x-text-input id="update_password_current_password" name="current_password" type="password" class="mt-1 block w-full" autocomplete="current-password" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password" value="নতুন পাসওয়ার্ড" />
            <x-text-input id="update_password_password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="update_password_password_confirmation" value="পাসওয়ার্ড নিশ্চিত করুন" />
            <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>সংরক্ষণ করুন</x-primary-button>

            @if (session('status') === 'password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-tgtg-muted"
                >সংরক্ষিত হয়েছে।</p>
            @endif
        </div>
    </form>
</section>
