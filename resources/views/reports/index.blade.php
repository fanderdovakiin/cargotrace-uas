@extends('layouts.app')

@section('title', 'Laporan')
@section('breadcrumb', 'Analitik / Rekap pengiriman')

@section('content')
    <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
        <div>
            <label class="label" for="from">Dari tanggal</label>
            <input id="from" type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="field w-auto">
        </div>
        <div>
            <label class="label" for="to">Sampai tanggal</label>
            <input id="to" type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="field w-auto">
        </div>
        <button class="btn-primary">Terapkan</button>
        <a href="{{ route('reports.index') }}" class="btn-ghost">30 hari terakhir</a>
    </form>

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['Total pengiriman', $summary['total'], 'bg-brand-600', 'dibuat dalam periode'],
            ['Terkirim', $summary['delivered'], 'bg-emerald-500', 'selesai sampai tujuan'],
            ['Terlambat', $summary['late'], 'bg-amber-500', 'aktif maupun selesai'],
            ['Exception', $summary['exceptions'], 'bg-red-500', 'kendala tercatat'],
        ] as [$label, $value, $tone, $note])
            <div class="stat">
                <span class="absolute inset-y-0 left-0 w-[3px] {{ $tone }}"></span>
                <p class="text-[11.5px] font-medium text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-[24px] leading-none font-bold tabular-nums text-ink-900">{{ $value }}</p>
                <p class="mt-1 text-[10.5px] text-slate-400">{{ $note }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <section class="card p-5">
            <h3 class="text-[13px] font-bold text-ink-900">Berdasarkan layanan</h3>
            <p class="mb-4 text-[11.5px] text-slate-500">Rata-rata waktu transit {{ $avgTransitHours ? round($avgTransitHours, 1) : '—' }} jam</p>
            @php $maxService = max($byService->max() ?? 1, 1); @endphp
            <ul class="space-y-2.5">
                @foreach (\App\Models\Shipment::SERVICE_TYPES as $key => $label)
                    @php $value = (int) ($byService[$key] ?? 0); @endphp
                    <li>
                        <div class="mb-1 flex justify-between text-[12px]">
                            <span class="font-medium text-ink-700">{{ $label }}</span>
                            <span class="font-semibold text-ink-900 tabular-nums">{{ $value }}</span>
                        </div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-brand-500" style="width: {{ round($value / $maxService * 100) }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="card p-5">
            <h3 class="text-[13px] font-bold text-ink-900">Tujuan teratas</h3>
            <p class="mb-4 text-[11.5px] text-slate-500">Kota dengan volume pengiriman tertinggi</p>
            @php $maxDest = max($byDestination->max() ?? 1, 1); @endphp
            <ul class="space-y-2.5">
                @forelse ($byDestination as $city => $total)
                    <li>
                        <div class="mb-1 flex justify-between text-[12px]">
                            <span class="font-medium text-ink-700">{{ $city }}</span>
                            <span class="font-semibold text-ink-900 tabular-nums">{{ $total }}</span>
                        </div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-violet-400" style="width: {{ round($total / $maxDest * 100) }}%"></div>
                        </div>
                    </li>
                @empty
                    <li class="py-4 text-center text-[12px] text-slate-400">Tidak ada data pada periode ini.</li>
                @endforelse
            </ul>
        </section>

        <section class="card p-5">
            <h3 class="text-[13px] font-bold text-ink-900">Jenis exception</h3>
            <p class="mb-4 text-[11.5px] text-slate-500">Kendala yang paling sering muncul</p>
            <dl class="grid grid-cols-2 gap-2">
                @foreach (\App\Models\ShipmentException::TYPES as $key => $label)
                    <div class="flex items-center justify-between rounded border border-line px-2.5 py-1.5">
                        <dt class="truncate text-[11.5px] text-ink-600">{{ $label }}</dt>
                        <dd class="ml-2 font-semibold text-ink-900 tabular-nums">{{ (int) ($byExceptionType[$key] ?? 0) }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="card p-5">
            <h3 class="text-[13px] font-bold text-ink-900">Status saat ini</h3>
            <p class="mb-4 text-[11.5px] text-slate-500">Distribusi pengiriman dalam periode</p>
            <ul class="space-y-2">
                @foreach (\App\Models\Shipment::STATUSES as $key => $label)
                    @php $value = (int) ($byStatus[$key] ?? 0); @endphp
                    @continue($value === 0)
                    <li class="flex items-center justify-between border-b border-line pb-1.5 text-[12px] last:border-0">
                        <span class="text-ink-600">{{ $label }}</span>
                        <span class="font-semibold text-ink-900 tabular-nums">{{ $value }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
