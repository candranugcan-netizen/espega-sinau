@extends('layouts.admin')

@section('page_title', 'Dashboard Kepala Sekolah')

@section('content')
<div class="space-y-6">

    <!-- Banner Eksekutif Kepala Sekolah -->
    <div class="bg-brand-900 rounded-3xl p-6 sm:p-8 text-white shadow-sm border border-brand-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1.5">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-[11px] font-bold uppercase tracking-wider text-amber-300">
                <i class="fa-solid fa-user-tie"></i>
                Portal Pimpinan Sekolah
            </span>
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                Selamat Datang, {{ auth()->user()->nama_lengkap }}
            </h2>
            <p class="text-xs sm:text-sm text-blue-100 max-w-xl">
                Ringkasan eksekutif kondisi akademik, peserta didik, tenaga pendidik, dan pelaksanaan asesmen SMP Negeri 3 Ngawen.
            </p>
        </div>

        <div class="bg-white/10 border border-white/15 rounded-2xl px-4 py-3 text-left sm:text-right shrink-0">
            <div class="text-[11px] uppercase tracking-wider text-blue-200 font-semibold">Tahun Ajaran Aktif</div>
            <div class="text-base font-extrabold text-white mt-0.5">
                {{ $activeYear ? $activeYear->full_label : '-' }}
            </div>
            <div class="text-[11px] text-amber-300 font-mono mt-0.5">{{ now()->translatedFormat('d F Y') }}</div>
        </div>
    </div>

    <!-- KPI Utama Sekolah -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-blue-50 text-brand-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-user-graduate"></i>
            </div>
            <div>
                <div class="text-2xl font-extrabold text-slate-900 font-mono">{{ number_format($totalSiswaAktif) }}</div>
                <div class="text-xs font-semibold text-slate-500">Siswa Aktif</div>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-chalkboard-user"></i>
            </div>
            <div>
                <div class="text-2xl font-extrabold text-slate-900 font-mono">{{ number_format($totalGuru + $totalTataUsaha) }}</div>
                <div class="text-xs font-semibold text-slate-500">Guru & TU</div>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-chalkboard"></i>
            </div>
            <div>
                <div class="text-2xl font-extrabold text-slate-900 font-mono">{{ number_format($totalRombel) }}</div>
                <div class="text-xs font-semibold text-slate-500">Rombel / Kelas</div>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-chart-line"></i>
            </div>
            <div>
                <div class="text-2xl font-extrabold text-emerald-600 font-mono">{{ number_format($avgNilai, 1) }}</div>
                <div class="text-xs font-semibold text-slate-500">Rata-rata Nilai</div>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center gap-3.5 col-span-2 sm:col-span-1">
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-award"></i>
            </div>
            <div>
                <div class="text-2xl font-extrabold text-slate-900 font-mono">{{ number_format($totalAlumni) }}</div>
                <div class="text-xs font-semibold text-slate-500">Total Alumni</div>
            </div>
        </div>
    </div>

    <!-- Ringkasan Pelaksanaan Ujian & Akademik -->
    <div class="grid lg:grid-cols-12 gap-6">
        <!-- Ringkasan Jadwal Ujian -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-file-signature text-brand-600"></i>
                    <h3 class="font-bold text-slate-900 text-sm">Ringkasan Pelaksanaan Ujian</h3>
                </div>
                <span class="text-xs font-semibold text-slate-500">{{ number_format($totalUjian) }} Total Ujian</span>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($ujianTerbaru as $ujian)
                <div class="py-3 flex items-center justify-between gap-3">
                    <div class="min-w-0 space-y-0.5">
                        <div class="font-bold text-slate-900 text-sm truncate">{{ $ujian->nama_ujian }}</div>
                        <div class="text-xs text-slate-500 flex flex-wrap items-center gap-2.5">
                            <span>{{ $ujian->subject->nama_mapel ?? 'Semua Mapel' }}</span>
                            <span>•</span>
                            <span>Kelas {{ $ujian->target_kelas }}</span>
                            <span>•</span>
                            <span>{{ $ujian->sessions_count }} Peserta</span>
                        </div>
                    </div>
                    <div class="shrink-0">
                        @if($ujian->status === 'sedang_berlangsung')
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                Berlangsung
                            </span>
                        @elseif($ujian->status === 'akan_datang')
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                Akan Datang
                            </span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                Selesai
                            </span>
                        @endif
                    </div>
                </div>
                @empty
                <div class="py-8 text-center text-xs text-slate-400">Belum ada jadwal ujian terdaftar.</div>
                @endforelse
            </div>
        </div>

        <!-- Ringkasan Akademik & Layanan -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
                <i class="fa-solid fa-layer-group text-brand-600"></i>
                <h3 class="font-bold text-slate-900 text-sm">Ikhtisar Akademik & Layanan</h3>
            </div>

            <div class="space-y-3 text-xs">
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                    <span class="text-slate-600 font-semibold">Mata Pelajaran Terdaftar</span>
                    <span class="font-mono font-extrabold text-slate-900 text-sm">{{ number_format($totalMapel) }}</span>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                    <span class="text-slate-600 font-semibold">Paket Bank Soal</span>
                    <span class="font-mono font-extrabold text-slate-900 text-sm">{{ number_format($totalBankSoal) }}</span>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                    <span class="text-slate-600 font-semibold">Sesi Ujian Selesai</span>
                    <span class="font-mono font-extrabold text-emerald-600 text-sm">{{ number_format($totalSesiSelesai) }}</span>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                    <span class="text-slate-600 font-semibold">Sesi Terblokir Saat Ini</span>
                    <span class="font-mono font-extrabold {{ $totalTerblokir > 0 ? 'text-rose-600' : 'text-slate-900' }} text-sm">{{ number_format($totalTerblokir) }}</span>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                    <span class="text-slate-600 font-semibold">Permohonan Informasi Pending</span>
                    <span class="font-mono font-extrabold {{ $pendingPermohonan > 0 ? 'text-amber-600' : 'text-slate-900' }} text-sm">{{ number_format($pendingPermohonan) }}</span>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
