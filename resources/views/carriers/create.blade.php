@extends('layouts.app')

@section('title', 'Tambah Carrier')
@section('breadcrumb', 'Carrier Management / Tambah')

@section('content')
<div class="max-w-2xl">
    <div class="mb-6">
        <h2 class="text-lg font-bold text-ink-900">Tambah Carrier Baru</h2>
        <p class="mt-0.5 text-[13px] text-slate-500">Daftarkan perusahaan ekspedisi atau carrier baru</p>
    </div>

    <form method="POST" action="{{ route('carriers.store') }}" class="card space-y-5">
        @csrf

        <div>
            <label for="code" class="label">Kode Carrier <span class="text-bad-500">*</span></label>
            <input type="text" id="code" name="code" value="{{ old('code') }}"
                   class="input @error('code') !border-bad-500 @enderror"
                   placeholder="Contoh: JNE, TIKI, JNT"
                   maxlength="20" required>
            @error('code')
            <p class="mt-1 text-xs text-bad-500">{{ $message }}</p>
            @enderror
            <p class="mt-1 text-xs text-slate-500">Kode unik carrier (2-20 karakter, huruf besar disarankan)</p>
        </div>

        <div>
            <label for="name" class="label">Nama Carrier <span class="text-bad-500">*</span></label>
            <input type="text" id="name" name="name" value="{{ old('name') }}"
                   class="input @error('name') !border-bad-500 @enderror"
                   placeholder="Contoh: JNE Express"
                   maxlength="150" required>
            @error('name')
            <p class="mt-1 text-xs text-bad-500">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="contact_person" class="label">Nama Kontak</label>
            <input type="text" id="contact_person" name="contact_person" value="{{ old('contact_person') }}"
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
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       class="input @error('email') !border-bad-500 @enderror"
                       placeholder="cs@carrier.com"
                       maxlength="100">
                @error('email')
                <p class="mt-1 text-xs text-bad-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="label">Nomor Telepon</label>
                <input type="text" id="phone" name="phone" value="{{ old('phone') }}"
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
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}
                       class="size-4 rounded border-slate-300 text-blue-600 focus:ring-2 focus:ring-blue-500">
                <span class="text-[13px] font-medium text-ink-900">Carrier aktif</span>
            </label>
            <p class="mt-1 ml-6 text-xs text-slate-500">Carrier aktif dapat dipilih saat membuat shipment</p>
        </div>

        <div class="flex items-center gap-3 border-t border-line pt-5">
            <button type="submit" class="btn-primary">
                Simpan Carrier
            </button>
            <a href="{{ route('carriers.index') }}" class="btn-secondary">
                Batal
            </a>
        </div>
    </form>
</div>
@endsection
