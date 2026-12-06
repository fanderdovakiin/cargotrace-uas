@extends('layouts.app')

@section('title', 'Edit Carrier')
@section('breadcrumb', 'Carrier Management / Edit')

@section('content')
<div class="max-w-2xl">
    <div class="mb-6">
        <h2 class="text-lg font-bold text-ink-900">Edit Carrier</h2>
        <p class="mt-0.5 text-[13px] text-slate-500">Perbarui informasi carrier <strong>{{ $carrier->name }}</strong></p>
    </div>

    <form method="POST" action="{{ route('carriers.update', $carrier) }}" class="card space-y-5">
        @csrf
        @method('PUT')

        <div>
            <label for="code" class="label">Kode Carrier <span class="text-bad-500">*</span></label>
            <input type="text" id="code" name="code" value="{{ old('code', $carrier->code) }}"
                   class="input @error('code') !border-bad-500 @enderror"
                   placeholder="Contoh: JNE, TIKI, JNT"
                   maxlength="20" required>
            @error('code')
            <p class="mt-1 text-xs text-bad-500">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="name" class="label">Nama Carrier <span class="text-bad-500">*</span></label>
            <input type="text" id="name" name="name" value="{{ old('name', $carrier->name) }}"
                   class="input @error('name') !border-bad-500 @enderror"
                   placeholder="Contoh: JNE Express"
                   maxlength="150" required>
            @error('name')
            <p class="mt-1 text-xs text-bad-500">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="contact_person" class="label">Nama Kontak</label>
            <input type="text" id="contact_person" name="contact_person" value="{{ old('contact_person', $carrier->contact_person) }}"
                   class="input @error('contact_person') !border-bad-500 @enderror"
                   placeholder="Contoh: Customer Service JNE"
                   maxlength="120">
            @error('contact_person')
            <p class="mt-1 text-xs text-bad-500">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="email" class="label">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email', $carrier->email) }}"
                       class="input @error('email') !border-bad-500 @enderror"
                       placeholder="cs@carrier.com"
                       maxlength="100">
                @error('email')
                <p class="mt-1 text-xs text-bad-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="label">Nomor Telepon</label>
                <input type="text" id="phone" name="phone" value="{{ old('phone', $carrier->phone) }}"
                       class="input @error('phone') !border-bad-500 @enderror"
                       placeholder="021-1234-5678"
                       maxlength="30">
                @error('phone')
                <p class="mt-1 text-xs text-bad-500">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label class="flex items-center gap-2">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $carrier->is_active) ? 'checked' : '' }}
                       class="size-4 rounded border-slate-300 text-blue-600 focus:ring-2 focus:ring-blue-500">
                <span class="text-[13px] font-medium text-ink-900">Carrier aktif</span>
            </label>
            <p class="mt-1 ml-6 text-xs text-slate-500">Carrier aktif dapat dipilih saat membuat shipment</p>
        </div>

        @if($carrier->shipments_count > 0)
        <div class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-[13px] text-amber-800">
            <p class="font-medium">Carrier ini digunakan oleh {{ $carrier->shipments_count }} shipment.</p>
            <p class="mt-1">Menonaktifkan carrier tidak akan memengaruhi shipment yang sudah ada.</p>
        </div>
        @endif

        <div class="flex items-center gap-3 border-t border-line pt-5">
            <button type="submit" class="btn-primary">
                Simpan Perubahan
            </button>
            <a href="{{ route('carriers.index') }}" class="btn-secondary">
                Batal
            </a>
        </div>
    </form>
</div>
@endsection
