@extends('layouts.app')

@section('title', 'Pengguna')
@section('breadcrumb', 'Administrasi / Akun')

@section('content')
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 class="text-[17px] font-bold text-ink-900">Manajemen pengguna</h2>
            <p class="text-[12px] text-slate-500">{{ $users->total() }} akun terdaftar dengan tiga peran berbeda.</p>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <section class="card overflow-hidden lg:col-span-2">
            <form method="GET" class="flex gap-2 border-b border-line px-4 py-3">
                <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau email" class="field">
                <select name="role" class="field w-auto">
                    <option value="">Semua peran</option>
                    @foreach (\App\Models\User::ROLES as $key => $label)
                        <option value="{{ $key }}" @selected(request('role') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn-ghost">Filter</button>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px]">
                    <thead class="border-b border-line bg-slate-50/60">
                        <tr>
                            <th class="th">Nama</th>
                            <th class="th">Peran</th>
                            <th class="th">Status</th>
                            <th class="th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($users as $user)
                            <tr class="row-hover">
                                <td class="td">
                                    <p class="text-[13px] font-semibold text-ink-900">{{ $user->name }}</p>
                                    <p class="text-[11.5px] text-slate-400">{{ $user->email }}</p>
                                    @if ($user->company)<p class="text-[11px] text-slate-400">{{ $user->company }}</p>@endif
                                </td>
                                <td class="td">
                                    <form method="POST" action="{{ route('users.update', $user) }}" class="flex items-center gap-1.5">
                                        @csrf @method('PATCH')
                                        <select name="role" class="field w-auto py-1 text-[11.5px]">
                                            @foreach (\App\Models\User::ROLES as $key => $label)
                                                <option value="{{ $key }}" @selected($user->role === $key)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <input type="hidden" name="is_active" value="{{ $user->is_active ? 1 : 0 }}">
                                        <button class="btn-ghost px-2 py-1 text-[11px]">Simpan</button>
                                    </form>
                                </td>
                                <td class="td">
                                    <form method="POST" action="{{ route('users.update', $user) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="role" value="{{ $user->role }}">
                                        <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                                        <button class="chip {{ $user->is_active ? 'chip-green' : 'chip-slate' }}">
                                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="td text-right">
                                    @if ($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('users.destroy', $user) }}" data-confirm="Hapus akun {{ $user->name }}?" class="inline">
                                            @csrf @method('DELETE')
                                            <button class="text-[12px] font-medium text-bad-600 hover:underline">Hapus</button>
                                        </form>
                                    @else
                                        <span class="text-[11px] text-slate-400">Akun Anda</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-4 py-3">{{ $users->links() }}</div>
        </section>

        <section class="card self-start">
            <h3 class="border-b border-line px-5 py-3 text-[13px] font-bold text-ink-900">Tambah pengguna</h3>
            <form method="POST" action="{{ route('users.store') }}" class="space-y-3 p-5">
                @csrf
                <div>
                    <label class="label" for="u_name">Nama lengkap</label>
                    <input id="u_name" name="name" required class="field" value="{{ old('name') }}">
                </div>
                <div>
                    <label class="label" for="u_email">Email</label>
                    <input id="u_email" name="email" type="email" required class="field" value="{{ old('email') }}">
                </div>
                <div>
                    <label class="label" for="u_role">Peran</label>
                    <select id="u_role" name="role" required class="field">
                        @foreach (\App\Models\User::ROLES as $key => $label)
                            <option value="{{ $key }}" @selected(old('role') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="u_company">Perusahaan</label>
                    <input id="u_company" name="company" class="field" value="{{ old('company') }}" placeholder="Untuk akun customer">
                </div>
                <div>
                    <label class="label" for="u_pass">Kata sandi awal</label>
                    <input id="u_pass" name="password" type="password" required minlength="8" class="field">
                </div>
                <button class="btn-primary w-full">Tambah akun</button>
            </form>
        </section>
    </div>
@endsection
