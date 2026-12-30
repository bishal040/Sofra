<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-bold text-gray-900">Notifications & Preferences (F-18)</h2>
            <form method="POST" action="{{ route('notifications.read_all') }}">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-lg border bg-white text-xs font-medium hover:bg-gray-50">Mark All Read</button>
            </form>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 rounded-xl bg-white border divide-y">
            @forelse($notifications as $n)
                <div class="p-4 flex items-start justify-between gap-3 {{ $n->read ? 'opacity-70' : 'bg-emerald-50/40' }}">
                    <div>
                        <p class="font-semibold text-sm text-gray-900">{{ $n->title }}</p>
                        <p class="text-sm text-gray-700 mt-0.5">{{ $n->body }}</p>
                        <p class="text-xs text-gray-400 mt-1">{{ $n->created_at->diffForHumans() }} · {{ $n->delivery_state->label() }}</p>
                    </div>
                    @if(!$n->read)
                        <form method="POST" action="{{ route('notifications.read', $n) }}">
                            @csrf
                            <button type="submit" class="text-xs text-emerald-700 font-semibold hover:underline">Open</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="p-8 text-center text-sm text-gray-500">No notifications yet.</p>
            @endforelse
            <div class="p-4">{{ $notifications->links() }}</div>
        </div>

        <form method="POST" action="{{ route('notifications.preferences') }}" class="rounded-xl bg-white border p-5 space-y-4">
            @csrf
            <h3 class="font-semibold text-gray-900">Channel & Quiet Hours</h3>
            @php $firstPref = $preferences->first(); @endphp
            <div class="grid grid-cols-2 gap-2 text-xs">
                <div>
                    <label class="block text-gray-600">Quiet Start</label>
                    <input type="time" name="quiet_start" value="{{ $firstPref?->quiet_start ? substr($firstPref->quiet_start, 0, 5) : '' }}" class="mt-1 w-full rounded border-gray-300 text-xs">
                </div>
                <div>
                    <label class="block text-gray-600">Quiet End (07:00 digest)</label>
                    <input type="time" name="quiet_end" value="{{ $firstPref?->quiet_end ? substr($firstPref->quiet_end, 0, 5) : '' }}" class="mt-1 w-full rounded border-gray-300 text-xs">
                </div>
            </div>

            <div class="space-y-2 text-xs">
                @foreach($categories as $cat)
                    @php $p = $preferences->get($cat); @endphp
                    <div class="flex items-center justify-between py-1 border-b">
                        <span class="capitalize font-medium">{{ $cat }}</span>
                        <div class="flex gap-3">
                            <label><input type="checkbox" name="categories[{{ $cat }}][email]" value="1" @checked($p ? $p->email_enabled : true)> Email</label>
                            <label><input type="checkbox" name="categories[{{ $cat }}][sms]" value="1" @checked($p ? $p->sms_enabled : false)> SMS</label>
                        </div>
                    </div>
                @endforeach
            </div>

            <button type="submit" class="w-full py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold">Save Preferences</button>
        </form>
    </div>
</x-app-layout>
