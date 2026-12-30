<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-gray-900">Dietary & Allergen Profile (F-22)</h2>
        <p class="text-xs text-gray-500">Your search results automatically hide listings with your excluded FDA allergens unless you enable the override toggle.</p>
    </x-slot>

    <form method="POST" action="{{ route('dietary.update') }}" class="rounded-xl bg-white border p-6 space-y-6 max-w-3xl">
        @csrf
        @method('PUT')

        <div>
            <h3 class="font-semibold text-gray-900 mb-2">Dietary Preferences</h3>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                @php $selectedDietary = $profile?->dietaryTags?->pluck('id')?->all() ?? []; @endphp
                @foreach($dietaryTags as $tag)
                    <label class="flex items-center gap-2 p-3 rounded-lg border cursor-pointer hover:bg-emerald-50">
                        <input type="checkbox" name="dietary_tag_ids[]" value="{{ $tag->id }}" @checked(in_array($tag->id, $selectedDietary)) class="rounded text-emerald-600">
                        <span class="text-sm">{{ $tag->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div>
            <h3 class="font-semibold text-gray-900 mb-2">Excluded Allergens (9 FDA Major Allergens)</h3>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                @php $selectedAllergens = $profile?->excludedAllergens?->pluck('id')?->all() ?? []; @endphp
                @foreach($allergens as $a)
                    <label class="flex items-center gap-2 p-3 rounded-lg border cursor-pointer hover:bg-red-50">
                        <input type="checkbox" name="allergen_tag_ids[]" value="{{ $a->id }}" @checked(in_array($a->id, $selectedAllergens)) class="rounded text-red-600">
                        <span class="text-sm">{{ $a->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <button type="submit" class="px-5 py-2.5 rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-700">Save Preferences</button>
    </form>
</x-app-layout>
