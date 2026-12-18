<x-guest-layout>
    <div class="mb-7">
        <span class="tgtg-pretitle text-tgtg-emerald">আন্দোলনে যোগ দিন</span>
        <h1 class="tgtg-display-h2 text-tgtg-teal mt-1">নতুন অ্যাকাউন্ট তৈরি করুন</h1>
        <p class="text-base text-tgtg-muted mt-2">অতিরিক্ত খাবার বাঁচাতে আপনি কীভাবে সাহায্য করতে চান তা বেছে নিন।</p>
    </div>

    <form method="POST" action="{{ route('register') }}" x-data="{ role: '{{ old('role', 'recipient') }}' }" class="space-y-5">
        @csrf

        <!-- Role picker as TGTG-style tiles -->
        <div>
            <span class="ui-label">আমি চাই…</span>
            <input type="hidden" name="role" :value="role">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ([
                    'recipient' => ['খাবার খুঁজুন', 'অতিরিক্ত খাবার খুঁজুন ও সংগ্রহ করুন'],
                    'donor' => ['খাবার শেয়ার করুন', 'রেস্তোরাঁ বা বাসাবাড়ির দাতা'],
                    'volunteer' => ['খাবার পৌঁছে দিন', 'খাবার সংগ্রহ ও বিতরণ করুন'],
                    'ngo' => ['অনেককে খাওয়ান', 'এনজিও / আশ্রয়কেন্দ্রের বড় সংগ্রহ'],
                ] as $value => [$title, $desc])
                    <button type="button" @click="role = '{{ $value }}'"
                            :class="role === '{{ $value }}' ? 'border-tgtg-teal bg-tgtg-mint-soft ring-2 ring-tgtg-teal/25' : 'border-[#d6dede] bg-white hover:border-tgtg-emerald'"
                            class="text-left rounded-2xl border-[1.5px] px-4 py-3.5 transition-all">
                        <span class="block font-display font-black uppercase text-lg text-tgtg-teal leading-tight">{{ $title }}</span>
                        <span class="block text-sm text-tgtg-muted mt-0.5">{{ $desc }}</span>
                    </button>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('role')" />
        </div>

        <div>
            <x-input-label for="name" :value="'পূর্ণ নাম'" />
            <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="email" :value="'ইমেইল'" />
                <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" />
                <x-input-error :messages="$errors->get('email')" />
            </div>
            <div>
                <x-input-label for="phone" :value="'ফোন নম্বর (ঐচ্ছিক)'" />
                <x-text-input id="phone" type="text" name="phone" :value="old('phone')" placeholder="+88017..." />
                <x-input-error :messages="$errors->get('phone')" />
            </div>
        </div>

        <div x-show="role === 'donor'" x-cloak class="p-5 rounded-2xl bg-tgtg-cream border border-[#d6dede] space-y-4">
            <div>
                <x-input-label for="donor_type" :value="'দাতার ধরন'" />
                <select id="donor_type" name="donor_type" class="ui-select">
                    <option value="household" @selected(old('donor_type') === 'household')>বাসাবাড়ি / ব্যক্তি</option>
                    <option value="restaurant" @selected(old('donor_type') === 'restaurant')>রেস্তোরাঁ / খাদ্য প্রতিষ্ঠান</option>
                </select>
                <x-input-error :messages="$errors->get('donor_type')" />
            </div>

            <label class="flex items-start gap-3 text-base text-tgtg-ink cursor-pointer">
                <input type="checkbox" name="ngo_opt_in" value="1" class="mt-0.5 w-5 h-5 rounded-md border-[#bfc9c9] text-tgtg-teal focus:ring-tgtg-teal" @checked(old('ngo_opt_in'))>
                <span>এনজিও-র নিয়মিত বড় সংগ্রহ রুটে যুক্ত হতে সম্মত</span>
            </label>

            <label class="flex items-start gap-3 text-base text-tgtg-ink font-medium cursor-pointer">
                <input type="checkbox" name="legal_disclaimer_accepted" value="1" class="mt-0.5 w-5 h-5 rounded-md border-[#bfc9c9] text-tgtg-teal focus:ring-tgtg-teal" @checked(old('legal_disclaimer_accepted'))>
                <span>আমি খাদ্য নিরাপত্তা ঘোষণাপত্রে সম্মত: আমি কেবল নিরাপদ ও সঠিকভাবে সংরক্ষিত অতিরিক্ত খাবার শেয়ার করব এবং তৈরির সময় ও অ্যালার্জেন সম্পর্কে সঠিক তথ্য জানাব।</span>
            </label>
            <x-input-error :messages="$errors->get('legal_disclaimer_accepted')" />
        </div>

        <div x-show="role === 'ngo'" x-cloak class="p-5 rounded-2xl bg-tgtg-cream border border-[#d6dede] space-y-4">
            <div>
                <x-input-label for="organization_name" :value="'সংস্থা / আশ্রয়কেন্দ্রের নাম'" />
                <x-text-input id="organization_name" type="text" name="organization_name" :value="old('organization_name')" />
                <x-input-error :messages="$errors->get('organization_name')" />
            </div>
            <div>
                <x-input-label for="registration_number" :value="'নিবন্ধন নম্বর (ঐচ্ছিক)'" />
                <x-text-input id="registration_number" type="text" name="registration_number" :value="old('registration_number')" />
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="password" :value="'পাসওয়ার্ড'" />
                <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password')" />
            </div>
            <div>
                <x-input-label for="password_confirmation" :value="'পাসওয়ার্ড নিশ্চিত করুন'" />
                <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password_confirmation')" />
            </div>
        </div>

        <button type="submit" class="ui-btn-primary w-full text-lg">অ্যাকাউন্ট তৈরি করুন</button>

        <p class="text-center text-base text-tgtg-muted pt-1">
            আগেই নিবন্ধন করেছেন? <a class="font-bold text-tgtg-teal hover:text-tgtg-emerald underline underline-offset-4" href="{{ route('login') }}">সাইন ইন করুন</a>
        </p>
    </form>
</x-guest-layout>
