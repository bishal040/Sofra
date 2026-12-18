<section class="space-y-6">
    <header>
        <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">
            অ্যাকাউন্ট মুছে ফেলুন
        </h2>

        <p class="mt-1 text-sm text-tgtg-muted">
            আপনার অ্যাকাউন্ট মুছে ফেলা হলে এর সকল তথ্য ও ডেটা স্থায়ীভাবে মুছে যাবে। অ্যাকাউন্ট মুছে ফেলার আগে আপনার প্রয়োজনীয় কোনো তথ্য সংরক্ষণ করতে চাইলে তা ডাউনলোড করে নিন।
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >অ্যাকাউন্ট মুছে ফেলুন</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">
                আপনি কি নিশ্চিত যে আপনি আপনার অ্যাকাউন্ট মুছে ফেলতে চান?
            </h2>

            <p class="mt-1 text-sm text-tgtg-muted">
                আপনার অ্যাকাউন্ট মুছে ফেলা হলে এর সকল তথ্য ও ডেটা স্থায়ীভাবে মুছে যাবে। স্থায়ীভাবে অ্যাকাউন্ট মুছে ফেলার বিষয়টি নিশ্চিত করতে অনুগ্রহ করে আপনার পাসওয়ার্ড দিন।
            </p>

            <div class="mt-6">
                <x-input-label for="password" value="পাসওয়ার্ড" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4"
                    placeholder="পাসওয়ার্ড"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    বাতিল করুন
                </x-secondary-button>

                <x-danger-button class="ms-3">
                    অ্যাকাউন্ট মুছে ফেলুন
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
