@extends('layouts.app')

@section('title', 'Shipment')
@section('breadcrumb', 'Operasional / Pengiriman')

@section('content')
    @php
        $tab = request('filter') === 'late' ? 'late' : (request('status', 'all'));
        $tabs = [
            'all' => ['label' => 'Semua', 'count' => $counts->sum()],
            'in_transit' => ['label' => 'Transit', 'count' => $counts['in_transit'] ?? 0],
            'out_for_delivery' => ['label' => 'Diantar', 'count' => $counts['out_for_delivery'] ?? 0],
            'delayed' => ['label' => 'Terlambat', 'count' => $counts['delayed'] ?? 0],
            'delivered' => ['label' => 'Terkirim', 'count' => $counts['delivered'] ?? 0],
            'pending' => ['label' => 'Menunggu', 'count' => $counts['pending'] ?? 0],
        ];
    @endphp

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-[17px] font-bold text-ink-900">Daftar pengiriman</h2>
            <p class="text-[12px] text-slate-500">{{ $shipments->total() }} pengiriman ditemukan</p>
        </div>
        <div class="flex gap-2">
            @if (auth()->user()->canManage())
                <a href="{{ route('shipments.create') }}" class="btn-primary">
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14" /></svg>
                    Pengiriman baru
                </a>
            @endif
        </div>
    </div>

    {{-- Tab status --}}
    <div class="mb-4 flex gap-1 overflow-x-auto border-b border-line pb-px">
        @foreach ($tabs as $key => $t)
            <a href="{{ route('shipments.index', array_filter(['status' => $key === 'all' ? null : $key, 'q' => request('q'), 'service' => request('service')])) }}"
               class="-mb-px flex shrink-0 items-center gap-1.5 border-b-2 px-3 py-2 text-[12.5px] font-semibold transition-colors
                      {{ $tab === $key ? 'border-brand-600 text-brand-700' : 'border-transparent text-slate-500 hover:text-ink-800' }}">
                {{ $t['label'] }}
                <span class="rounded px-1.5 py-px text-[10.5px] tabular-nums {{ $tab === $key ? 'bg-brand-50 text-brand-700' : 'bg-slate-100 text-slate-500' }}">{{ $t['count'] }}</span>
            </a>
        @endforeach
    </div>

    {{-- Filter --}}
    <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
        @if ($tab !== 'all')
            <input type="hidden" name="status" value="{{ $tab }}">
        @endif
        <div class="relative min-w-0 flex-1 sm:max-w-xs">
            <svg viewBox="0 0 24 24" class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="6.5" /><path d="m16 16 4 4" /></svg>
            <input name="q" value="{{ request('q') }}" placeholder="Cari resi, penerima, pengirim…" class="field pl-8">
        </div>
        <select name="service" class="field w-auto min-w-[140px]" onchange="this.form.submit()">
            <option value="">Semua layanan</option>
            @foreach (\App\Models\Shipment::SERVICE_TYPES as $key => $label)
                <option value="{{ $key }}" @selected(request('service') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn-ghost">Cari</button>
        @if (request()->hasAny(['q', 'service', 'status']))
            <a href="{{ route('shipments.index') }}" class="text-[12px] font-medium text-slate-500 hover:text-ink-800">Reset</a>
        @endif
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[840px]">
                <thead class="border-b border-line bg-slate-50/60">
                    <tr>
                        <th class="th">Resi</th>
                        <th class="th">Rute</th>
                        <th class="th">Penerima</th>
                        <th class="th">Layanan</th>
                        <th class="th">ETA</th>
                        <th class="th">Status</th>
                        <th class="th"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($shipments as $shipment)
                        <tr class="row-hover">
                            <td class="td">
                                <a href="{{ route('shipments.show', $shipment) }}" class="font-mono text-[12px] font-semibold text-brand-700 hover:underline">
                                    {{ $shipment->tracking_number }}
                                </a>
                                <p class="mt-0.5 max-w-[180px] truncate text-[11px] text-slate-400">{{ $shipment->item_description }}</p>
                            </td>
                            <td class="td whitespace-nowrap">
                                <span class="text-[12.5px] font-medium">{{ $shipment->origin?->city }}</span>
                                <span class="mx-1 text-slate-300">→</span>
                                <span class="text-[12.5px] font-medium">{{ $shipment->destination?->city }}</span>
                            </td>
                            <td class="td">
                                <p class="text-[12.5px]">{{ $shipment->receiver_name }}</p>
                                @if (! auth()->user()->isCustomer())
                                    <p class="text-[11px] text-slate-400">{{ $shipment->customer?->company ?? '—' }}</p>
                                @endif
                            </td>
                            <td class="td whitespace-nowrap text-[12.5px]">{{ $shipment->serviceLabel() }}</td>
                            <td class="td whitespace-nowrap">
                                <p class="text-[12.5px]">{{ $shipment->estimated_delivery_at?->translatedFormat('d M, H:i') }}</p>
                                @if ($shipment->isLate())
                                    <p class="text-[11px] font-semibold text-amber-600">{{ $shipment->lateLabel() }}</p>
                                @elseif ($shipment->status === 'delivered')
                                    <p class="text-[11px] text-emerald-600">Tiba {{ $shipment->delivered_at?->translatedFormat('d M H:i') }}</p>
                                @endif
                            </td>
                            <td class="td">
                                @include('partials.status-chip', ['status' => $shipment->status])
                            </td>
                            <td class="td text-right whitespace-nowrap">
                                <a href="{{ route('shipments.show', $shipment) }}" class="text-[12px] font-semibold text-brand-600 hover:underline">Detail</a>
                                @if (auth()->user()->canManage())
                                    <span class="mx-1 text-slate-200">|</span>
                                    <a href="{{ route('shipments.edit', $shipment) }}" class="text-[12px] font-medium text-slate-500 hover:text-ink-800">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-14 text-center">
                                <p class="text-[13px] font-medium text-ink-700">Tidak ada pengiriman yang cocok</p>
                                <p class="mt-1 text-[12px] text-slate-400">Ubah kata kunci atau filter status di atas.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $shipments->links() }}</div>
@endsection
