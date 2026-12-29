<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-gray-900">NGO Bulk Collection Routes (F-14)</h2>
        <p class="text-xs text-gray-500">Stops are ordered automatically using nearest-neighbour routing and verified per stop with a 6-digit code.</p>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <form method="POST" action="{{ route('ngo.store') }}" class="rounded-xl bg-white border p-5 space-y-3">
            @csrf
            <h3 class="font-semibold text-gray-900">Create Recurring Route</h3>
            <input type="text" name="name" required placeholder="e.g., Dhanmondi Evening Run" class="w-full rounded-lg border-gray-300 text-sm">
            <div class="grid grid-cols-2 gap-2">
                <select name="collection_day" class="rounded-lg border-gray-300 text-sm">
                    @foreach([1=>'Monday',2=>'Tuesday',3=>'Wednesday',4=>'Thursday',5=>'Friday',6=>'Saturday',7=>'Sunday'] as $k => $v)
                        <option value="{{ $k }}">{{ $v }}</option>
                    @endforeach
                </select>
                <input type="time" name="collection_time" value="19:00" required class="rounded-lg border-gray-300 text-sm">
            </div>
            <input type="number" name="capacity" value="100" required placeholder="Vehicle capacity (servings/kg)" class="w-full rounded-lg border-gray-300 text-sm">
            <input type="hidden" name="start_lat" value="{{ $defaultCenter['lat'] }}">
            <input type="hidden" name="start_lng" value="{{ $defaultCenter['lng'] }}">

            <div>
                <p class="text-xs font-medium text-gray-700 mb-1">Select Opted-In Donors</p>
                <div class="max-h-40 overflow-y-auto space-y-1 border rounded-lg p-2">
                    @forelse($optedInDonors as $donor)
                        <label class="flex items-center gap-2 text-xs">
                            <input type="checkbox" name="donor_ids[]" value="{{ $donor->id }}" class="rounded text-emerald-600">
                            <span>{{ $donor->name }} ({{ $donor->donor_type?->label() }})</span>
                        </label>
                    @empty
                        <p class="text-xs text-gray-500">No opted-in donors available.</p>
                    @endforelse
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-emerald-600 text-white text-sm font-semibold">Create & Sort Route</button>
        </form>

        <div class="lg:col-span-2 space-y-4">
            @forelse($schedules as $s)
                <div class="rounded-xl bg-white border p-5 space-y-3">
                    <div class="flex justify-between">
                        <div>
                            <h3 class="font-semibold text-gray-900">{{ $s->name }}</h3>
                            <p class="text-xs text-gray-500">Capacity: {{ $s->capacity }} · Time: {{ $s->collection_time }}</p>
                        </div>
                        <span class="text-xs px-2 py-1 rounded bg-emerald-50 text-emerald-700">{{ $s->status->label() }}</span>
                    </div>

                    @foreach($s->occurrences as $occ)
                        <div class="border-t pt-3">
                            <p class="text-xs font-semibold text-gray-700 mb-2">Run: {{ $occ->scheduled_at->format('M d, Y H:i') }} ({{ $occ->status->label() }})</p>
                            <div class="space-y-2">
                                @foreach($occ->stops as $stop)
                                    <div class="flex flex-wrap items-center justify-between gap-2 p-2.5 rounded bg-gray-50 text-xs">
                                        <div>
                                            <span class="font-bold">#{{ $stop->route_order }}</span> {{ $stop->donor->name }} · {{ $stop->address }}
                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-white border">{{ $stop->status->label() }}</span>
                                        </div>
                                        @if(in_array($stop->status->value, ['awaiting_confirmation', 'confirmed']))
                                            <form method="POST" action="{{ route('ngo.verify_stop', $stop) }}" class="flex items-center gap-1.5">
                                                @csrf
                                                <input type="text" name="code" maxlength="6" required placeholder="6-digit code" class="w-28 rounded border-gray-300 text-xs font-mono">
                                                <input type="number" step="0.5" name="collected_quantity" value="{{ $stop->confirmed_quantity ?? 10 }}" class="w-16 rounded border-gray-300 text-xs">
                                                <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 text-white font-semibold">Check In</button>
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @empty
                <div class="rounded-xl bg-white border p-8 text-center text-gray-500">No bulk collection routes yet.</div>
            @endforelse
        </div>
    </div>
</x-app-layout>
