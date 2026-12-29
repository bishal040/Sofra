<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">খাদ্যাভ্যাস ও অ্যালার্জেন পছন্দসমূহ</h1>
            <p class="text-sm text-tgtg-muted">আলাদাভাবে পরিবর্তন না করা হলে, অনুসন্ধানে আপনার বাদ দেওয়া এফডিএ (FDA) অ্যালার্জেনযুক্ত খাবারের তালিকা স্বয়ংক্রিয়ভাবে বাদ দেওয়া হবে।</p>
        </div>
    </x-slot>

    <form method="POST" action="{{ route('dietary.update') }}" class="max-w-4xl space-y-5">
        @csrf
        @method('PUT')

        <div class="ui-card ui-card-body space-y-4">
            <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">খাদ্যাভ্যাস ট্যাগসমূহ</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                @php $selectedDietary = $profile?->dietaryTags?->pluck('id')?->all() ?? []; @endphp
                @foreach($dietaryTags as $tag)
                    <label class="flex items-center gap-3 p-3.5 rounded-lg border border-[#e3e8e8] cursor-pointer hover:bg-tgtg-cream">
                        <input type="checkbox" name="dietary_tag_ids[]" value="{{ $tag->id }}" @checked(in_array($tag->id, $selectedDietary)) class="w-4 h-4 rounded border-[#c8d0d0] text-tgtg-teal focus:ring-tgtg-teal">
                        <span class="text-base font-medium text-tgtg-ink">{{ $tag->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="ui-card ui-card-body space-y-4">
            <div>
                <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">বাদ দেওয়া অ্যালার্জেনসমূহ (৯টি প্রধান এফডিএ অ্যালার্জেন)</h2>
                <p class="text-sm text-tgtg-muted mt-0.5">নিচে নির্বাচিত যেকোনো অ্যালার্জেনযুক্ত খাবারের তালিকা ডিফল্টভাবে লুকানো থাকবে।</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                @php $selectedAllergens = $profile?->excludedAllergens?->pluck('id')?->all() ?? []; @endphp
                @foreach($allergens as $a)
                    <label class="flex items-center gap-3 p-3.5 rounded-lg border border-[#e3e8e8] cursor-pointer hover:bg-tgtg-coral-soft/40">
                        <input type="checkbox" name="allergen_tag_ids[]" value="{{ $a->id }}" @checked(in_array($a->id, $selectedAllergens)) class="w-4 h-4 rounded border-[#c8d0d0] text-red-600 focus:ring-red-600">
                        <span class="text-base font-medium text-tgtg-ink">{{ $a->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <button type="submit" class="ui-btn-primary w-full sm:w-auto">পছন্দসমূহ সংরক্ষণ করুন</button>
    </form>
</x-app-layout>
