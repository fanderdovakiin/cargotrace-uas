@extends('layouts.app')

@section('title', $shipment->tracking_number)
@section('breadcrumb', 'Operasional / Shipment / Detail')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endpush

@section('content')
    @php $canManage = auth()->user()->canManage(); @endphp

    {{-- Header ringkas --}}
    <div class="card mb-4 p-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-mono text-[20px] font-bold tracking-tight text-ink-900">{{ $shipment->tracking_number }}</h2>
                    @include('partials.status-chip', ['status' => $shipment->status])
                    @if ($shipment->isLate())
                        <span class="chip-amber">{{ $shipment->lateLabel() }}</span>
                    @endif
                </div>
                <p class="mt-1 text-[13px] text-ink-500">{{ $shipment->item_description }}</p>
                <p class="mt-0.5 text-[11.5px] text-slate-400">
                    {{ $shipment->serviceLabel() }} · {{ $shipment->weight_kg }} kg · {{ $shipment->quantity }} koli
                    @if ($shipment->customer) · Customer: {{ $shipment->customer->company ?? $shipment->customer->name }} @endif
                </p>
            </div>
            <div class="flex gap-2">
                @if ($canManage)
                    <a href="{{ route('shipments.edit', $shipment) }}" class="btn-ghost">Edit</a>
                    @if (auth()->user()->isAdmin())
                        <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" data-confirm="Hapus pengiriman {{ $shipment->tracking_number }} beserta seluruh riwayat trackingnya?" data-dismissable>
                            @csrf @method('DELETE')
                            <button class="btn-danger">Hapus</button>
                        </form>
                    @endif
                @endif
                <a href="{{ route('shipments.index') }}" class="btn-ghost">Kembali</a>
            </div>
        </div>

        {{-- Rute + progress --}}
        <div class="mt-6 grid gap-5 md:grid-cols-[1fr_auto_1fr] md:items-center">
            <div>
                <p class="text-[10.5px] font-semibold tracking-wide text-slate-400">ASAL</p>
                <p class="text-[15px] font-bold text-ink-900">{{ $shipment->origin?->city }}</p>
                <p class="text-[11.5px] text-slate-500">{{ $shipment->origin?->province }} · {{ $shipment->origin?->code }}</p>
            </div>
            <div class="min-w-[180px] flex-1">
                <div class="mb-1 flex items-center justify-between text-[10.5px] font-medium text-slate-400">
                    <span>{{ $shipment->origin?->code }}</span>
                    <span>{{ $shipment->currentLocation?->city ?? '—' }}</span>
                    <span>{{ $shipment->destination?->code }}</span>
                </div>
                <div class="relative h-1.5 overflow-hidden rounded-full bg-slate-100">
                    <div class="absolute inset-y-0 left-0 rounded-full bg-brand-500" style="width: {{ $shipment->progressPercent() }}%"></div>
                    <span class="absolute top-1/2 size-3 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-brand-600 shadow" style="left: {{ max(min($shipment->progressPercent(), 98), 2) }}%"></span>
                </div>
                <p class="mt-1.5 text-center text-[11px] text-slate-500">{{ $shipment->progressPercent() }}% perjalanan</p>
            </div>
            <div class="md:text-right">
                <p class="text-[10.5px] font-semibold tracking-wide text-slate-400">TUJUAN</p>
                <p class="text-[15px] font-bold text-ink-900">{{ $shipment->destination?->city }}</p>
                <p class="text-[11.5px] text-slate-500">{{ $shipment->destination?->province }} · {{ $shipment->destination?->code }}</p>
            </div>
        </div>

        {{-- ETA strip --}}
        <div class="mt-5 grid gap-px overflow-hidden rounded-md border border-line bg-line sm:grid-cols-4">
            <div class="bg-white px-4 py-2.5">
                <p class="text-[10.5px] font-medium text-slate-400">Dijemput</p>
                <p class="text-[12.5px] font-semibold text-ink-800">{{ $shipment->picked_up_at?->translatedFormat('d M Y, H:i') ?? '—' }}</p>
            </div>
            <div class="bg-white px-4 py-2.5">
                <p class="text-[10.5px] font-medium text-slate-400">Estimasi tiba</p>
                <p class="text-[12.5px] font-semibold text-ink-800">{{ $shipment->estimated_delivery_at?->translatedFormat('d M Y, H:i') ?? '—' }}</p>
            </div>
            <div class="bg-white px-4 py-2.5">
                <p class="text-[10.5px] font-medium text-slate-400">Terkirim</p>
                <p class="text-[12.5px] font-semibold text-ink-800">{{ $shipment->delivered_at?->translatedFormat('d M Y, H:i') ?? '—' }}</p>
            </div>
            <div class="bg-white px-4 py-2.5">
                <p class="text-[10.5px] font-medium text-slate-400">Status ETA</p>
                <p class="text-[12.5px] font-semibold {{ $shipment->isLate() ? 'text-amber-600' : 'text-emerald-600' }}">{{ $shipment->etaHuman() }}</p>
            </div>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-5">
        {{-- Kolom kiri: peta + timeline --}}
        <div class="space-y-4 lg:col-span-3">
            <section class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-line px-5 py-3">
                    <h3 class="text-[13px] font-bold text-ink-900">Peta perjalanan</h3>
                    <span class="text-[11px] text-slate-400">{{ count($shipment->routePoints()) }} titik</span>
                </div>
                <div id="route-map" class="h-[300px] w-full"></div>
            </section>

            {{-- Weather Widget --}}
            <section class="card overflow-hidden" id="weather-widget">
                <div class="flex items-center justify-between border-b border-line px-5 py-3">
                    <h3 class="text-[13px] font-bold text-ink-900">Kondisi Cuaca</h3>
                    <span class="text-[11px] text-slate-400" id="weather-location">—</span>
                </div>
                <div id="weather-content" class="p-5">
                    <div class="flex items-center justify-center py-8">
                        <div class="text-center">
                            <div class="inline-block h-8 w-8 animate-spin rounded-full border-4 border-brand-200 border-t-brand-600"></div>
                            <p class="mt-2 text-[12px] text-slate-500">Memuat data cuaca...</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="flex items-center justify-between border-b border-line px-5 py-3">
                    <h3 class="text-[13px] font-bold text-ink-900">Riwayat perjalanan</h3>
                    <span class="chip-slate">{{ $shipment->trackingEvents->count() }} event</span>
                </div>

                <ol class="relative px-5 py-4">
                    @forelse ($shipment->trackingEvents as $event)
                        <li class="relative flex gap-3 pb-5 last:pb-0">
                            @unless ($loop->last)
                                <span class="absolute top-5 bottom-0 left-[7px] w-px bg-line"></span>
                            @endunless
                            <span class="relative mt-1 size-[15px] shrink-0 rounded-full border-2 border-white ring-2 {{ $loop->first ? 'bg-brand-600 ring-brand-200' : 'bg-slate-300 ring-slate-100' }}"></span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-[12.5px] font-semibold text-ink-900">{{ $event->statusLabel() }}</p>
                                    @if ($loop->first)
                                        <span class="chip-blue">Terbaru</span>
                                    @endif
                                    <span class="text-[11px] text-slate-400">{{ $event->occurred_at?->translatedFormat('d M Y, H:i') }}</span>
                                </div>
                                <p class="mt-0.5 text-[12.5px] text-ink-600">{{ $event->description }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-400">
                                    {{ $event->location?->city ?? 'Lokasi tidak dicatat' }}
                                    @if ($event->creator) · oleh {{ $event->creator->name }} @endif
                                </p>
                            </div>
                        </li>
                    @empty
                        <li class="py-6 text-center text-[12.5px] text-slate-400">Belum ada event tracking.</li>
                    @endforelse
                </ol>
            </section>
        </div>

        {{-- Kolom kanan: aksi --}}
        <div class="space-y-4 lg:col-span-2">
            @if ($canManage)
                <section class="card">
                    <h3 class="border-b border-line px-5 py-3 text-[13px] font-bold text-ink-900">Tambah event tracking</h3>
                    <form method="POST" action="{{ route('tracking.store', $shipment) }}" class="space-y-3 p-5">
                        @csrf
                        <div>
                            <label class="label" for="t_status">Status baru</label>
                            <select id="t_status" name="status" required class="field">
                                @foreach (\App\Models\Shipment::STATUSES as $key => $label)
                                    <option value="{{ $key }}" @selected($shipment->status === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label" for="t_location">Lokasi</label>
                            <select id="t_location" name="location_id" class="field">
                                @foreach ($locations as $location)
                                    <option value="{{ $location->id }}" @selected($shipment->current_location_id === $location->id)>{{ $location->city }} ({{ $location->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label" for="t_desc">Keterangan</label>
                            <input id="t_desc" name="description" required maxlength="255" class="field" placeholder="Contoh: Paket tiba di hub Semarang">
                        </div>
                        <div>
                            <label class="label" for="t_time">Waktu kejadian</label>
                            <input id="t_time" name="occurred_at" type="datetime-local" required value="{{ now()->format('Y-m-d\TH:i') }}" max="{{ now()->format('Y-m-d\TH:i') }}" class="field">
                        </div>
                        <button class="btn-primary w-full">Simpan event</button>
                    </form>
                </section>
            @endif

            {{-- Exception --}}
            <section class="card">
                <div class="flex items-center justify-between border-b border-line px-5 py-3">
                    <h3 class="text-[13px] font-bold text-ink-900">Exception</h3>
                    <span class="{{ $shipment->openExceptions->count() ? 'chip-red' : 'chip-slate' }}">{{ $shipment->openExceptions->count() }} aktif</span>
                </div>

                @if ($shipment->exceptions->isNotEmpty())
                    <ul class="divide-y divide-line">
                        @foreach ($shipment->exceptions->sortByDesc('reported_at') as $exception)
                            <li class="px-5 py-3">
                                <div class="flex items-start gap-2">
                                    <span class="{{ $exception->severity === 'high' ? 'chip-red' : ($exception->severity === 'medium' ? 'chip-amber' : 'chip-slate') }}">{{ $exception->severityLabel() }}</span>
                                    <p class="min-w-0 flex-1 text-[12.5px] font-semibold text-ink-800">{{ $exception->title }}</p>
                                    <span class="{{ $exception->status === 'resolved' ? 'chip-green' : 'chip-amber' }}">{{ $exception->statusLabel() }}</span>
                                </div>
                                <p class="mt-1 text-[11.5px] text-ink-500">{{ $exception->typeLabel() }} · {{ $exception->reported_at?->translatedFormat('d M Y') }}</p>
                                @if ($exception->resolution_notes)
                                    <p class="mt-1 rounded bg-slate-50 px-2 py-1.5 text-[11.5px] text-slate-600">{{ $exception->resolution_notes }}</p>
                                @endif

                                @if ($canManage && $exception->isOpen())
                                    <form method="POST" action="{{ route('exceptions.update', $exception) }}" class="mt-2 flex gap-1.5">
                                        @csrf @method('PATCH')
                                        <input name="resolution_notes" placeholder="Catatan penyelesaian" class="field py-1 text-[11.5px]">
                                        <select name="status" class="field w-auto py-1 text-[11.5px]">
                                            <option value="in_progress">Ditangani</option>
                                            <option value="resolved">Selesai</option>
                                        </select>
                                        <button class="btn-ghost px-2 py-1 text-[11.5px]">Simpan</button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($canManage)
                    <details class="border-t border-line" {{ $shipment->exceptions->isEmpty() ? 'open' : '' }}>
                        <summary class="cursor-pointer px-5 py-2.5 text-[12px] font-semibold text-brand-600 hover:bg-slate-50">Catat exception baru</summary>
                        <form method="POST" action="{{ route('exceptions.store', $shipment) }}" class="space-y-3 border-t border-line p-5">
                            @csrf
                            <div class="grid gap-2 sm:grid-cols-2">
                                <div>
                                    <label class="label" for="e_type">Jenis</label>
                                    <select id="e_type" name="type" required class="field">
                                        @foreach (\App\Models\ShipmentException::TYPES as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="label" for="e_sev">Tingkat</label>
                                    <select id="e_sev" name="severity" required class="field">
                                        @foreach (\App\Models\ShipmentException::SEVERITIES as $key => $label)
                                            <option value="{{ $key }}" @selected($key === 'medium')>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="label" for="e_title">Judul kendala</label>
                                <input id="e_title" name="title" required maxlength="150" class="field" placeholder="Contoh: Cuaca buruk di jalur pelayaran">
                            </div>
                            <div>
                                <label class="label" for="e_desc">Deskripsi</label>
                                <textarea id="e_desc" name="description" rows="2" class="field" placeholder="Detail dampak terhadap pengiriman"></textarea>
                            </div>
                            <div>
                                <label class="label" for="e_eta">Perpanjang ETA (jam)</label>
                                <input id="e_eta" name="extend_eta_hours" type="number" min="0" max="240" value="0" class="field">
                                <p class="mt-1 text-[11px] text-slate-400">Isi &gt; 0 untuk mundurkan ETA sekaligus menandai shipment terlambat.</p>
                            </div>
                            <button class="btn-primary w-full">Simpan exception</button>
                        </form>
                    </details>
                @endif
            </section>

            {{-- Shipment Items Section --}}
            @include('shipments._items')
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const points = @json($shipment->routePoints());

        if (points.length) {
            const map = L.map('route-map', { scrollWheelZoom: false });
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '© OpenStreetMap',
            }).addTo(map);

            const colors = { origin: '#1b4ddb', event: '#64748b', destination: '#0b8a5c' };
            const latlngs = points.map((p) => [p.lat, p.lng]);

            L.polyline(latlngs, { color: '#2f66ef', weight: 2.5, opacity: 0.55, dashArray: '6 6' }).addTo(map);

            points.forEach((p) => {
                const radius = p.kind === 'event' ? 5 : 7;
                L.circleMarker([p.lat, p.lng], {
                    radius,
                    color: '#fff',
                    weight: 2,
                    fillColor: colors[p.kind] || '#64748b',
                    fillOpacity: 1,
                }).addTo(map).bindPopup(`<strong>${p.label}</strong>` + (p.time ? `<br><span style="color:#64748b">${p.time}</span>` : ''));
            });

            const last = latlngs[latlngs.length - 1];
            map.fitBounds(L.latLngBounds(latlngs).pad(0.25));
            map.setView(last, Math.max(map.getZoom(), 5));
        }

        // Weather widget
        const weatherUrl = '{{ route("shipments.weather", $shipment) }}';
        const weatherContent = document.getElementById('weather-content');
        const weatherLocation = document.getElementById('weather-location');

        fetch(weatherUrl)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    weatherLocation.textContent = data.location.name;
                    renderWeather(data.data, data.location);
                } else {
                    renderWeatherError(data.message);
                }
            })
            .catch(error => {
                console.error('Weather fetch error:', error);
                renderWeatherError('Tidak dapat memuat data cuaca');
            });

        function renderWeather(weather, location) {
            const temp = Math.round(weather.temperature);
            const feelsLike = Math.round(weather.apparent_temperature);
            const humidity = weather.humidity;
            const condition = weather.weather_description;
            const windSpeed = weather.wind_speed ? Math.round(weather.wind_speed) : 0;
            const precipitation = weather.precipitation || 0;
            const rain = weather.rain || 0;

            weatherContent.innerHTML = `
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="flex items-start gap-4">
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-gradient-to-br from-blue-50 to-blue-100">
                            <svg class="h-8 w-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                ${getWeatherIcon(weather.weather_code)}
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-[11px] font-medium text-slate-400">SUHU</p>
                            <p class="text-[28px] font-bold leading-none text-ink-900">${temp}°C</p>
                            <p class="mt-0.5 text-[11.5px] text-slate-500">Terasa ${feelsLike}°C</p>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] font-medium text-slate-400 w-20">Kondisi</span>
                            <span class="text-[12.5px] text-ink-800">${condition}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] font-medium text-slate-400 w-20">Kelembaban</span>
                            <span class="text-[12.5px] text-ink-800">${humidity}%</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] font-medium text-slate-400 w-20">Angin</span>
                            <span class="text-[12.5px] text-ink-800">${windSpeed} km/h</span>
                        </div>
                        ${(precipitation > 0 || rain > 0) ? `
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] font-medium text-slate-400 w-20">Hujan</span>
                            <span class="text-[12.5px] text-ink-800">${rain} mm</span>
                        </div>
                        ` : ''}
                    </div>
                </div>
                <div class="mt-4 pt-4 border-t border-line">
                    <p class="text-[10px] text-slate-400">
                        Data cuaca dari
                        <a href="https://open-meteo.com" target="_blank" rel="noopener" class="text-blue-600 hover:underline">Open-Meteo.com</a>
                        (CC BY 4.0)
                    </p>
                </div>
            `;
        }

        function renderWeatherError(message) {
            weatherContent.innerHTML = `
                <div class="py-8 text-center">
                    <svg class="mx-auto h-12 w-12 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                    </svg>
                    <p class="mt-3 text-[12px] text-slate-500">${message}</p>
                </div>
            `;
        }

        function getWeatherIcon(code) {
            if (code === 0) return '<circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>';
            if (code >= 1 && code <= 3) return '<path d="M18 10h-1.26A8 8 0 109 20h9a5 5 0 000-10z"/>';
            if (code >= 51 && code <= 67) return '<line x1="8" y1="19" x2="8" y2="21"/><line x1="8" y1="13" x2="8" y2="15"/><line x1="16" y1="19" x2="16" y2="21"/><line x1="16" y1="13" x2="16" y2="15"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="12" y1="15" x2="12" y2="17"/><path d="M20 16.58A5 5 0 0018 7h-1.26A8 8 0 104 15.25"/>';
            if (code >= 71 && code <= 77) return '<path d="M20 17.58A5 5 0 0018 8h-1.26A8 8 0 104 16.25"/><line x1="8" y1="16" x2="8" y2="16"/><line x1="8" y1="20" x2="8" y2="20"/><line x1="12" y1="18" x2="12" y2="18"/><line x1="12" y1="22" x2="12" y2="22"/><line x1="16" y1="16" x2="16" y2="16"/><line x1="16" y1="20" x2="16" y2="20"/>';
            if (code >= 95) return '<path d="M19 16.9A5 5 0 0018 7h-1.26a8 8 0 10-11.62 9"/><polyline points="13 11 9 17 15 17 11 23"/>';
            return '<path d="M18 10h-1.26A8 8 0 109 20h9a5 5 0 000-10z"/>';
        }
    </script>
@endpush
