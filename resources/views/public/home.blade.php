<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lacak kiriman · CargoTrace</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='5' fill='%231b4ddb'/%3E%3Cpath d='M5 8l7-3.5L19 8v8l-7 3.5L5 16V8z' fill='none' stroke='white' stroke-width='1.5'/%3E%3C/svg%3E">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white">
    <header class="border-b border-line">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-5">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <span class="grid size-8 place-items-center rounded-md bg-brand-600">
                    <svg viewBox="0 0 24 24" class="size-[18px]" fill="none" stroke="white" stroke-width="1.8"><path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5v-9Z" stroke-linejoin="round" /><path d="m3 7.5 9 4.5 9-4.5M12 12v9" stroke-linejoin="round" /></svg>
                </span>
                <span class="text-[17px] font-bold tracking-tight text-ink-900">CargoTrace</span>
            </a>
            <nav class="flex items-center gap-4 text-[13px] font-medium">
                <a href="#cara-kerja" class="hidden text-ink-500 hover:text-ink-900 sm:block">Cara kerja</a>
                <a href="{{ route('login') }}" class="rounded-md border border-line px-3.5 py-1.5 text-ink-700 hover:bg-slate-50">Masuk staf</a>
            </nav>
        </div>
    </header>

    <main>
        {{-- Hero dengan input resi --}}
        <section class="relative overflow-hidden bg-ink-900">
            <div class="pointer-events-none absolute inset-0 opacity-[0.13]"
                 style="background-image:linear-gradient(rgba(255,255,255,.4) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.4) 1px,transparent 1px);background-size:56px 56px"></div>
            <div class="pointer-events-none absolute -top-40 right-0 size-[480px] rounded-full bg-brand-600/25 blur-3xl"></div>

            <div class="relative mx-auto max-w-6xl px-5 py-16 sm:py-24">
                <div class="max-w-2xl">
                    <p class="mb-4 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1 text-[11.5px] font-medium text-slate-200">
                        <span class="size-1.5 rounded-full bg-emerald-400"></span>
                        Melayani 12 kota · 3 jenis layanan
                    </p>
                    <h1 class="text-[34px] leading-[1.12] font-bold tracking-tight text-white sm:text-[44px]">
                        Lacak kiriman Anda<br>sampai ke titik terakhir.
                    </h1>
                    <p class="mt-4 max-w-lg text-[14.5px] leading-relaxed text-slate-300">
                        Masukkan nomor resi untuk melihat posisi terkini, riwayat perjalanan,
                        estimasi tiba, dan kendala yang sedang ditangani.
                    </p>

                    <form method="POST" action="{{ route('track.lookup') }}" class="mt-7 max-w-xl">
                        @csrf
                        <div class="flex flex-col gap-2 rounded-lg bg-white p-1.5 shadow-xl shadow-ink-900/40 sm:flex-row">
                            <input name="tracking_number" value="{{ old('tracking_number') }}" required
                                   placeholder="Contoh: CTR-261129-A1B2C"
                                   class="min-w-0 flex-1 rounded-md px-3.5 py-2.5 font-mono text-[14px] text-ink-900 uppercase placeholder:font-sans placeholder:normal-case placeholder:text-slate-400 focus:outline-none">
                            <button class="btn-primary px-6 py-2.5">Lacak resi</button>
                        </div>
                        @error('tracking_number')
                            <p class="mt-2 text-[12.5px] font-medium text-red-300">{{ $message }}</p>
                        @enderror
                    </form>

                    <p class="mt-3 text-[11.5px] text-slate-400">
                        Belum punya resi? Coba demo:
                        @php $demo = \App\Models\Shipment::orderByDesc('id')->value('tracking_number'); @endphp
                        @if ($demo)
                            <button type="button" data-demo="{{ $demo }}" class="font-mono font-semibold text-brand-200 underline decoration-brand-400/50 underline-offset-2 hover:text-white">{{ $demo }}</button>
                        @endif
                    </p>
                </div>
            </div>
        </section>

        {{-- Alur layanan --}}
        <section id="cara-kerja" class="mx-auto max-w-6xl px-5 py-16">
            <div class="grid gap-10 lg:grid-cols-[280px_1fr]">
                <div>
                    <h2 class="text-[24px] leading-tight font-bold tracking-tight text-ink-900">Yang bisa Anda pantau</h2>
                    <p class="mt-2 text-[13px] leading-relaxed text-slate-500">
                        Setiap perubahan status dicatat oleh tim logistik beserta lokasi dan waktunya,
                        sehingga riwayat perjalanan dapat diaudit kembali.
                    </p>
                </div>

                <ol class="grid gap-px overflow-hidden rounded-lg border border-line bg-line sm:grid-cols-2">
                    @foreach ([
                        ['01', 'Posisi terkini', 'Kota dan hub terakhir tempat paket dicatat.'],
                        ['02', 'Riwayat perjalanan', 'Seluruh event tracking, dari penjemputan sampai diterima.'],
                        ['03', 'Estimasi tiba', 'ETA dengan penanda sisa waktu atau keterlambatan.'],
                        ['04', 'Kendala pengiriman', 'Cuaca, bea cukai, kendaraan, hingga alamat yang tidak ditemukan.'],
                    ] as [$num, $title, $desc])
                        <li class="bg-white p-5">
                            <span class="font-mono text-[11px] font-semibold text-brand-600">{{ $num }}</span>
                            <h3 class="mt-1.5 text-[14px] font-bold text-ink-900">{{ $title }}</h3>
                            <p class="mt-1 text-[12.5px] leading-relaxed text-slate-500">{{ $desc }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section class="border-t border-line bg-canvas">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-5 py-8">
                <div>
                    <p class="text-[13px] font-bold text-ink-900">Staf logistik?</p>
                    <p class="text-[12px] text-slate-500">Masuk untuk mengelola shipment, tracking, dan exception.</p>
                </div>
                <a href="{{ route('login') }}" class="btn-primary">Masuk ke dashboard</a>
            </div>
        </section>
    </main>

    <footer class="border-t border-line px-5 py-5 text-center text-[11.5px] text-slate-400">
        CargoTrace · UAS Pemrograman Web · Laravel + Leaflet + OpenStreetMap
    </footer>

    <script>
        document.querySelectorAll('[data-demo]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = document.querySelector('input[name="tracking_number"]');
                input.value = btn.dataset.demo;
                input.focus();
            });
        });
    </script>
</body>
</html>
