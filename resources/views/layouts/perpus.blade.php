@extends('layouts.app')

@push('styles')
<style>
    .sidebar-scroll {
        scrollbar-width: none;
        -ms-overflow-style: none;
    }
    .sidebar-scroll::-webkit-scrollbar {
        display: none;
    }
</style>
@endpush

@section('body')
<div class="flex h-screen overflow-hidden bg-slate-100">

    <!-- Sidebar Pengelola Perpustakaan Widya Mandala -->
    <aside id="perpusSidebar" class="w-64 bg-slate-900 text-slate-300 flex flex-col shrink-0 transition-all duration-300 z-40 fixed md:static inset-y-0 -left-64 md:left-0 shadow-xl md:shadow-none">
        <!-- Brand Header -->
        <div class="h-20 flex items-center gap-3 px-6 bg-slate-950 border-b border-slate-800/80 shrink-0">
            <img src="/assets/img/logo-espega.png" alt="Logo SMPN 3 Ngawen" class="w-10 h-10 object-contain shrink-0">
            <div class="min-w-0">
                <span class="block text-sm font-extrabold text-white tracking-tight leading-tight truncate">WIDYA MANDALA</span>
                <span class="block text-[10px] font-bold text-brand-400 tracking-widest uppercase">Pengelola Perpus</span>
            </div>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-1 overflow-y-auto px-4 py-5 space-y-1.5 text-sm font-medium sidebar-scroll">
            <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider px-3 mb-2">Utama</div>
            <a href="{{ route('perpus.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-colors {{ request()->routeIs('perpus.dashboard') ? 'bg-brand-600 text-white font-bold shadow-sm' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                <i class="fa-solid fa-gauge-high w-5 text-center"></i>
                <span>Dashboard Perpus</span>
            </a>

            <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider px-3 mt-5 mb-2">Katalog &amp; Koleksi</div>
            <a href="{{ route('perpus.books') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-colors {{ request()->routeIs('perpus.books*') ? 'bg-brand-600 text-white font-bold shadow-sm' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                <i class="fa-solid fa-book w-5 text-center"></i>
                <span>Bibliografi &amp; Buku</span>
            </a>

            <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider px-3 mt-5 mb-2">Layanan &amp; Sirkulasi</div>
            <a href="{{ route('perpus.circulation') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-colors {{ request()->routeIs('perpus.circulation*') ? 'bg-brand-600 text-white font-bold shadow-sm' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                <i class="fa-solid fa-arrows-rotate w-5 text-center"></i>
                <span>Sirkulasi Pinjam</span>
            </a>
            <a href="{{ route('perpus.members') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-colors {{ request()->routeIs('perpus.members*') ? 'bg-brand-600 text-white font-bold shadow-sm' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                <i class="fa-solid fa-users w-5 text-center"></i>
                <span>Anggota (Siswa &amp; Guru)</span>
            </a>
            <a href="{{ route('perpus.visitors') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-colors {{ request()->routeIs('perpus.visitors*') ? 'bg-brand-600 text-white font-bold shadow-sm' : 'hover:bg-slate-800 text-slate-400 hover:text-white' }}">
                <i class="fa-solid fa-clipboard-user w-5 text-center"></i>
                <span>Buku Tamu &amp; Laporan</span>
            </a>

            <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider px-3 mt-5 mb-2">Katalog Publik</div>
            <a href="{{ route('perpus.landing') }}" target="_blank" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-colors hover:bg-slate-800 text-slate-400 hover:text-white">
                <i class="fa-solid fa-magnifying-glass w-5 text-center"></i>
                <span>OPAC &amp; Rak Buku</span>
            </a>
        </nav>

        <!-- Sidebar Footer -->
        <div class="p-4 bg-slate-950 border-t border-slate-800/80 flex items-center justify-between gap-2.5 shrink-0">
            <div class="flex items-center gap-3 min-w-0 flex-1">
                <div class="w-9 h-9 rounded-xl bg-slate-800 text-brand-400 flex items-center justify-center font-bold text-sm shrink-0">
                    <i class="fa-solid fa-book-open-reader"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-bold text-white truncate">{{ auth()->user()->nama }}</div>
                    <div class="text-[10px] text-slate-400 truncate">Pustakawan</div>
                </div>
            </div>
            <a href="{{ route('logout') }}" class="w-8 h-8 shrink-0 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-slate-900 flex items-center justify-center transition-colors" title="Keluar">
                <i class="fa-solid fa-power-off text-sm"></i>
            </a>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="h-20 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3">
                <button type="button" onclick="togglePerpusSidebar()" class="md:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100">
                    <i class="fa-solid fa-bars text-lg"></i>
                </button>
                <h1 class="text-base sm:text-lg font-bold text-slate-900 truncate">@yield('page_title', 'Perpustakaan Widya Mandala')</h1>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('perpus.landing') }}" target="_blank" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition-colors">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                    <span>Lihat Halaman Perpus</span>
                </a>
                <span class="inline-flex items-center gap-1.5 text-xs text-brand-600 font-bold">
                    <span class="w-2 h-2 rounded-full bg-brand-600"></span>
                    Widya Mandala
                </span>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-4 sm:p-6 md:p-8">
            @yield('content')
        </main>
    </div>
</div>

<script>
    function togglePerpusSidebar() {
        const sb = document.getElementById('perpusSidebar');
        sb.classList.toggle('-left-64');
        sb.classList.toggle('left-0');
    }
</script>
@endsection
