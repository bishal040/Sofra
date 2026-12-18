<x-guest-layout>
    <div class="mb-4 text-sm text-tgtg-muted">
        নিবন্ধন করার জন্য ধন্যবাদ! শুরু করার আগে, আমরা যে লিংকটি আপনার ইমেইলে পাঠিয়েছি তাতে ক্লিক করে আপনার ইমেইল ঠিকানা যাচাই করুন। যদি ইমেইলটি না পেয়ে থাকেন, তবে আমরা আনন্দের সাথে আরেকটি পাঠিয়ে দেব।
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-tgtg-teal">
            নিবন্ধনের সময় দেওয়া আপনার ইমেইল ঠিকানায় একটি নতুন যাচাইকরণ লিংক পাঠানো হয়েছে।
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button>
                    যাচাইকরণ ইমেইল পুনরায় পাঠান
                </x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="underline text-sm text-tgtg-muted hover:text-tgtg-ink rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-tgtg-teal">
                লগ আউট
            </button>
        </form>
    </div>
</x-guest-layout>
