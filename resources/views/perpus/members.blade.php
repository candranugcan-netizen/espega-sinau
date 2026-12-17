@extends('layouts.perpus')

@section('page_title', 'Anggota Perpustakaan (Siswa & Guru)')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-900">Kelola Anggota Perpustakaan Widya Mandala</h2>
            <p class="text-xs text-slate-500 mt-1">Data anggota terintegrasi otomatis dengan Data Siswa aktif dan Data Guru SMP Negeri 3 Ngawen.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('perpus.members.print_cards', request()->only(['q', 'tipe'])) }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-bold text-xs shadow-sm transition">
                <i class="fa-solid fa-id-card text-brand-600"></i>
                <span>Cetak Kartu QR</span>
            </a>
            <form action="{{ route('perpus.members.sync') }}" method="POST" onsubmit="return confirm('Daftarkan seluruh siswa aktif dan guru yang belum terdaftar sebagai anggota perpustakaan?')">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-sm transition">
                    <i class="fa-solid fa-arrows-rotate"></i>
                    <span>Sinkron Semua Siswa &amp; Pegawai</span>
                </button>
            </form>
            <button type="button" onclick="openModal('addMemberModal')" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-sm transition">
                <i class="fa-solid fa-user-plus"></i>
                <span>Tambah Anggota</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between">
            <span>{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
    @endif

    <!-- Stat Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Anggota Siswa</div>
            <div class="text-2xl font-extrabold text-brand-600 font-mono mt-1">{{ number_format($totalSiswaAnggota) }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Terdaftar dari data siswa</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Anggota Guru &amp; Pegawai</div>
            <div class="text-2xl font-extrabold text-slate-900 font-mono mt-1">{{ number_format($totalGuruAnggota) }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Terdaftar dari data pegawai</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm col-span-2 sm:col-span-1">
            <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Belum Terdaftar</div>
            <div class="text-2xl font-extrabold text-slate-900 font-mono mt-1">{{ number_format($unregisteredUsers->count()) }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Siswa/guru siap disinkron</div>
        </div>
    </div>

    <!-- Filter -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('perpus.members') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, nomor anggota, NIS, kelas..." class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none">
            <select name="tipe" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                <option value="">Semua Tipe (Siswa &amp; Pegawai)</option>
                <option value="siswa" {{ request('tipe') == 'siswa' ? 'selected' : '' }}>Anggota Siswa</option>
                <option value="guru" {{ request('tipe') == 'guru' ? 'selected' : '' }}>Anggota Guru &amp; Pegawai</option>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs">Cari</button>
                @if(request()->hasAny(['q', 'tipe']))
                    <a href="{{ route('perpus.members') }}" class="py-2 px-3 rounded-xl border border-slate-200 text-slate-600 font-bold text-xs">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Anggota -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">No. Anggota</th>
                        <th class="px-4 py-3">Nama Lengkap</th>
                        <th class="px-4 py-3">Tipe &amp; Identitas</th>
                        <th class="px-4 py-3">Pinjaman Aktif</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($members as $m)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5 font-mono font-bold text-brand-700">{{ $m->nomor_anggota }}</td>
                        <td class="px-4 py-3.5 font-bold text-slate-900">{{ $m->user?->nama_lengkap ?? '-' }}</td>
                        <td class="px-4 py-3.5">
                            @if($m->tipe_anggota === 'guru' || $m->tipe_anggota === 'pegawai')
                                @php
                                    $pegawaiLabel = $m->user?->isKepalaSekolah() ? 'Kepala Sekolah' : ($m->user?->isTataUsaha() ? 'Tata Usaha' : ($m->user?->isPerpustakaan() ? 'Perpustakaan' : ($m->user?->isAdmin() ? 'Admin' : 'Guru')));
                                @endphp
                                <span class="px-2 py-0.5 rounded bg-slate-900 text-white text-[10px] font-bold uppercase">{{ $pegawaiLabel }}</span>
                                <span class="ml-1 text-slate-500 font-mono text-[11px]">{{ $m->user?->nip ?: $m->user?->username }}</span>
                            @else
                                <span class="px-2 py-0.5 rounded bg-brand-50 text-brand-700 border border-brand-200 text-[10px] font-bold uppercase">Siswa</span>
                                <span class="ml-1 text-slate-500 font-mono text-[11px]">NIS: {{ $m->user?->nis ?: $m->user?->username }} &bull; {{ $m->user?->kelas ?: '-' }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 font-mono font-bold text-slate-700">{{ $m->active_loans_count }} buku</td>
                        <td class="px-4 py-3.5">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $m->status === 'aktif' ? 'bg-brand-50 text-brand-700 border-brand-200' : 'bg-slate-100 text-slate-500 border-slate-200' }}">
                                {{ ucfirst($m->status) }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('perpus.members.print_cards', ['member_id' => $m->id]) }}" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-brand-700 font-bold text-[11px] transition" title="Cetak Kartu QR Anggota">
                                    <i class="fa-solid fa-qrcode mr-1"></i>Kartu
                                </a>
                                <form action="{{ route('perpus.members.toggle', $m) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition">
                                        {{ $m->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                <form action="{{ route('perpus.members.destroy', $m) }}" method="POST" onsubmit="return confirm('Hapus keanggotaan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[11px] transition">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada anggota terdaftar. Klik <strong>Sinkron Semua Siswa &amp; Guru</strong> untuk mendaftarkan otomatis.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($members->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $members->links() }}</div>
        @endif
    </div>

</div>

<!-- Modal Tambah Anggota -->
<div id="addMemberModal" class="modal-overlay fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true">
    <div class="modal-dialog bg-white rounded-3xl p-6 sm:p-7 max-w-lg w-full shadow-2xl space-y-5 my-auto relative border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="font-extrabold text-slate-900 text-base">Tambah Anggota Perpustakaan</h3>
            <button type="button" onclick="closeModal('addMemberModal')" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form action="{{ route('perpus.members.store') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Pilih Siswa / Guru <span class="text-rose-500">*</span></label>
                <select name="user_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    <option value="">-- Pilih dari Data Siswa / Pegawai --</option>
                    @foreach($unregisteredUsers as $u)
                        @php
                            $uRoleLabel = $u->isSiswa() ? ('SISWA ' . ($u->kelas ?: '')) : strtoupper(str_replace('_', ' ', (string) ($u->role?->nama_role ?? 'GURU')));
                        @endphp
                        <option value="{{ $u->id }}">
                            [{{ $uRoleLabel }}] {{ $u->nama_lengkap }} ({{ $u->nis ?: $u->username }})
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-400 mt-1">Atau gunakan tombol <strong>Sinkron Semua Siswa &amp; Guru</strong> untuk mendaftarkan semuanya sekaligus.</p>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('addMemberModal')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold">Daftarkan Anggota</button>
            </div>
        </form>
    </div>
</div>
@endsection
