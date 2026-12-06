<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $shipment->tracking_number }} · CargoTrace</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='5' fill='%231b4ddb'/%3E%3Cpath d='M5 8l7-3.5L19 8v8l-7 3.5L5 16V8z' fill='none' stroke='white' stroke-width='1.5'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas">
    <header class="border-b border-line bg-white">
        <div class="mx-auto flex h-16 max-w-4xl items-center justify-between px-5">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <span class="grid size-8 place-items-center rounded-md bg-brand-600">
                    <svg viewBox="0 0 24 24" class="size-[18px]" fill="none" stroke="white" stroke-width="1.8"><path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5v-9Z" stroke-linejoin="round" /><path d="m3 7.5 9 4.5 9-4.5M12 12v9" stroke-linejoin="round" /></svg>
                </span>
                <span class="text-[17px] font-bold tracking-tight text-ink-900">CargoTrace</span>
            </a>
            <a href="{{ route('home') }}" class="text-[12.5px] font-semibold text-brand-600 hover:underline">Lacak resi lain</a>
        </div>
    </header>

    <main class="mx-auto max-w-4xl px-5 py-8">
        {{-- Ringkasan resi --}}
        <div class="card overflow-hidden">
            <div class="border-b border-line bg-ink-900 px-6 py-5 text-white">
                <p class="text-[11px] font-medium tracking-wide text-slate-400">NOMOR RESI</p>
                <div class="mt-1 flex flex-wrap items-center gap-3">
                    <h1 class="font-mono text-[22px] font-bold tracking-tight">{{ $shipment->tracking_number }}</h1>
                    <span class="rounded-full px-2.5 py-0.5 text-[11.5px] font-semibold
                        {{ $shipment->status === 'delivered' ? 'bg-emerald-400/15 text-emerald-300' : ($shipment->isLate() ? 'bg-amber-400/15 text-amber-300' : 'bg-white/10 text-slate-200') }}">
                        {{ $shipment->statusLabel() }}
                    </span>
                </div>
                <p class="mt-1 text-[12px] text-slate-400">{{ $shipment->item_description }} · {{ $shipment->weight_kg }} kg</p>
            </div>

            <div class="grid gap-6 p-6 sm:grid-cols-2">
                <div>
                    <p class="text-[10.5px] font-semibold tracking-wide text-slate-400">PENGIRIM</p>
                    <p class="mt-0.5 text-[13.5px] font-semibold text-ink-900">{{ $shipment->sender_name }}</p>
                    <p class="text-[12px] text-slate-500">{{ $shipment->origin?->city }}, {{ $shipment->origin?->province }}</p>
                </div>
                <div class="sm:text-right">
                    <p class="text-[10.5px] font-semibold tracking-wide text-slate-400">PENERIMA</p>
                    <p class="mt-0.5 text-[13.5px] font-semibold text-ink-900">{{ $shipment->receiver_name }}</p>
                    <p class="text-[12px] text-slate-500">{{ $shipment->destination?->city }}, {{ $shipment->destination?->province }}</p>
                </div>
            </div>

            <div class="grid gap-px border-t border-line bg-line sm:grid-cols-4">
                @foreach ([
                    ['Dijemput', $shipment->picked_up_at?->translatedFormat('d M, H:i') ?? '—'],
                    ['Estimasi tiba', $shipment->estimated_delivery_at?->translatedFormat('d M, H:i') ?? '—'],
                    ['Terkirim', $shipment->delivered_at?->translatedFormat('d M, H:i') ?? 'Belum'],
                    ['Status ETA', $shipment->etaHuman()],
                ] as [$label, $value])
                    <div class="bg-white px-5 py-3">
                        <p class="text-[10.5px] font-medium text-slate-400">{{ $label }}</p>
                        <p class="mt-0.5 text-[12.5px] font-semibold {{ $label === 'Status ETA' && $shipment->isLate() ? 'text-amber-600' : 'text-ink-800' }}">{{ $value }}</p>
                    </div>
                @endforeach
            </div>

            <div class="flex items-center gap-3 border-t border-line px-6 py-3">
                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full bg-brand-500" style="width: {{ $shipment->progressPercent() }}%"></div>
                </div>
                <span class="text-[11.5px] font-semibold text-ink-700 tabular-nums">{{ $shipment->progressPercent() }}%</span>
            </div>
        </div>

        {{-- Peta --}}
        <div class="card mt-4 overflow-hidden">
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-[13px] font-bold text-ink-900">Peta perjalanan</h2>
            </div>
            <div id="public-map" class="h-[280px] w-full"></div>
        </div>

        {{-- Riwayat --}}
        <div class="card mt-4">
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-[13px] font-bold text-ink-900">Riwayat perjalanan</h2>
            </div>
            <ol class="px-5 py-4">
                @forelse ($shipment->trackingEvents as $event)
                    <li class="relative flex gap-3 pb-5 last:pb-0">
                        @unless ($loop->last)
                            <span class="absolute top-5 bottom-0 left-[7px] w-px bg-line"></span>
                        @endunless
                        <span class="relative mt-1 size-[15px] shrink-0 rounded-full border-2 border-white ring-2 {{ $loop->first ? 'bg-brand-600 ring-brand-200' : 'bg-slate-300 ring-slate-100' }}"></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-[12.5px] font-semibold text-ink-900">{{ $event->statusLabel() }}</p>
                                <span class="text-[11px] text-slate-400">{{ $event->occurred_at?->translatedFormat('d M Y, H:i') }}</span>
                            </div>
                            <p class="mt-0.5 text-[12.5px] text-ink-600">{{ $event->description }}</p>
                            <p class="text-[11px] text-slate-400">{{ $event->location?->city ?? '—' }}</p>
                        </div>
                    </li>
                @empty
                    <li class="py-6 text-center text-[12.5px] text-slate-400">Belum ada riwayat.</li>
                @endforelse
            </ol>
        </div>

        <p class="mt-5 text-center text-[11px] text-slate-400">
            Data diperbarui oleh tim operasional CargoTrace. Halaman ini tidak menampilkan data pribadi lengkap.
        </p>
    </main>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const points = @json($shipment->routePoints());

        if (points.length) {
            const map = L.map('public-map', { scrollWheelZoom: false });
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18, attribution: '© OpenStreetMap',
            }).addTo(map);

            const colors = { origin: '#1b4ddb', event: '#64748b', destination: '#0b8a5c' };
            const latlngs = points.map((p) => [p.lat, p.lng]);

            L.polyline(latlngs, { color: '#2f66ef', weight: 2.5, opacity: 0.55, dashArray: '6 6' }).addTo(map);

            points.forEach((p) => {
                L.circleMarker([p.lat, p.lng], {
                    radius: p.kind === 'event' ? 5 : 7, color: '#fff', weight: 2,
                    fillColor: colors[p.kind] || '#64748b', fillOpacity: 1,
                }).addTo(map).bindPopup(`<strong>${p.label}</strong>` + (p.time ? `<br><span style="color:#64748b">${p.time}</span>` : ''));
            });

            map.fitBounds(L.latLngBounds(latlngs).pad(0.25));
        }
    </script>
</body>
</html>
