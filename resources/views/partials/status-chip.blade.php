@php
    // Chip status shipment — satu sumber warna untuk seluruh aplikasi.
    $map = [
        'pending' => ['chip-slate', 'Menunggu'],
        'picked_up' => ['chip-sky', 'Dijemput'],
        'in_transit' => ['chip-blue', 'Transit'],
        'out_for_delivery' => ['chip-violet', 'Diantar'],
        'delayed' => ['chip-amber', 'Terlambat'],
        'delivered' => ['chip-green', 'Terkirim'],
        'cancelled' => ['chip-red', 'Batal'],
    ];
    [$class, $short] = $map[$status] ?? ['chip-slate', ucfirst($status)];
    $full = \App\Models\Shipment::STATUSES[$status] ?? ucfirst($status);
@endphp
<span class="{{ $class }}" title="{{ $full }}">
    <span class="size-1.5 rounded-full bg-current opacity-70"></span>{{ $short }}
</span>
