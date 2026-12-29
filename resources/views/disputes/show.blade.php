<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-bold text-gray-900">Dispute #{{ $dispute->id }}</h2></x-slot>

    <div class="rounded-xl bg-white border p-6 space-y-4 max-w-3xl">
        <div class="flex justify-between text-sm">
            <span><strong>Reporter:</strong> {{ $dispute->reporter->name }}</span>
            <span><strong>Respondent:</strong> {{ $dispute->respondent->name }}</span>
            <span class="px-2 py-0.5 rounded bg-gray-100">{{ $dispute->status->label() }}</span>
        </div>
        <p class="text-sm"><strong>Reason:</strong> {{ $dispute->reason_category }}</p>
        <p class="text-gray-700">{{ $dispute->description }}</p>

        @if($dispute->evidence->isNotEmpty())
            <div class="grid grid-cols-3 gap-3">
                @foreach($dispute->evidence as $ev)
                    <img src="{{ asset('storage/'.$ev->file_path) }}" alt="Evidence" class="rounded-lg border h-32 w-full object-cover">
                @endforeach
            </div>
        @endif

        @if($dispute->resolution)
            <div class="p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-sm">
                <p><strong>Ruling:</strong> {{ $dispute->resolution->label() }} · <strong>Consequence:</strong> {{ $dispute->consequence?->label() }}</p>
                <p class="mt-1">{{ $dispute->resolution_note }}</p>
            </div>
        @endif
    </div>
</x-app-layout>
