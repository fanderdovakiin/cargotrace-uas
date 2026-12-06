@extends('layouts.app')

@section('title', 'Peta pelacakan')
@section('breadcrumb', 'Operasional / Peta')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endpush

@section('content')
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-[17px] font-bold text-ink-900">Posisi pengiriman aktif</h2>
            <p class="text-[12px] text-slate-500">{{ $markers->count() }} pengiriman sedang berjalan · {{ $locations->count() }} hub terdaftar</p>
        </div>
        <div class="flex items-center gap-3 text-[11.5px] text-slate-500">
            <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-brand-600"></span> Aktif</span>
            <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-amber-500"></span> Terlambat</span>
            <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-slate-400"></span> Hub</span>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-4">
        <div class="card overflow-hidden lg:col-span-3">
            <div id="tracking-map" class="h-[calc(100vh-260px)] min-h-[420px] w-full"></div>
        </div>

        <aside class="card flex max-h-[calc(100vh-260px)] min-h-[420px] flex-col overflow-hidden">
            <div class="border-b border-line px-4 py-3">
                <h3 class="text-[13px] font-bold text-ink-900">Daftar pengiriman</h3>
                <p class="text-[11px] text-slate-400">Klik untuk fokus ke peta</p>
            </div>
            <ul class="flex-1 divide-y divide-line overflow-y-auto">
                @foreach ($markers as $marker)
                    <li>
                        <button type="button" data-focus="{{ $marker['id'] }}"
                                class="row-hover flex w-full items-start gap-2.5 px-4 py-2.5 text-left">
                            <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $marker['late'] ? 'bg-amber-500' : 'bg-brand-600' }}"></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-mono text-[11.5px] font-semibold text-ink-900">{{ $marker['tracking_number'] }}</span>
                                <span class="block truncate text-[11px] text-slate-500">{{ $marker['origin'] }} → {{ $marker['destination'] }}</span>
                                <span class="block text-[10.5px] {{ $marker['late'] ? 'font-semibold text-amber-600' : 'text-slate-400' }}">{{ $marker['status'] }} · ETA {{ $marker['eta'] }}</span>
                            </span>
                        </button>
                    </li>
                @endforeach
            </ul>
        </aside>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const shipments = @json($markers);
        const hubs = @json($locations);

        const map = L.map('tracking-map', { scrollWheelZoom: true, zoomControl: true }).setView([-2.5, 118], 5);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '© OpenStreetMap contributors',
        }).addTo(map);

        // Hub sebagai titik abu-abu kecil
        hubs.forEach((h) => {
            L.circleMarker([h.latitude, h.longitude], {
                radius: 4, color: '#fff', weight: 1.5, fillColor: '#94a3b8', fillOpacity: 1,
            }).addTo(map).bindPopup(`<strong>${h.city}</strong><br><span style="color:#64748b">${h.code} · ${h.type}</span>`);
        });

        const markers = {};

        shipments.forEach((s) => {
            if (s.lat == null || s.lng == null) return;

            const color = s.late ? '#f59e0b' : '#1b4ddb';
            const marker = L.circleMarker([s.lat, s.lng], {
                radius: 7, color: '#fff', weight: 2.5, fillColor: color, fillOpacity: 1,
            }).addTo(map);

            marker.bindPopup(`
                <div style="min-width:180px">
                    <div style="font-family:ui-monospace,monospace;font-weight:700;font-size:12px">${s.tracking_number}</div>
                    <div style="color:#475569;font-size:11.5px;margin:2px 0 6px">${s.origin} → ${s.destination}</div>
                    <div style="font-size:11.5px"><b>${s.status}</b>${s.late ? ' · <span style="color:#b45309">terlambat</span>' : ''}</div>
                    <div style="color:#64748b;font-size:11px">ETA ${s.eta}</div>
                    <a href="${s.url}" style="display:inline-block;margin-top:6px;font-size:11.5px;font-weight:600;color:#1b4ddb">Lihat detail →</a>
                </div>
            `);

            markers[s.id] = marker;
        });

        document.querySelectorAll('[data-focus]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const m = markers[btn.dataset.focus];
                if (!m) return;
                map.flyTo(m.getLatLng(), 8, { duration: 0.8 });
                m.openPopup();
            });
        });
    </script>
@endpush
