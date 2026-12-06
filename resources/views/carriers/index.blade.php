@extends('layouts.app')

@section('title', 'Daftar Carrier')
@section('breadcrumb', 'Carrier Management')

@section('content')
<div class="mb-4 flex items-center justify-between">
    <div>
        <h2 class="text-lg font-bold text-ink-900">Daftar Carrier</h2>
        <p class="mt-0.5 text-[13px] text-slate-500">Kelola perusahaan ekspedisi dan carrier</p>
    </div>

    @can('create', App\Models\Carrier::class)
    <a href="{{ route('carriers.create') }}" class="btn-primary">
        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
            <path stroke-linecap="round" d="M12 4.75v14.5M4.75 12h14.5"/>
        </svg>
        Tambah Carrier
    </a>
    @endcan
</div>

@if(session('error'))
<div class="mb-4 rounded-md border border-red-200 bg-bad-50 px-4 py-3 text-[13px] text-bad-600">
    <p class="font-medium">{{ session('error') }}</p>
</div>
@endif

<div class="card">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-[13px]">
            <thead class="border-b border-line text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Code</th>
                    <th class="px-4 py-3">Nama Carrier</th>
                    <th class="px-4 py-3">Kontak</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-center">Shipments</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse($carriers as $carrier)
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3">
                        <span class="font-mono font-semibold text-ink-900">{{ $carrier->code }}</span>
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-ink-900">{{ $carrier->name }}</div>
                        @if($carrier->contact_person)
                        <div class="mt-0.5 text-xs text-slate-500">{{ $carrier->contact_person }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="space-y-0.5 text-xs text-slate-600">
                            @if($carrier->email)
                            <div>{{ $carrier->email }}</div>
                            @endif
                            @if($carrier->phone)
                            <div>{{ $carrier->phone }}</div>
                            @endif
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="chip {{ $carrier->statusBadgeClass() }}">
                            {{ $carrier->statusLabel() }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <span class="font-semibold text-ink-900">{{ $carrier->shipments_count }}</span>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center justify-end gap-2">
                            @can('update', $carrier)
                            <a href="{{ route('carriers.edit', $carrier) }}" class="btn-sm-secondary">
                                Edit
                            </a>
                            @endcan

                            @can('delete', $carrier)
                            <form method="POST" action="{{ route('carriers.destroy', $carrier) }}" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-sm-danger"
                                        onclick="return confirm('Yakin ingin menghapus carrier ini?')">
                                    Hapus
                                </button>
                            </form>
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                        Belum ada carrier terdaftar.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($carriers->hasPages())
    <div class="border-t border-line px-4 py-3">
        {{ $carriers->links() }}
    </div>
    @endif
</div>
@endsection
