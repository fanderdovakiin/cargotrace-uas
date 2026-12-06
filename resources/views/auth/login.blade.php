<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · CargoTrace</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='5' fill='%231b4ddb'/%3E%3Cpath d='M5 8l7-3.5L19 8v8l-7 3.5L5 16V8z' fill='none' stroke='white' stroke-width='1.5'/%3E%3C/svg%3E">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <div class="grid min-h-screen lg:grid-cols-[1fr_460px]">

        {{-- Panel kiri: identitas produk --}}
        <section class="relative hidden flex-col justify-between overflow-hidden bg-ink-900 p-10 text-white lg:flex">
            <div class="pointer-events-none absolute inset-0 opacity-[0.16]"
                 style="background-image:linear-gradient(rgba(255,255,255,.35) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.35) 1px,transparent 1px);background-size:52px 52px"></div>
            <div class="pointer-events-none absolute -right-32 -bottom-40 size-[520px] rounded-full bg-brand-600/25 blur-3xl"></div>

            <div class="relative flex items-center gap-2.5">
                <span class="grid size-8 place-items-center rounded-md bg-brand-600">
                    <svg viewBox="0 0 24 24" class="size-[18px]" fill="none" stroke="white" stroke-width="1.8"><path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5v-9Z" stroke-linejoin="round" /><path d="m3 7.5 9 4.5 9-4.5M12 12v9" stroke-linejoin="round" /></svg>
                </span>
                <span class="text-[17px] font-bold tracking-tight">CargoTrace</span>
            </div>

            <div class="relative max-w-lg">
                <p class="mb-5 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1 text-[11.5px] font-medium text-slate-200">
                    <span class="size-1.5 rounded-full bg-emerald-400"></span>
                    Live tracking · 12 hub · 28 pengiriman aktif
                </p>
                <h2 class="text-[38px] leading-[1.1] font-bold tracking-tight">
                    Satu layar untuk tahu<br>di mana setiap kiriman<br>berada sekarang.
                </h2>
                <p class="mt-4 max-w-md text-[14px] leading-relaxed text-slate-300">
                    Pantau status, riwayat perjalanan, ETA, dan penanganan kendala
                    pengiriman — dari gudang asal sampai tangan penerima.
                </p>

                <dl class="mt-10 grid grid-cols-3 gap-px overflow-hidden rounded-lg border border-white/10 bg-white/10">
                    @foreach ([['28', 'Pengiriman'], ['128', 'Event tracking'], ['5', 'Terlambat']] as [$value, $label])
                        <div class="bg-ink-900/80 px-4 py-3.5">
                            <dt class="text-[10.5px] font-medium tracking-wide text-slate-400">{{ $label }}</dt>
                            <dd class="mt-0.5 text-[22px] font-bold tabular-nums">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <p class="relative text-[11.5px] text-slate-500">UAS Pemrograman Web · Laravel · Leaflet · OpenStreetMap</p>
        </section>

        {{-- Panel kanan: form --}}
        <section class="flex items-center justify-center bg-white px-6 py-12">
            <div class="w-full max-w-[360px]">
                <div class="mb-8 lg:hidden">
                    <div class="flex items-center gap-2.5">
                        <span class="grid size-8 place-items-center rounded-md bg-brand-600">
                            <svg viewBox="0 0 24 24" class="size-[18px]" fill="none" stroke="white" stroke-width="1.8"><path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5v-9Z" stroke-linejoin="round" /></svg>
                        </span>
                        <span class="text-[17px] font-bold text-ink-900">CargoTrace</span>
                    </div>
                </div>

                <h1 class="text-[22px] font-bold tracking-tight text-ink-900">Masuk ke akun</h1>
                <p class="mt-1 text-[13px] text-slate-500">Gunakan email dan kata sandi yang diberikan admin.</p>

                @if ($errors->any())
                    <div class="mt-5 rounded-md border border-red-200 bg-bad-50 px-3.5 py-2.5 text-[12.5px] font-medium text-bad-600">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="label">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="field @error('email') border-red-300 @enderror" placeholder="nama@perusahaan.com">
                    </div>
                    <div>
                        <label for="password" class="label">Kata sandi</label>
                        <input id="password" name="password" type="password" required autocomplete="current-password" class="field" placeholder="••••••••">
                    </div>
                    <label class="flex items-center gap-2 text-[12.5px] text-ink-500">
                        <input type="checkbox" name="remember" class="size-3.5 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        Ingat saya di perangkat ini
                    </label>
                    <button type="submit" class="btn-primary w-full py-2.5">Masuk</button>
                </form>

                <div class="mt-7 rounded-md border border-line bg-canvas p-3.5">
                    <p class="mb-2 text-[11px] font-semibold tracking-wide text-slate-500">AKUN DEMO</p>
                    <div class="space-y-1.5 text-[12px]">
                        @foreach ([['Admin', 'admin@cargotrace.test'], ['Operator', 'operator@cargotrace.test'], ['Customer', 'customer@cargotrace.test']] as [$role, $mail])
                            <button type="button" data-fill="{{ $mail }}"
                                    class="flex w-full items-center justify-between rounded border border-transparent px-2 py-1 text-left hover:border-line hover:bg-white">
                                <span class="font-medium text-ink-700">{{ $role }}</span>
                                <span class="font-mono text-[11px] text-slate-500">{{ $mail }}</span>
                            </button>
                        @endforeach
                    </div>
                    <p class="mt-2 text-[11px] text-slate-400">Kata sandi semua akun: <span class="font-mono font-semibold text-slate-600">password</span></p>
                </div>

                <p class="mt-6 text-center text-[12px] text-slate-400">
                    Punya nomor resi? <a href="{{ route('home') }}" class="font-semibold text-brand-600 hover:underline">Lacak tanpa login</a>
                </p>
            </div>
        </section>
    </div>

    <script>
        document.querySelectorAll('[data-fill]').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.getElementById('email').value = btn.dataset.fill;
                document.getElementById('password').value = 'password';
            });
        });
    </script>
</body>
</html>
