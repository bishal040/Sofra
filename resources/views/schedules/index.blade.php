<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-gray-900">Recurring Donation Schedules (F-03)</h2>
        <p class="text-xs text-gray-500">Scheduled listings prompt you to confirm, adjust, or skip; no response within 30 minutes auto-publishes.</p>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <form method="POST" action="{{ route('schedules.store') }}" class="rounded-xl bg-white border p-5 space-y-3">
            @csrf
            <h3 class="font-semibold text-gray-900">New Recurring Template</h3>
            <input type="text" name="title" required placeholder="e.g., Daily Closing Bakery Loaves" class="w-full rounded-lg border-gray-300 text-sm">
            <select name="food_category_id" class="w-full rounded-lg border-gray-300 text-sm">
                @foreach($categories as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
            <div class="grid grid-cols-2 gap-2">
                <input type="number" step="0.5" name="quantity" value="10" required placeholder="Qty" class="rounded-lg border-gray-300 text-sm">
                <input type="text" name="unit" value="servings" required class="rounded-lg border-gray-300 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="text-xs text-gray-500">Auto-post time</label><input type="time" name="auto_post_time" value="20:00" required class="w-full rounded-lg border-gray-300 text-sm"></div>
                <div><label class="text-xs text-gray-500">Safe duration (h)</label><input type="number" step="0.5" name="safe_duration_hours" value="6" required class="w-full rounded-lg border-gray-300 text-sm"></div>
            </div>
            <div>
                <p class="text-xs text-gray-500 mb-1">Recurrence Days</p>
                <div class="flex flex-wrap gap-1.5 text-xs">
                    @foreach([1=>'Mon',2=>'Tue',3=>'Wed',4=>'Thu',5=>'Fri',6=>'Sat',7=>'Sun'] as $dNum => $dLab)
                        <label class="px-2 py-1 rounded border"><input type="checkbox" name="recurrence_days[]" value="{{ $dNum }}" @checked($dNum <= 5)> {{ $dLab }}</label>
                    @endforeach
                </div>
            </div>
            <input type="text" name="address" required placeholder="Pickup address" class="w-full rounded-lg border-gray-300 text-sm">
            <input type="hidden" name="lat" value="{{ $defaultCenter['lat'] }}">
            <input type="hidden" name="lng" value="{{ $defaultCenter['lng'] }}">
            <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="is_cooked" value="1" checked> Cooked food</label>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-emerald-600 text-white font-semibold text-sm">Create Schedule</button>
        </form>

        <div class="lg:col-span-2 space-y-4">
            @forelse($schedules as $s)
                <div class="rounded-xl bg-white border p-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-semibold text-gray-900">{{ $s->template->title }}</h3>
                            <p class="text-xs text-gray-500">{{ $s->template->quantity }} {{ $s->template->unit }} · Posts at {{ $s->auto_post_time }} · Safe {{ $s->safe_duration_hours }}h · Status: <strong>{{ $s->status->label() }}</strong></p>
                        </div>
                        <div class="flex gap-2">
                            <form method="POST" action="{{ route('schedules.toggle', $s) }}">@csrf<button class="px-3 py-1 rounded border text-xs">{{ $s->status->value === 'active' ? 'Pause' : 'Resume' }}</button></form>
                            <form method="POST" action="{{ route('schedules.destroy', $s) }}">@csrf @method('DELETE')<button class="px-3 py-1 rounded border border-red-200 text-red-600 text-xs">Delete</button></form>
                        </div>
                    </div>

                    @if($s->occurrences->isNotEmpty())
                        <div class="mt-3 pt-3 border-t space-y-2">
                            @foreach($s->occurrences as $occ)
                                <div class="flex flex-wrap items-center justify-between text-xs bg-gray-50 p-2.5 rounded">
                                    <span>{{ $occ->scheduled_at->format('M d, H:i') }} — <strong>{{ $occ->status->label() }}</strong></span>
                                    @if($occ->status->value === 'awaiting_response')
                                        <div class="flex gap-2">
                                            <form method="POST" action="{{ route('schedules.respond', $occ) }}">@csrf<input type="hidden" name="action" value="confirm"><button class="px-2 py-1 rounded bg-emerald-600 text-white">Confirm</button></form>
                                            <form method="POST" action="{{ route('schedules.respond', $occ) }}">@csrf<input type="hidden" name="action" value="skip"><button class="px-2 py-1 rounded bg-gray-300">Skip</button></form>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="rounded-xl bg-white border p-8 text-center text-gray-500">No recurring schedules yet.</div>
            @endforelse
        </div>
    </div>
</x-app-layout>
