@extends('layouts.app')

@section('title', 'Buat pengiriman')
@section('breadcrumb', 'Operasional / Shipment / Baru')

@section('content')
    @php $shipment = null; @endphp
    <div class="mb-4">
        <h2 class="text-[17px] font-bold text-ink-900">Pengiriman baru</h2>
        <p class="text-[12px] text-slate-500">Nomor resi dibuat otomatis setelah disimpan.</p>
    </div>

    @include('shipments._form', ['action' => route('shipments.store'), 'method' => 'POST'])
@endsection
