@php($old = fn ($key) => old($key, $shipment?->{$key}))

<form method="POST" action="{{ $action }}" class="grid gap-4 lg:grid-cols-3">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="space-y-4 lg:col-span-2">
        <section class="card p-5">
            <h3 class="mb-4 text-[13px] font-bold text-ink-900">Informasi barang</h3>
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label" for="item_description">Deskripsi barang</label>
                    <input id="item_description" name="item_description" value="{{ $old('item_description') }}" required class="field" placeholder="Contoh: Elektronik konsumen — 3 karton">
                </div>
                <div>
                    <label class="label" for="weight_kg">Berat (kg)</label>
                    <input id="weight_kg" name="weight_kg" type="number" step="0.1" min="0.1" value="{{ $old('weight_kg') ?? 1 }}" required class="field">
                </div>
                <div>
                    <label class="label" for="quantity">Jumlah koli</label>
                    <input id="quantity" name="quantity" type="number" min="1" value="{{ $old('quantity') ?? 1 }}" required class="field">
                </div>
            </div>
        </section>

        <section class="card p-5">
            <h3 class="mb-4 text-[13px] font-bold text-ink-900">Rute pengiriman</h3>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="label" for="origin_location_id">Kota asal</label>
                    <select id="origin_location_id" name="origin_location_id" required class="field">
                        <option value="">Pilih lokasi</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected((int) $old('origin_location_id') === $location->id)>{{ $location->city }} ({{ $location->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="destination_location_id">Kota tujuan</label>
                    <select id="destination_location_id" name="destination_location_id" required class="field">
                        <option value="">Pilih lokasi</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected((int) $old('destination_location_id') === $location->id)>{{ $location->city }} ({{ $location->code }})</option>
                        @endforeach
                    </select>
                </div>
                @if ($shipment)
                    <div>
                        <label class="label" for="current_location_id">Posisi terkini</label>
                        <select id="current_location_id" name="current_location_id" class="field">
                            @foreach ($locations as $location)
                                <option value="{{ $location->id }}" @selected((int) $old('current_location_id') === $location->id)>{{ $location->city }} ({{ $location->code }})</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label class="label" for="estimated_delivery_at">Estimasi tiba (ETA)</label>
                    <input id="estimated_delivery_at" name="estimated_delivery_at" type="datetime-local" required
                           value="{{ $old('estimated_delivery_at') instanceof \Illuminate\Support\Carbon ? $old('estimated_delivery_at')->format('Y-m-d\TH:i') : $old('estimated_delivery_at') }}" class="field">
                </div>
                <div>
                    <label class="label" for="carrier_id">Carrier</label>
                    <select id="carrier_id" name="carrier_id" class="field">
                        <option value="">Tanpa carrier</option>
                        @foreach ($carriers as $carrier)
                            <option value="{{ $carrier->id }}" @selected((int) $old('carrier_id') === $carrier->id)>{{ $carrier->name }} ({{ $carrier->code }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <section class="card p-5">
            <h3 class="mb-4 text-[13px] font-bold text-ink-900">Pengirim & penerima</h3>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="label" for="sender_name">Nama pengirim</label>
                    <input id="sender_name" name="sender_name" value="{{ $old('sender_name') }}" required class="field">
                </div>
                <div>
                    <label class="label" for="sender_phone">Telepon pengirim</label>
                    <input id="sender_phone" name="sender_phone" value="{{ $old('sender_phone') }}" class="field">
                </div>
                <div>
                    <label class="label" for="receiver_name">Nama penerima</label>
                    <input id="receiver_name" name="receiver_name" value="{{ $old('receiver_name') }}" required class="field">
                </div>
                <div>
                    <label class="label" for="receiver_phone">Telepon penerima</label>
                    <input id="receiver_phone" name="receiver_phone" value="{{ $old('receiver_phone') }}" class="field">
                </div>
            </div>
        </section>
    </div>

    <div class="space-y-4">
        <section class="card p-5">
            <h3 class="mb-4 text-[13px] font-bold text-ink-900">Status & layanan</h3>
            <div class="space-y-3">
                <div>
                    <label class="label" for="status">Status</label>
                    <select id="status" name="status" required class="field">
                        @foreach (\App\Models\Shipment::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(($old('status') ?? 'pending') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="service_type">Jenis layanan</label>
                    <select id="service_type" name="service_type" required class="field">
                        @foreach (\App\Models\Shipment::SERVICE_TYPES as $key => $label)
                            <option value="{{ $key }}" @selected(($old('service_type') ?? 'regular') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="customer_id">Akun customer</label>
                    <select id="customer_id" name="customer_id" class="field">
                        <option value="">— tanpa akun —</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((int) $old('customer_id') === $customer->id)>{{ $customer->name }} · {{ $customer->company }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-[11px] text-slate-400">Customer hanya bisa melihat shipment yang tertaut ke akunnya.</p>
                </div>
            </div>
        </section>

        <div class="flex flex-col gap-2">
            <button type="submit" class="btn-primary w-full py-2.5">
                {{ $shipment ? 'Simpan perubahan' : 'Buat pengiriman' }}
            </button>
            <a href="{{ $shipment ? route('shipments.show', $shipment) : route('shipments.index') }}" class="btn-ghost w-full">Batal</a>
        </div>
    </div>
</form>
