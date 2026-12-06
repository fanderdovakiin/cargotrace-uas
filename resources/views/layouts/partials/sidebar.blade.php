@php
    $user = auth()->user();
    $nav = [
        ['label' => 'Ringkasan', 'items' => [
            ['route' => 'dashboard', 'title' => 'Dashboard', 'match' => 'dashboard', 'icon' => 'grid'],
        ]],
        ['label' => 'Operasional', 'items' => array_values(array_filter([
            ['route' => 'shipments.index', 'title' => 'Shipment', 'match' => 'shipments.*', 'icon' => 'box', 'show' => true],
            ['route' => 'carriers.index', 'title' => 'Carrier', 'match' => 'carriers.*', 'icon' => 'truck', 'show' => in_array($user?->role, ['admin', 'operator'])],
            ['route' => 'map.index', 'title' => 'Peta Pelacakan', 'match' => 'map.*', 'icon' => 'map', 'show' => true],
            ['route' => 'exceptions.index', 'title' => 'Exception', 'match' => 'exceptions.*', 'icon' => 'alert', 'show' => true],
        ], fn ($i) => $i['show'] ?? true))],
        ['label' => 'Analitik', 'items' => [
            ['route' => 'reports.index', 'title' => 'Laporan', 'match' => 'reports.*', 'icon' => 'chart'],
        ]],
        ['label' => 'Administrasi', 'items' => array_values(array_filter([
            ['route' => 'users.index', 'title' => 'Pengguna', 'match' => 'users.*', 'icon' => 'users', 'show' => $user?->isAdmin()],
        ], fn ($i) => $i['show'] ?? true))],
    ];
    $icons = [
        'grid' => 'M3.75 3.75h6v6h-6zM14.25 3.75h6v6h-6zM3.75 14.25h6v6h-6zM14.25 14.25h6v6h-6z',
        'box' => 'M21 7.5 12 2.25 3 7.5m18 0-9 5.25m9-5.25v9L12 21.75m0-9L3 7.5m9 5.25v9M3 7.5v9L12 21.75',
        'truck' => 'M4.5 17.25V5.25c0-.621.504-1.125 1.125-1.125H15v13.125H5.625c-.621 0-1.125-.504-1.125-1.125Zm10.5 0v.375c0 .621.504 1.125 1.125 1.125h2.25c.621 0 1.125-.504 1.125-1.125V15L15 9v8.25Zm0 0h3M7.5 15h1.5m1.5 0h1.5',
        'map' => 'M9 3.75 3.75 6v14.25L9 18l6 3 5.25-2.25V4.5L15 6.75 9 3.75Zm0 0v14.25m6-11.25V21',
        'alert' => 'M12 9v4.5m0 3v.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z',
        'chart' => 'M3.75 20.25h16.5M7.5 16.5v-4.5m4.5 4.5v-9m4.5 9v-6.75',
        'users' => 'M15 19.5a6 6 0 0 0-12 0M9 11.25a3.75 3.75 0 1 0 0-7.5 3.75 3.75 0 0 0 0 7.5Zm6.75 0a3 3 0 0 0 0-6M18 13.5a5.99 5.99 0 0 1 3 5.25',
    ];
@endphp

<aside id="sidebar" class="sidebar fixed inset-y-0 left-0 z-40 flex w-[240px] -translate-x-full flex-col bg-ink-900 transition-transform duration-200 lg:translate-x-0">
    <div class="flex h-14 shrink-0 items-center gap-2.5 border-b border-white/8 px-5">
        <span class="grid size-7 place-items-center rounded-md bg-brand-600">
            <svg viewBox="0 0 24 24" class="size-4 text-white" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5v-9Z" stroke-linejoin="round" />
                <path d="m3 7.5 9 4.5 9-4.5M12 12v9" stroke-linejoin="round" />
            </svg>
        </span>
        <div>
            <p class="text-[15px] leading-tight font-bold tracking-tight text-white">CargoTrace</p>
            <p class="text-[10.5px] leading-tight text-slate-400">Shipment tracking platform</p>
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-3">
        @foreach ($nav as $group)
            @if (count($group['items']))
                <p class="side-heading">{{ $group['label'] }}</p>
                @foreach ($group['items'] as $item)
                    <a href="{{ route($item['route']) }}"
                       class="side-link {{ request()->routeIs($item['match']) ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" class="size-[17px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                            <path d="{{ $icons[$item['icon']] }}" />
                        </svg>
                        {{ $item['title'] }}
                    </a>
                @endforeach
            @endif
        @endforeach
    </nav>

    <div class="shrink-0 border-t border-white/8 p-3">
        <div class="flex items-center gap-2.5 rounded-md px-2 py-1.5">
            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-brand-800 text-[12px] font-bold text-brand-100">
                {{ strtoupper(substr($user?->name ?? '?', 0, 2)) }}
            </span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-[12.5px] font-semibold text-white">{{ $user?->name }}</p>
                <p class="truncate text-[11px] text-slate-400">{{ strtolower($user?->roleLabel() ?? '') }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" title="Keluar" class="rounded p-1.5 text-slate-400 hover:bg-white/5 hover:text-white">
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
                        <path d="M15.75 9V5.25A1.5 1.5 0 0 0 14.25 3.75h-7.5A1.5 1.5 0 0 0 5.25 5.25v13.5a1.5 1.5 0 0 0 1.5 1.5h7.5a1.5 1.5 0 0 0 1.5-1.5V15m3-3H9m9 0-3-3m3 3-3 3" />
                    </svg>
                </button>
            </form>
        </div>
    </div>
</aside>

<div id="sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-ink-900/50 lg:hidden"></div>
