@extends('layouts.app')

@section('title', 'Edit pengiriman')
@section('breadcrumb', 'Operasional / Shipment / Edit')

@section('content')
    <div class="mb-4">
        <h2 class="text-[17px] font-bold text-ink-900">Edit {{ $shipment->tracking_number }}</h2>
        <p class="text-[12px] text-slate-500">Perubahan status akan tercatat sebagai event tracking.</p>
    </div>

    @include('shipments._form', ['action' => route('shipments.update', $shipment), 'method' => 'PUT'])
@endsection
