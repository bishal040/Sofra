<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="font-display font-black uppercase tracking-normal text-2xl sm:text-3xl leading-tight text-tgtg-teal">নিকটবর্তী সতর্কতা অঞ্চল</h1>
            <p class="text-sm text-tgtg-muted">সর্বোচ্চ {{ $maxZones }}টি অঞ্চল সংরক্ষণ করুন (০.৫–১০ কিমি)। নতুন খাবারের সতর্কতা প্রতি ৫ মিনিট পর পর একত্রে পাঠানো হয়।</p>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <form method="POST" action="{{ route('alerts.store') }}" class="lg:col-span-5 ui-card ui-card-body space-y-4 self-start">
            @csrf
            <div class="flex items-center justify-between">
                <h2 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">সতর্কতা অঞ্চল যোগ করুন</h2>
                <span class="ui-badge-green">{{ $zones->count() }} / {{ $maxZones }} সক্রিয়</span>
            </div>

            <div>
                <label class="ui-label">অঞ্চলের নাম</label>
                <input type="text" name="label" placeholder="যেমন: ধানমন্ডি বাসা" class="ui-input">
            </div>

            <div>
                <div class="flex justify-between text-sm font-semibold text-tgtg-ink mb-1.5">
                    <span>সতর্কতার ব্যাসার্ধ</span>
                    <span class="font-mono text-tgtg-teal"><span id="radiusOut">2.0</span> কিমি</span>
                </div>
                <input type="range" id="radiusSlider" name="radius_km" min="0.5" max="10" step="0.5" value="2" class="w-full accent-tgtg-teal">
            </div>

            <div id="watchZoneMap" class="w-full h-60 rounded-lg border border-[#e3e8e8] overflow-hidden"></div>
            <input type="hidden" id="wzLat" name="center_lat" value="{{ $defaultCenter['lat'] }}">
            <input type="hidden" id="wzLng" name="center_lng" value="{{ $defaultCenter['lng'] }}">

            <button type="submit" @disabled($zones->count() >= $maxZones) class="ui-btn-primary w-full">সতর্কতা অঞ্চল সংরক্ষণ করুন</button>
        </form>

        <div class="lg:col-span-7 space-y-3">
            @forelse($zones as $z)
                <div class="ui-card ui-card-body flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">{{ $z->label ?: 'সতর্কতা অঞ্চল #'.$z->id }}</h3>
                        <p class="text-sm text-tgtg-muted font-mono mt-0.5">{{ round($z->center_lat, 4) }}, {{ round($z->center_lng, 4) }} · {{ $z->radius_km }} কিমি ব্যাসার্ধ</p>
                    </div>
                    <form method="POST" action="{{ route('alerts.destroy', $z) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="ui-btn-sm border border-red-200 bg-tgtg-coral-soft text-red-700 hover:bg-red-100">মুছে ফেলুন</button>
                    </form>
                </div>
            @empty
                <div class="ui-card p-10 text-center">
                    <h3 class="font-display font-extrabold uppercase tracking-normal text-xl leading-tight text-tgtg-teal">কোনো সতর্কতা অঞ্চল সংরক্ষিত নেই</h3>
                    <p class="text-base text-tgtg-muted mt-1">মানচিত্রে ক্লিক করে কেন্দ্রবিন্দু নির্বাচন করুন এবং আপনার সতর্কতার ব্যাসার্ধ নির্ধারণ করুন।</p>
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

            const circle = window.L.circle(c, { radius: parseFloat(slider.value) * 1000, color: '#00615f', fillOpacity: 0.16 }).addTo(map);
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
