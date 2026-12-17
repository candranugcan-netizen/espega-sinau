@extends('layouts.admin')

@section('page_title', 'Dashboard Tata Usaha')

@section('content')
<div class="space-y-6">

    <!-- Banner Tata Usaha -->
    <div class="bg-slate-900 rounded-3xl p-6 sm:p-8 text-white shadow-sm border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1.5">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand-500/20 border border-brand-400/30 text-[11px] font-bold uppercase tracking-wider text-brand-300">
                <i class="fa-solid fa-briefcase"></i>
                Panel Administrasi Tata Usaha
            </span>
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                Selamat Datang, {{ auth()->user()->nama_lengkap }}
            </h2>
            <p class="text-xs sm:text-sm text-slate-300 max-w-xl">
                Kelola administrasi siswa &amp; pegawai, buku induk alumni, warta sekolah, layanan permintaan guru, dan permohonan informasi publik.
            </p>
        </div>

        <div class="bg-white/10 border border-white/15 rounded-2xl px-4 py-3 text-left sm:text-right shrink-0">
            <div class="text-[11px] uppercase tracking-wider text-slate-300 font-semibold">Tahun Ajaran Aktif</div>
            <div class="text-base font-extrabold text-white mt-0.5">
                {{ $activeYear ? $activeYear->full_label : '-' }}
            </div>
            <div class="text-[11px] text-amber-300 font-mono mt-0.5">{{ now()->translatedFormat('d F Y') }}</div>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        <a href="{{ route('admin.users.siswa') }}" class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center gap-3.5 hover:border-brand-300 transition-colors">
            <div class="w-11 h-11 rounded-xl bg-blue-50 text-brand-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-user-graduate"></i>
            </div>
            <div>
                <div class="text-2xl font-extrabold text-slate-900 font-mono">{{ number_format($totalSiswaAktif) }}</div>
                <div class="text-xs font-semibold text-slate-500">Siswa Aktif</div>
            </div>
        </a>

        <a href="{{ route('admin.users.guru') }}" class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center gap-3.5 hover:border-brand-300 transition-colors">
            <div class="w-11 h-11 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-chalkboard-user"></i>
            </div>
            <div>
                <div class="text-2xl font-extrabold text-slate-900 font-mono">{{ number_format($totalPegawai) }}</div>
                <div class="text-xs font-semibold text-slate-500">Data Pegawai</div>
            </div>
        </a>

        <a href="{{ route('tu.layanan.index') }}" class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center gap-3.5 hover:border-amber-300 transition-colors">
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-print"></i>
            </div>
            <div>
                <div class="text-2xl font-extrabold {{ $pendingLayananGuru > 0 ? 'text-amber-600' : 'text-slate-900' }} font-mono">{{ number_format($pendingLayananGuru) }}</div>
                <div class="text-xs font-semibold text-slate-500">Layanan Guru Baru</div>
            </div>
        </a>

        <a href="{{ route('admin.permohonan.index') }}" class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center gap-3.5 hover:border-rose-300 transition-colors">
            <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-headset"></i>
            </div>
            <div>
                <div class="text-2xl font-extrabold {{ $pendingPermohonan > 0 ? 'text-rose-600' : 'text-slate-900' }} font-mono">{{ number_format($pendingPermohonan) }}</div>
                <div class="text-xs font-semibold text-slate-500">Info Pending</div>
            </div>
        </a>

        <a href="{{ route('admin.alumni.index') }}" class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center gap-3.5 hover:border-emerald-300 transition-colors col-span-2 sm:col-span-1">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <div>
                <div class="text-2xl font-extrabold text-slate-900 font-mono">{{ number_format($totalAlumni) }}</div>
                <div class="text-xs font-semibold text-slate-500">Total Alumni</div>
            </div>
        </a>
    </div>

    <!-- Dua Kolom: Antrean Layanan Guru & Permohonan Informasi -->
    <div class="grid lg:grid-cols-12 gap-6">
        <!-- Layanan Guru Terbaru -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-print text-brand-600"></i>
                    <h3 class="font-bold text-slate-900 text-sm">Antrean Layanan Guru Terbaru</h3>
                    @if($diprosesLayananGuru > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-brand-700 border border-blue-200">{{ $diprosesLayananGuru }} Diproses</span>
                    @endif
                </div>
                <a href="{{ route('tu.layanan.index') }}" class="text-xs font-bold text-brand-600 hover:text-brand-700">Kelola Semua</a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($layananTerbaru as $item)
                <div class="py-3 flex items-center justify-between gap-3">
                    <div class="min-w-0 space-y-0.5">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-slate-900 text-xs sm:text-sm truncate">{{ $item->judul }}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 shrink-0">{{ $item->jenis_label }}</span>
                        </div>
                        <div class="text-[11px] text-slate-500 flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-slate-700">{{ $item->guru->nama_lengkap ?? 'Guru' }}</span>
                            <span>•</span>
                            <span class="font-mono">{{ $item->nomor_layanan }}</span>
                            <span>•</span>
                            <span>{{ $item->created_at?->diffForHumans() }}</span>
                        </div>
                    </div>
                    <div class="shrink-0">
                        @if($item->status === 'pending')
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Menunggu</span>
                        @elseif($item->status === 'diproses')
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-brand-700 border border-blue-200">Diproses</span>
                        @elseif($item->status === 'selesai')
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Selesai</span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Ditolak</span>
                        @endif
                    </div>
                </div>
                @empty
                <div class="py-8 text-center text-xs text-slate-400">Belum ada permintaan layanan dari guru.</div>
                @endforelse
            </div>
        </div>

        <!-- Permohonan Informasi Publik Terbaru -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-headset text-brand-600"></i>
                    <h3 class="font-bold text-slate-900 text-sm">Permohonan Informasi Publik</h3>
                </div>
                <a href="{{ route('admin.permohonan.index') }}" class="text-xs font-bold text-brand-600 hover:text-brand-700">Lihat Semua</a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($permohonanTerbaru as $p)
                <div class="py-3 flex items-center justify-between gap-3">
                    <div class="min-w-0 space-y-0.5">
                        <div class="font-bold text-slate-900 text-xs truncate">{{ $p->subjek }}</div>
                        <div class="text-[11px] text-slate-500 truncate">{{ $p->nama_lengkap }} • {{ $p->nomor_laporan }}</div>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $p->status === 'pending' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-slate-100 text-slate-600' }}">
                        {{ ucfirst($p->status) }}
                    </span>
                </div>
                @empty
                <div class="py-8 text-center text-xs text-slate-400">Belum ada permohonan informasi publik.</div>
                @endforelse
            </div>
        </div>
    </div>

</div>
@endsection
