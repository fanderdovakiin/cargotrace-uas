@extends('layouts.app')

@section('title', 'Dashboard')
@section('breadcrumb', 'Ringkasan operasional')

@section('content')
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-[12.5px] text-ink-500">
                Selamat datang, <span class="font-semibold text-ink-800">{{ auth()->user()->name }}</span>.
                @if (auth()->user()->isCustomer())
                    Berikut ringkasan pengiriman milik {{ auth()->user()->company ?? 'Anda' }}.
                @else
                    Berikut kondisi pengiriman hari ini.
                @endif
            </p>
        </div>
        @if (auth()->user()->canManage())
            <a href="{{ route('shipments.create') }}" class="btn-primary">
                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14" /></svg>
                Buat pengiriman
            </a>
        @endif
    </div>

    {{-- Statistik utama --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @php
            $cards = [
                ['label' => 'Total pengiriman', 'value' => $stats['total'], 'note' => 'Sepanjang periode', 'tone' => 'bg-brand-600'],
                ['label' => 'Dalam perjalanan', 'value' => $stats['in_transit'], 'note' => 'Dijemput · transit · diantar', 'tone' => 'bg-sky-500'],
                ['label' => 'Terlambat', 'value' => $stats['late'], 'note' => $stats['late'] > 0 ? 'Perlu perhatian' : 'Semua tepat waktu', 'tone' => 'bg-amber-500'],
                ['label' => 'Sudah terkirim', 'value' => $stats['delivered'], 'note' => $stats['delivered_on_time_rate'].'% tepat waktu', 'tone' => 'bg-emerald-500'],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="stat">
                <span class="absolute inset-y-0 left-0 w-[3px] {{ $card['tone'] }}"></span>
                <p class="text-[11.5px] font-medium text-slate-500">{{ $card['label'] }}</p>
                <p class="mt-1 text-[26px] leading-none font-bold tabular-nums text-ink-900">{{ number_format($card['value'], 0, ',', '.') }}</p>
                <p class="mt-1.5 text-[11px] text-slate-400">{{ $card['note'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        {{-- Grafik aktivitas --}}
        <section class="card p-5 lg:col-span-2">
            <div class="mb-4 flex items-start justify-between">
                <div>
                    <h2 class="text-[14px] font-bold text-ink-900">Aktivitas tracking</h2>
                    <p class="text-[11.5px] text-slate-500">Jumlah event 7 hari terakhir · {{ $eventsThisWeek }} event minggu ini</p>
                </div>
                <span class="chip-blue">7 hari</span>
            </div>

            @php $max = max($activity->max('count'), 1); @endphp
            <div class="flex h-[168px] items-stretch gap-2 sm:gap-3">
                @foreach ($activity as $day)
                    <div class="group flex flex-1 flex-col items-center">
                        <span class="mb-1 text-[11px] font-semibold text-ink-700 tabular-nums">{{ $day['count'] }}</span>
                        <div class="flex w-full flex-1 items-end">
                            <div class="w-full rounded-sm bg-brand-500/85 transition-colors group-hover:bg-brand-600"
                                 style="height: {{ max((int) round(($day['count'] / $max) * 100), 3) }}%"
                                 title="{{ $day['date'] }}: {{ $day['count'] }} event"></div>
                        </div>
                        <span class="mt-1.5 text-[10.5px] font-medium text-slate-400">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Komposisi status --}}
        <section class="card p-5">
            <h2 class="text-[14px] font-bold text-ink-900">Komposisi status</h2>
            <p class="mb-4 text-[11.5px] text-slate-500">Distribusi seluruh pengiriman</p>

            @php
                $totalAll = max($statusBreakdown->sum(), 1);
                $rows = collect(\App\Models\Shipment::STATUSES)->map(fn ($label, $key) => [
                    'key' => $key, 'label' => $label, 'total' => (int) ($statusBreakdown[$key] ?? 0),
                ])->filter(fn ($r) => $r['total'] > 0);
                $colors = ['pending' => 'bg-slate-400', 'picked_up' => 'bg-sky-400', 'in_transit' => 'bg-brand-500', 'out_for_delivery' => 'bg-violet-400', 'delayed' => 'bg-amber-400', 'delivered' => 'bg-emerald-500', 'cancelled' => 'bg-red-400'];
            @endphp

            <div class="mb-4 flex h-2.5 overflow-hidden rounded-full bg-slate-100">
                @foreach ($rows as $row)
                    <div class="{{ $colors[$row['key']] ?? 'bg-slate-300' }}" style="width: {{ round($row['total'] / $totalAll * 100, 1) }}%" title="{{ $row['label'] }}: {{ $row['total'] }}"></div>
                @endforeach
            </div>

            <ul class="space-y-2">
                @foreach ($rows as $row)
                    <li class="flex items-center gap-2 text-[12.5px]">
                        <span class="size-2 rounded-sm {{ $colors[$row['key']] ?? 'bg-slate-300' }}"></span>
                        <span class="flex-1 text-ink-600">{{ $row['label'] }}</span>
                        <span class="font-semibold text-ink-900 tabular-nums">{{ $row['total'] }}</span>
                        <span class="w-9 text-right text-[11px] text-slate-400 tabular-nums">{{ round($row['total'] / $totalAll * 100) }}%</span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-5">
        {{-- Pengiriman terbaru --}}
        <section class="card lg:col-span-3">
            <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                <h2 class="text-[14px] font-bold text-ink-900">Pengiriman terbaru</h2>
                <a href="{{ route('shipments.index') }}" class="text-[12px] font-semibold text-brand-600 hover:underline">Lihat semua</a>
            </div>
            <div class="divide-y divide-line">
                @forelse ($recentShipments as $shipment)
                    <a href="{{ route('shipments.show', $shipment) }}" class="row-hover flex items-center gap-3 px-5 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-mono text-[12px] font-semibold text-ink-900">{{ $shipment->tracking_number }}</p>
                            <p class="truncate text-[11.5px] text-slate-500">
                                {{ $shipment->origin?->city }} → {{ $shipment->destination?->city }}
                                · {{ $shipment->receiver_name }}
                            </p>
                        </div>
                        @include('partials.status-chip', ['status' => $shipment->status])
                    </a>
                @empty
                    <p class="px-5 py-8 text-center text-[13px] text-slate-400">Belum ada pengiriman.</p>
                @endforelse
            </div>
        </section>

        <div class="space-y-4 lg:col-span-2">
            {{-- Terlambat --}}
            <section class="card">
                <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                    <h2 class="text-[14px] font-bold text-ink-900">Perlu perhatian</h2>
                    <span class="chip-amber">{{ $stats['late'] }} terlambat</span>
                </div>
                <ul class="divide-y divide-line">
                    @forelse ($lateShipments as $shipment)
                        <li class="flex items-center gap-2.5 px-5 py-2.5">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('shipments.show', $shipment) }}" class="block truncate font-mono text-[11.5px] font-semibold text-ink-900 hover:text-brand-600">
                                    {{ $shipment->tracking_number }}
                                </a>
                                <p class="text-[11px] text-amber-700">{{ $shipment->etaHuman() }}</p>
                            </div>
                            <a href="{{ route('shipments.show', $shipment) }}" class="text-[11.5px] font-semibold text-brand-600 hover:underline">Detail</a>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-center text-[12.5px] text-slate-400">Tidak ada pengiriman terlambat.</li>
                    @endforelse
                </ul>
            </section>

            {{-- Exception terbuka --}}
            <section class="card">
                <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                    <h2 class="text-[14px] font-bold text-ink-900">Exception terbuka</h2>
                    <a href="{{ route('exceptions.index') }}" class="text-[12px] font-semibold text-brand-600 hover:underline">Kelola</a>
                </div>
                <ul class="divide-y divide-line">
                    @forelse ($openExceptions as $exception)
                        <li class="px-5 py-2.5">
                            <div class="flex items-center gap-2">
                                <span class="{{ $exception->severity === 'high' ? 'chip-red' : ($exception->severity === 'medium' ? 'chip-amber' : 'chip-slate') }}">{{ $exception->severityLabel() }}</span>
                                <p class="min-w-0 flex-1 truncate text-[12px] font-medium text-ink-800">{{ $exception->title }}</p>
                            </div>
                            <p class="mt-0.5 truncate text-[11px] text-slate-500">
                                {{ $exception->typeLabel() }} · {{ $exception->shipment?->tracking_number }}
                            </p>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-center text-[12.5px] text-slate-400">Tidak ada kendala aktif.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endsection
