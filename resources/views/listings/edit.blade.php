<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">তালিকা সম্পাদনা করুন</h1>
            <a href="{{ route('listings.show', $listing) }}" class="ui-btn-secondary self-start sm:self-auto">তালিকায় ফিরে যান</a>
        </div>
    </x-slot>

    <form method="POST" action="{{ route('listings.update', $listing) }}" enctype="multipart/form-data" class="ui-card ui-card-body space-y-4 max-w-3xl">
        @csrf @method('PUT')
        <input type="hidden" name="address" value="{{ $listing->address }}">
        <input type="hidden" name="lat" value="{{ $listing->lat }}">
        <input type="hidden" name="lng" value="{{ $listing->lng }}">

        <div>
            <label class="ui-label">খাবারের নাম</label>
            <input type="text" name="title" value="{{ old('title', $listing->title) }}" required class="ui-input">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="ui-label">ক্যাটাগরি</label>
                <select name="food_category_id" class="ui-select">
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected($listing->food_category_id == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="ui-label">মোট পরিমাণ ({{ $listing->unit }})</label>
                <input type="number" step="0.5" name="quantity" value="{{ old('quantity', $listing->quantity) }}" required class="ui-input">
                <input type="hidden" name="unit" value="{{ $listing->unit }}">
            </div>
            <div>
                <label class="ui-label">তৈরির সময়</label>
                <input type="datetime-local" name="prepared_at" value="{{ $listing->prepared_at->format('Y-m-d\TH:i') }}" required class="ui-input">
            </div>
            <div>
                <label class="ui-label">নিরাপদ থাকার সময়সীমা</label>
                <input type="datetime-local" name="safe_until" value="{{ $listing->safe_until->format('Y-m-d\TH:i') }}" required class="ui-input">
            </div>
        </div>

        <input type="hidden" name="is_cooked" value="{{ $listing->is_cooked ? 1 : 0 }}">
        <input type="hidden" name="disclaimer_accepted" value="{{ $listing->disclaimer_accepted ? 1 : 0 }}">

        <button type="submit" class="ui-btn-primary w-full sm:w-auto">পরিবর্তন সংরক্ষণ করুন</button>
    </form>
</x-app-layout>
