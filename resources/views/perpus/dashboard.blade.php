@extends('layouts.perpus')

@section('page_title', 'Dashboard Perpustakaan Widya Mandala')

@section('content')
<div class="space-y-6">

    <!-- Welcome Banner -->
    <div class="bg-slate-900 text-white rounded-2xl p-6 sm:p-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1.5">
            <span class="inline-block px-2.5 py-0.5 rounded bg-brand-600 text-white text-[10px] font-bold uppercase tracking-wider">Perpustakaan Widya Mandala</span>
            <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">Selamat Datang, {{ auth()->user()->nama }}</h2>
            <p class="text-xs sm:text-sm text-slate-300 max-w-xl">Kelola katalog bibliografi, koleksi e-book baca online, keanggotaan siswa &amp; guru, serta layanan sirkulasi peminjaman buku SMP Negeri 3 Ngawen.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('perpus.books') }}" class="px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-500 text-white font-bold text-xs transition">
                <i class="fa-solid fa-book mr-1.5"></i> Kelola Buku
            </a>
            <a href="{{ route('perpus.circulation') }}" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs border border-slate-700 transition">
                <i class="fa-solid fa-arrows-rotate mr-1.5"></i> Sirkulasi
            </a>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Judul Buku</div>
            <div class="text-2xl font-extrabold text-slate-900 font-mono mt-1">{{ number_format($totalJudul) }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Katalog bibliografi</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Total Eksemplar</div>
            <div class="text-2xl font-extrabold text-brand-600 font-mono mt-1">{{ number_format($totalEksemplar) }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Stok koleksi fisik</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Buku Digital</div>
            <div class="text-2xl font-extrabold text-slate-900 font-mono mt-1">{{ number_format($totalDigital) }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Bisa dibaca online</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Anggota Aktif</div>
            <div class="text-2xl font-extrabold text-brand-600 font-mono mt-1">{{ number_format($totalAnggota) }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Siswa &amp; guru</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Sedang Dipinjam</div>
            <div class="text-2xl font-extrabold text-slate-900 font-mono mt-1">{{ number_format($pinjamanAktif) }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Transaksi aktif</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border {{ $pinjamanTerlambat > 0 ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200' }} shadow-sm">
            <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Terlambat</div>
            <div class="text-2xl font-extrabold {{ $pinjamanTerlambat > 0 ? 'text-rose-600' : 'text-slate-900' }} font-mono mt-1">{{ number_format($pinjamanTerlambat) }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Melewati jatuh tempo</div>
        </div>
    </div>

    <!-- Sirkulasi Terbaru & Buku Populer -->
    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-sm">Aktivitas Sirkulasi Terbaru</h3>
                <a href="{{ route('perpus.circulation') }}" class="text-xs font-bold text-brand-600 hover:underline">Lihat Semua</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-4 py-3">Peminjam</th>
                            <th class="px-4 py-3">Judul Buku</th>
                            <th class="px-4 py-3">Jatuh Tempo</th>
                            <th class="px-5 py-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentLoans as $loan)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-mono font-bold text-slate-700">{{ $loan->kode_transaksi }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $loan->member?->user?->nama_lengkap ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ Str::limit($loan->book?->judul ?? '-', 36) }}</td>
                            <td class="px-4 py-3 text-slate-500">{{ $loan->tanggal_jatuh_tempo?->format('d M Y') ?? '-' }}</td>
                            <td class="px-5 py-3 text-right">
                                @if($loan->status === 'dikembalikan')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">Dikembalikan</span>
                                @elseif($loan->is_overdue)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Terlambat</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-brand-50 text-brand-700 border border-brand-200">Dipinjam</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-400">Belum ada data transaksi sirkulasi.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-bold text-slate-900 text-sm">Koleksi Sering Dibaca</h3>
                <a href="{{ route('perpus.books') }}" class="text-xs font-bold text-brand-600 hover:underline">Katalog</a>
            </div>
            <div class="space-y-3">
                @forelse($popularBooks as $b)
                <div class="flex items-center gap-3 p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                    @if($b->cover)
                        <img src="{{ asset($b->cover) }}" alt="{{ $b->judul }}" class="w-10 h-14 object-cover rounded-lg border border-slate-200 shrink-0">
                    @else
                        <div class="w-10 h-14 rounded-lg bg-white border border-slate-200 text-brand-600 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-book"></i>
                        </div>
                    @endif
                    <div class="min-w-0 flex-1">
                        <div class="text-xs font-bold text-slate-900 truncate">{{ $b->judul }}</div>
                        <div class="text-[11px] text-slate-500 truncate">{{ $b->pengarang ?: 'Tanpa Pengarang' }}</div>
                        <div class="text-[10px] font-bold text-brand-600 mt-0.5">{{ $b->dibaca }}x dibaca online</div>
                    </div>
                </div>
                @empty
                <div class="py-6 text-center text-xs text-slate-400">Belum ada koleksi buku.</div>
                @endforelse
            </div>
        </div>
    </div>

</div>
@endsection
