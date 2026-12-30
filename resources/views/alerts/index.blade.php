<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-stone-900 tracking-tight">Proximity Alert Watch Zones</h2>
            <p class="text-xs sm:text-sm text-stone-500 mt-0.5">Save up to {{ $maxZones }} zones (0.5–10 km). New listings are batched in 5-minute windows to prevent alert storms.</p>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <form method="POST" action="{{ route('alerts.store') }}" class="lg:col-span-5 sofra-card p-5 sm:p-6 space-y-4">
            @csrf
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-stone-900">Draw Watch Zone</h3>
                <span class="sofra-badge bg-emerald-50 text-emerald-800">{{ $zones->count() }} / {{ $maxZones }} used</span>
            </div>

            <div>
                <label class="block text-xs font-semibold text-stone-600 mb-1">Zone Name</label>
                <input type="text" name="label" placeholder="e.g., Dhanmondi Home" class="sofra-input">
            </div>

            <div>
                <div class="flex justify-between text-xs font-semibold text-stone-600 mb-1">
                    <span>Alert Radius</span>
                    <span class="text-emerald-700 font-mono"><span id="radiusOut">2.0</span> km</span>
                </div>
                <input type="range" id="radiusSlider" name="radius_km" min="0.5" max="10" step="0.5" value="2" class="w-full accent-emerald-700">
            </div>

            <div id="watchZoneMap" class="w-full h-60 rounded-2xl border border-stone-200 overflow-hidden"></div>
            <input type="hidden" id="wzLat" name="center_lat" value="{{ $defaultCenter['lat'] }}">
            <input type="hidden" id="wzLng" name="center_lng" value="{{ $defaultCenter['lng'] }}">

            <button type="submit" @disabled($zones->count() >= $maxZones) class="sofra-btn-primary w-full disabled:opacity-40">Save Watch Zone</button>
        </form>

        <div class="lg:col-span-7 space-y-3">
            @forelse($zones as $z)
                <div class="sofra-card p-5 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-800 font-bold">📍</span>
                        <div>
                            <p class="font-bold text-stone-900">{{ $z->label ?: 'Watch Zone #'.$z->id }}</p>
                            <p class="text-xs text-stone-500 mt-0.5 font-mono">{{ round($z->center_lat, 4) }}, {{ round($z->center_lng, 4) }} · {{ $z->radius_km }} km radius</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('alerts.destroy', $z) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="px-3.5 py-2 rounded-xl border border-red-200 text-red-700 text-xs font-semibold hover:bg-red-50">Remove</button>
                    </form>
                </div>
            @empty
                <div class="sofra-card p-10 text-center">
                    <p class="font-semibold text-stone-700">No watch zones yet</p>
                    <p class="text-xs text-stone-500 mt-1">Click anywhere on the map to set a center point and choose your alert radius.</p>
                </div>
            @endforelse
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const latEl = document.getElementById('wzLat');
            const lngEl = document.getElementById('wzLng');
            const slider = document.getElementById('radiusSlider');
            const out = document.getElementById('radiusOut');
            const c = [parseFloat(latEl.value), parseFloat(lngEl.value)];
            const map = window.L.map('watchZoneMap').setView(c, 12);
            window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(map);

            const circle = window.L.circle(c, { radius: parseFloat(slider.value) * 1000, color: '#047857', fillOpacity: 0.18 }).addTo(map);
            map.on('click', e => {
                latEl.value = e.latlng.lat.toFixed(6);
                lngEl.value = e.latlng.lng.toFixed(6);
                circle.setLatLng(e.latlng);
            });
            slider.addEventListener('input', () => {
                out.textContent = parseFloat(slider.value).toFixed(1);
                circle.setRadius(parseFloat(slider.value) * 1000);
            });
        });
    </script>
</x-app-layout>
