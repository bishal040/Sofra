<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="sofra-live-dot"></span>
                    <h1 class="font-bold text-2xl sm:text-3xl leading-tight text-tgtg-ink">লাইভ খাদ্য ম্যাপ</h1>
                </div>
                <p class="text-[15px] text-gray-600 mt-0.5">আশেপাশের বিনামূল্যের উদ্বৃত্ত খাবার · পারিবারিক ঠিকানায় ~২০০ মি. গোপনীয়তা সুরক্ষিত</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span id="mapLiveCount" class="ui-badge-green">লোড হচ্ছে…</span>
                <button id="nearMeBtn" type="button" class="ui-btn-primary min-h-[40px] px-4 py-1.5 text-[15px]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2v3m0 14v3m10-10h-3M5 12H2m15.364-5.364l-2.121 2.121M8.757 15.243l-2.121 2.121m10.728 0l-2.121-2.121M8.757 8.757L6.636 6.636M12 8a4 4 0 100 8 4 4 0 000-8z"/></svg>
                    <span>আমার কাছাকাছি</span>
                </button>
            </div>
        </div>
    </x-slot>

    <!-- ইন্টারেক্টিভ ফিল্টার বার -->
    <div class="mb-3 flex flex-col lg:flex-row lg:items-center justify-between gap-2">
        <div id="mapCategoryPills" class="flex items-center gap-2 overflow-x-auto pb-1 -mx-1 px-1">
            <button type="button" data-cat="" class="ui-pill-filter-active shrink-0">সব খাবার</button>
            @foreach($categories as $c)
                <button type="button" data-cat="{{ $c->id }}" class="ui-pill-filter shrink-0">{{ $c->name }}</button>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <label class="ui-pill-filter select-none">
                <input type="checkbox" id="mapDeliveryFilter" class="w-4 h-4 rounded border-gray-300 text-tgtg-teal focus:ring-tgtg-teal">
                <span>স্বেচ্ছাসেবক ডেলিভারি</span>
            </label>
            <label class="ui-pill-filter select-none">
                <input type="checkbox" id="mapUrgentFilter" class="w-4 h-4 rounded border-gray-300 text-tgtg-coral focus:ring-tgtg-coral">
                <span>জরুরি (&lt;৬০ মি.)</span>
            </label>
        </div>
    </div>

    <!-- রেসপন্সিভ ম্যাপ ও লাইভ তালিকা -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-stretch">
        <div class="lg:col-span-8 ui-card p-1 relative overflow-hidden">
            <div id="sofraMap" class="w-full h-[400px] sm:h-[480px] lg:h-[600px] rounded-xl overflow-hidden"></div>

            <div class="hidden sm:flex items-center gap-4 absolute bottom-4 left-4 z-[400] px-3.5 py-2 rounded-control bg-white/95 backdrop-blur-sm text-gray-800 text-sm font-semibold border border-gray-200 shadow-sm">
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full bg-tgtg-teal"></span>
                    তাজা খাবার
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3 h-3 rounded-full bg-tgtg-coral"></span>
                    জরুরি (&lt;৬০ মি.)
                </span>
            </div>
        </div>

        <div class="lg:col-span-4 flex flex-col">
            <div id="mapSidePanel" class="ui-card flex-1 flex flex-col overflow-hidden lg:h-[608px]">
                <div id="mapPanelHeader" class="px-3.5 py-2.5 bg-tgtg-cream border-b border-gray-200 flex items-center justify-between gap-2">
                    <h2 class="font-bold text-lg text-tgtg-ink">ম্যাপে উপলব্ধ খাবার</h2>
                    <span class="text-sm text-gray-500 font-medium">ট্যাপ করে দেখুন</span>
                </div>

                <div id="mapDetailPanel" class="flex-1 overflow-y-auto p-3 space-y-2">
                    <div class="py-10 text-center text-gray-500 text-base">
                        তাজা খাবারের তালিকা লোড হচ্ছে…
                    </div>
                </div>

                <div class="px-3.5 py-2.5 bg-tgtg-cream border-t border-gray-200 flex items-center justify-between text-xs sm:text-sm text-gray-600">
                    <span>রেস্তোরাঁ: সঠিক ঠিকানা</span>
                    <span>পরিবার: ~২০০ মি. গোপনীয়তা</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            let mapBooted = false;
            const bn = (v) => (window.toBn ? window.toBn(v) : String(v));

            const bootSofraMap = () => {
                if (mapBooted || !window.L) return;
                const mapEl = document.getElementById('sofraMap');
                if (!mapEl) return;
                mapBooted = true;

                const center = [{{ $defaultCenter['lat'] }}, {{ $defaultCenter['lng'] }}];
                const map = window.L.map('sofraMap', { zoomControl: true }).setView(center, 12);

                window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap'
                }).addTo(map);

                const cluster = typeof window.L.markerClusterGroup === 'function'
                    ? window.L.markerClusterGroup({
                        showCoverageOnHover: false,
                        maxClusterRadius: 46,
                    })
                    : window.L.layerGroup();
                map.addLayer(cluster);

                setTimeout(() => map.invalidateSize(), 150);

                const panel = document.getElementById('mapDetailPanel');
                const panelHeader = document.getElementById('mapPanelHeader');
                const liveCountBadge = document.getElementById('mapLiveCount');
                const deliveryCheck = document.getElementById('mapDeliveryFilter');
                const urgentCheck = document.getElementById('mapUrgentFilter');
                const pillButtons = document.querySelectorAll('#mapCategoryPills button');

                let selectedCategory = '';
                let currentFeatures = [];
                let markerById = new Map();
                let activeMarkerId = null;
                let userMarker = null;

                const escapeHtml = (str) => String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');

                const createPinIcon = (p, isActive = false) => {
                    const urgent = Number(p.remaining_minutes) <= 60;
                    const qty = escapeHtml(bn(p.quantity ?? '•'));
                    return window.L.divIcon({
                        className: 'sofra-map-pin-wrap',
                        html: `<div class="sofra-map-pin ${urgent ? 'is-urgent' : ''} ${isActive ? 'is-active' : ''}">
                            <span class="sofra-map-pin-pulse"></span>
                            <span>${qty}</span>
                        </div>`,
                        iconSize: [36, 36],
                        iconAnchor: [18, 18],
                    });
                };

                const highlightPin = (id) => {
                    if (activeMarkerId && markerById.has(activeMarkerId)) {
                        const prev = markerById.get(activeMarkerId);
                        prev.marker.setIcon(createPinIcon(prev.feature.properties, false));
                    }
                    activeMarkerId = id;
                    if (id && markerById.has(id)) {
                        const curr = markerById.get(id);
                        curr.marker.setIcon(createPinIcon(curr.feature.properties, true));
                    }
                };

                const renderDetail = (feature) => {
                    const p = feature.properties;
                    const [lng, lat] = feature.geometry.coordinates;
                    const mins = Math.max(0, Number(p.remaining_minutes) || 0);
                    const pct = Math.min(100, Math.max(12, Math.round((mins / 240) * 100)));

                    highlightPin(p.id);
                    map.flyTo([lat, lng], Math.max(map.getZoom(), 15), { duration: 0.85, easeLinearity: 0.25 });

                    panelHeader.innerHTML = `
                        <button type="button" id="mapBackToList" class="inline-flex items-center gap-1.5 text-[15px] font-bold text-tgtg-teal hover:underline">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                            <span>সব খাবার (${bn(currentFeatures.length)})</span>
                        </button>
                        <span class="text-sm font-bold text-tgtg-coral">${bn(mins)} মি. বাকি</span>
                    `;

                    panel.innerHTML = `
                        <div class="sofra-enter space-y-3.5 p-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="ui-badge-green">${escapeHtml(p.category || 'খাবার')}</span>
                                ${p.delivery_welcome ? '<span class="ui-badge-blue">স্বেচ্ছাসেবক ডেলিভারি</span>' : ''}
                                ${p.caution ? '<span class="ui-badge-amber">সতর্কতা প্রযোজ্য</span>' : ''}
                            </div>

                            <h3 class="font-bold text-2xl leading-snug text-tgtg-ink">${escapeHtml(p.title)}</h3>

                            <div class="sofra-route-rail">
                                <div class="sofra-route-rail-fill" style="width: ${pct}%"></div>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div class="rounded-control bg-tgtg-cream border border-gray-200 p-3">
                                    <span class="text-sm text-gray-500 block">উপলব্ধ পরিমাণ</span>
                                    <strong class="font-bold text-xl text-tgtg-teal">${escapeHtml(bn(p.quantity))} ${escapeHtml(p.unit)}</strong>
                                </div>
                                <div class="rounded-control bg-tgtg-cream border border-gray-200 p-3">
                                    <span class="text-sm text-gray-500 block">সময় বাকি</span>
                                    <strong class="font-bold text-xl text-tgtg-coral">${bn(mins)} মিনিট</strong>
                                </div>
                            </div>

                            <div class="rounded-control bg-tgtg-cream border border-gray-200 p-3 space-y-1 text-[15px]">
                                <p><strong class="text-tgtg-ink">খাদ্যদাতা:</strong> <span class="text-gray-700">${escapeHtml(p.donor_name || 'সদস্য')}</span></p>
                                <p><strong class="text-tgtg-ink">অবস্থান:</strong> <span class="text-gray-700">${p.is_approximate ? 'আশেপাশের আনুমানিক এলাকা (নিশ্চিত হলে সঠিক ঠিকানা দেখাবে)' : escapeHtml(p.address_display)}</span></p>
                            </div>

                            <a href="${escapeHtml(p.url)}" class="ui-btn-primary w-full text-center">
                                বিস্তারিত দেখুন ও সংগ্রহ করুন →
                            </a>
                        </div>
                    `;

                    document.getElementById('mapBackToList')?.addEventListener('click', () => {
                        highlightPin(null);
                        renderList(currentFeatures);
                    });
                };

                const renderList = (features) => {
                    panelHeader.innerHTML = `
                        <h2 class="font-bold text-lg text-tgtg-ink">ম্যাপে উপলব্ধ খাবার</h2>
                        <span class="text-sm text-gray-500 font-medium">ট্যাপ করে দেখুন</span>
                    `;

                    if (!features.length) {
                        panel.innerHTML = `
                            <div class="py-10 px-4 text-center space-y-1.5">
                                <p class="font-bold text-xl text-tgtg-ink">এই ফিল্টারে কোনো খাবার পাওয়া যায়নি</p>
                                <p class="text-base text-gray-500">"সব খাবার" বেছে নিন অথবা ফিল্টার পরিবর্তন করুন।</p>
                            </div>
                        `;
                        return;
                    }

                    panel.innerHTML = features.map((f, idx) => {
                        const p = f.properties;
                        const mins = Math.max(0, Number(p.remaining_minutes) || 0);
                        const urgent = mins <= 60;
                        const pct = Math.min(100, Math.max(12, Math.round((mins / 240) * 100)));
                        return `
                            <button type="button" data-feature-idx="${idx}"
                                    class="w-full text-left p-3 rounded-card border border-gray-200 bg-white hover:border-tgtg-teal hover:bg-emerald-50/40 hover:-translate-y-0.5 transition-[border-color,background-color,transform] duration-200 space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-bold text-tgtg-teal">${escapeHtml(p.category || 'খাবার')}</span>
                                    <span class="text-sm font-bold ${urgent ? 'text-tgtg-coral' : 'text-gray-600'}">${bn(mins)} মি. বাকি</span>
                                </div>
                                <p class="font-bold text-lg text-tgtg-ink leading-snug">${escapeHtml(p.title)}</p>
                                <div class="flex items-center justify-between text-sm text-gray-600">
                                    <span class="font-semibold text-tgtg-ink">${escapeHtml(bn(p.quantity))} ${escapeHtml(p.unit)}</span>
                                    <span class="truncate max-w-[160px]">${escapeHtml(p.donor_name || 'প্রতিবেশী')}</span>
                                </div>
                                <div class="sofra-route-rail">
                                    <div class="sofra-route-rail-fill" style="width: ${pct}%"></div>
                                </div>
                            </button>
                        `;
                    }).join('');

                    panel.querySelectorAll('[data-feature-idx]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            const f = features[Number(btn.dataset.featureIdx)];
                            if (f) renderDetail(f);
                        });
                    });
                };

                const loadPins = () => {
                    const deliv = deliveryCheck.checked ? '1' : '';
                    const urgentOnly = urgentCheck.checked;
                    const url = new URL('{{ route('map.geojson') }}', window.location.origin);
                    if (selectedCategory) url.searchParams.set('category_id', selectedCategory);
                    if (deliv) url.searchParams.set('delivery_welcome', '1');

                    fetch(url)
                        .then(r => r.json())
                        .then(geo => {
                            let features = geo.features || [];
                            if (urgentOnly) {
                                features = features.filter(f => Number(f.properties.remaining_minutes) <= 60);
                            }
                            currentFeatures = features;
                            cluster.clearLayers();
                            markerById.clear();
                            activeMarkerId = null;

                            liveCountBadge.textContent = `${bn(features.length)}টি লাইভ খাবার`;

                            const bounds = [];
                            features.forEach(f => {
                                const [lng, lat] = f.geometry.coordinates;
                                const p = f.properties;
                                const marker = window.L.marker([lat, lng], { icon: createPinIcon(p, false) });
                                marker.on('click', () => renderDetail(f));
                                cluster.addLayer(marker);
                                markerById.set(p.id, { marker, feature: f });
                                bounds.push([lat, lng]);
                            });

                            if (bounds.length > 0) {
                                map.fitBounds(bounds, { padding: [40, 40], maxZoom: 14 });
                            }

                            renderList(features);
                        })
                        .catch(() => {
                            liveCountBadge.textContent = 'সংযোগ বিচ্ছিন্ন';
                        });
                };

                pillButtons.forEach((btn) => {
                    btn.addEventListener('click', () => {
                        selectedCategory = btn.dataset.cat || '';
                        pillButtons.forEach((b) => {
                            b.className = b === btn ? 'ui-pill-filter-active shrink-0' : 'ui-pill-filter shrink-0';
                        });
                        loadPins();
                    });
                });

                deliveryCheck.addEventListener('change', loadPins);
                urgentCheck.addEventListener('change', loadPins);

                document.getElementById('nearMeBtn').addEventListener('click', () => {
                    if (!navigator.geolocation) return;
                    navigator.geolocation.getCurrentPosition(pos => {
                        const coords = [pos.coords.latitude, pos.coords.longitude];
                        map.flyTo(coords, 14, { duration: 0.9 });
                        if (userMarker) map.removeLayer(userMarker);
                        userMarker = window.L.circleMarker(coords, {
                            radius: 9,
                            color: '#FFFFFF',
                            weight: 3,
                            fillColor: '#C84B31',
                            fillOpacity: 1,
                        }).addTo(map).bindPopup('আপনার বর্তমান অবস্থান').openPopup();
                    });
                });

                loadPins();
            };

            window.addEventListener('sofra:ready', bootSofraMap);
            document.addEventListener('DOMContentLoaded', bootSofraMap);
            if (window.L) bootSofraMap();
        })();
    </script>
</x-app-layout>
