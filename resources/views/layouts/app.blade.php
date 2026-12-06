<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · CargoTrace</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='5' fill='%231b4ddb'/%3E%3Cpath d='M5 8l7-3.5L19 8v8l-7 3.5L5 16V8z' fill='none' stroke='white' stroke-width='1.5'/%3E%3Cpath d='M5 8l7 3.5L19 8M12 11.5V19' stroke='white' stroke-width='1.5' fill='none'/%3E%3C/svg%3E">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen">
    @include('layouts.partials.sidebar')

    <div class="lg:pl-[240px]">
        <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-line bg-white/95 px-4 backdrop-blur sm:px-6">
            <button id="sidebar-toggle" type="button" class="rounded p-1.5 text-ink-500 hover:bg-slate-100 lg:hidden" aria-label="Buka menu">
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" /></svg>
            </button>

            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-medium text-slate-400">@yield('breadcrumb', 'CargoTrace')</p>
                <h1 class="truncate text-[15px] leading-tight font-bold text-ink-900">@yield('title', 'Dashboard')</h1>
            </div>

            <div class="hidden items-center gap-2 sm:flex">
                <span class="chip-slate">{{ now()->translatedFormat('d M Y') }}</span>
                <span class="chip-blue">{{ auth()->user()->roleLabel() }}</span>
            </div>
        </header>

        <main class="mx-auto max-w-[1280px] px-4 py-6 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 flex items-start gap-2.5 rounded-md border border-emerald-200 bg-ok-50 px-4 py-3 text-[13px] text-ok-600">
                    <svg viewBox="0 0 24 24" class="mt-px size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m5 12.75 4.5 4.5L19 7.5" /></svg>
                    <span class="font-medium">{{ session('success') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-md border border-red-200 bg-bad-50 px-4 py-3 text-[13px] text-bad-600">
                    <p class="font-semibold">Periksa kembali isian berikut:</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="border-t border-line px-6 py-4 text-center text-[11.5px] text-slate-400">
            CargoTrace — UAS Mata Kuliah Pemrograman Web · {{ now()->year }}
        </footer>
    </div>

    @stack('scripts')
</body>
</html>
