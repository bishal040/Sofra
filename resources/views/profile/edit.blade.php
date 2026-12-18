<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">অ্যাকাউন্ট সেটিংস</h1>
            <p class="text-sm text-tgtg-muted">আপনার প্রোফাইলের তথ্য, পাসওয়ার্ড এবং অ্যাকাউন্টের নিরাপত্তা পরিচালনা করুন।</p>
        </div>
    </x-slot>

    <div class="max-w-3xl space-y-5">
        <div class="ui-card ui-card-body">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="ui-card ui-card-body">
            @include('profile.partials.update-password-form')
        </div>

        <div class="ui-card ui-card-body">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-app-layout>
