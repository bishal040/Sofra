<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-bold text-gray-900">My NGO Bulk Collection Stops (F-14)</h2>
            <form method="POST" action="{{ route('ngo.donor.opt_in') }}" class="flex items-center gap-2 text-xs">
                @csrf
                <label class="inline-flex items-center gap-1.5">
                    <input type="checkbox" name="ngo_opt_in" value="1" @checked(auth()->user()->ngo_opt_in) class="rounded text-emerald-600">
                    <span>Opted in to NGO recurring routes</span>
                </label>
                <button type="submit" class="px-3 py-1.5 rounded bg-emerald-600 text-white font-semibold">Save</button>
            </form>
        </div>
    </x-slot>

    <div class="space-y-4">
        @forelse($stops as $stop)
            <div class="rounded-xl bg-white border p-5 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="font-semibold text-gray-900">{{ $stop->occurrence->schedule->ngo->organization_name ?? 'NGO Route' }} — {{ $stop->occurrence->schedule->name }}</p>
                    <p class="text-xs text-gray-500">Scheduled: {{ $stop->occurrence->scheduled_at->format('M d, Y H:i') }} · Status: <strong>{{ $stop->status->label() }}</strong></p>
                    @if($stop->verificationCode)
                        <p class="text-xs mt-1">Stop verification code: <span class="font-mono font-bold text-emerald-800">{{ $stop->verificationCode->code }}</span></p>
                    @endif
                </div>
                @if($stop->status->value === 'awaiting_confirmation')
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route('ngo.donor.confirm', $stop) }}" class="flex items-center gap-2">
                            @csrf
                            <input type="hidden" name="action" value="confirm">
                            <input type="number" step="0.5" name="confirmed_quantity" value="15" required class="w-20 rounded border-gray-300 text-xs">
                            <button type="submit" class="px-3 py-1.5 rounded bg-emerald-600 text-white text-xs font-semibold">Confirm</button>
                        </form>
                        <form method="POST" action="{{ route('ngo.donor.confirm', $stop) }}">
                            @csrf
                            <input type="hidden" name="action" value="decline">
                            <button type="submit" class="px-3 py-1.5 rounded bg-gray-200 text-xs">Decline</button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <div class="rounded-xl bg-white border p-8 text-center text-gray-500">No scheduled NGO pickup stops.</div>
        @endforelse
    </div>
</x-app-layout>
