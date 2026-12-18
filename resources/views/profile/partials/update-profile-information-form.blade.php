<section>
    <header>
        <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">
            প্রোফাইলের তথ্য
        </h2>

        <p class="mt-1 text-sm text-tgtg-muted">
            আপনার অ্যাকাউন্টের প্রোফাইল তথ্য এবং ইমেইল ঠিকানা হালনাগাদ করুন।
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" value="নাম" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="ইমেইল" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-tgtg-ink">
                        আপনার ইমেইল ঠিকানাটি যাচাই করা হয়নি।

                        <button form="send-verification" class="underline text-sm text-tgtg-muted hover:text-tgtg-ink rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-tgtg-teal">
                            যাচাইকরণ ইমেইল পুনরায় পাঠাতে এখানে ক্লিক করুন।
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-tgtg-teal">
                            আপনার ইমেইল ঠিকানায় একটি নতুন যাচাইকরণ লিংক পাঠানো হয়েছে।
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>সংরক্ষণ করুন</x-primary-button>

            @if (session('status') === 'profile-updated')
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
