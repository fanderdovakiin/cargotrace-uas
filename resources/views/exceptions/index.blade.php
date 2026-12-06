@extends('layouts.app')

@section('title', 'Exception management')
@section('breadcrumb', 'Operasional / Kendala pengiriman')

@section('content')
    <div class="mb-4">
        <h2 class="text-[17px] font-bold text-ink-900">Manajemen exception</h2>
        <p class="text-[12px] text-slate-500">Kendala yang menghambat pengiriman: cuaca, bea cukai, kerusakan, dan lainnya.</p>
    </div>

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @php
            $tiles = [
                ['label' => 'Terbuka', 'value' => $summary['open'], 'tone' => 'bg-red-500'],
                ['label' => 'Sedang ditangani', 'value' => $summary['in_progress'], 'tone' => 'bg-amber-500'],
                ['label' => 'Selesai', 'value' => $summary['resolved'], 'tone' => 'bg-emerald-500'],
                ['label' => 'Prioritas tinggi', 'value' => $summary['high'], 'tone' => 'bg-brand-600'],
            ];
        @endphp
        @foreach ($tiles as $tile)
            <div class="stat">
                <span class="absolute inset-y-0 left-0 w-[3px] {{ $tile['tone'] }}"></span>
                <p class="text-[11.5px] font-medium text-slate-500">{{ $tile['label'] }}</p>
                <p class="mt-1 text-[24px] leading-none font-bold tabular-nums text-ink-900">{{ $tile['value'] }}</p>
            </div>
        @endforeach
    </div>

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <select name="status" class="field w-auto" onchange="this.form.submit()">
            <option value="all">Semua status</option>
            @foreach (\App\Models\ShipmentException::STATUSES as $key => $label)
                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="type" class="field w-auto" onchange="this.form.submit()">
            <option value="">Semua jenis</option>
            @foreach (\App\Models\ShipmentException::TYPES as $key => $label)
                <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="severity" class="field w-auto" onchange="this.form.submit()">
            <option value="">Semua tingkat</option>
            @foreach (\App\Models\ShipmentException::SEVERITIES as $key => $label)
                <option value="{{ $key }}" @selected(request('severity') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        @if (request()->hasAny(['status', 'type', 'severity']))
            <a href="{{ route('exceptions.index') }}" class="self-center text-[12px] font-medium text-slate-500 hover:text-ink-800">Reset</a>
        @endif
    </form>

    <div class="space-y-2.5">
        @forelse ($exceptions as $exception)
            <article class="card p-4">
                <div class="flex flex-wrap items-start gap-3">
                    <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-md
                        {{ $exception->severity === 'high' ? 'bg-bad-50 text-bad-600' : ($exception->severity === 'medium' ? 'bg-warn-50 text-warn-600' : 'bg-slate-100 text-slate-500') }}">
                        <svg viewBox="0 0 24 24" class="size-[18px]" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
                            <path d="M12 9v4.5m0 3v.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                        </svg>
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-[13.5px] font-bold text-ink-900">{{ $exception->title }}</h3>
                            <span class="{{ $exception->severity === 'high' ? 'chip-red' : ($exception->severity === 'medium' ? 'chip-amber' : 'chip-slate') }}">{{ $exception->severityLabel() }}</span>
                            <span class="{{ $exception->status === 'resolved' ? 'chip-green' : ($exception->status === 'in_progress' ? 'chip-blue' : 'chip-amber') }}">{{ $exception->statusLabel() }}</span>
                        </div>
                        <p class="mt-1 text-[12.5px] text-ink-600">{{ $exception->description }}</p>
                        <p class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-slate-400">
                            <span class="font-medium text-slate-500">{{ $exception->typeLabel() }}</span>
                            <span>·</span>
                            <a href="{{ route('shipments.show', $exception->shipment) }}" class="font-mono font-semibold text-brand-600 hover:underline">{{ $exception->shipment?->tracking_number }}</a>
                            <span>·</span>
                            <span>{{ $exception->shipment?->origin?->city }} → {{ $exception->shipment?->destination?->city }}</span>
                            <span>·</span>
                            <span>dilaporkan {{ $exception->reported_at?->diffForHumans() }}</span>
                            @if ($exception->reporter)
                                <span>oleh {{ $exception->reporter->name }}</span>
                            @endif
                        </p>
                        @if ($exception->resolution_notes)
                            <p class="mt-2 rounded border-l-2 border-emerald-300 bg-ok-50/60 px-2.5 py-1.5 text-[11.5px] text-slate-600">
                                {{ $exception->resolution_notes }}
                                @if ($exception->resolver) <span class="text-slate-400">— {{ $exception->resolver->name }}</span> @endif
                            </p>
                        @endif
                    </div>

                    @if (auth()->user()->canManage() && $exception->isOpen())
                        <form method="POST" action="{{ route('exceptions.update', $exception) }}" class="flex w-full gap-1.5 sm:w-auto">
                            @csrf @method('PATCH')
                            <input name="resolution_notes" placeholder="Catatan tindakan" class="field flex-1 py-1.5 text-[12px] sm:w-48">
                            <select name="status" class="field w-auto py-1.5 text-[12px]">
                                <option value="in_progress">Ditangani</option>
                                <option value="resolved">Selesai</option>
                            </select>
                            <button class="btn-ghost px-2.5 py-1.5 text-[12px]">Update</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="card px-5 py-16 text-center">
                <p class="text-[13px] font-medium text-ink-700">Tidak ada exception yang cocok</p>
                <p class="mt-1 text-[12px] text-slate-400">Coba ubah filter atau catat kendala dari halaman detail shipment.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $exceptions->links() }}</div>
@endsection
