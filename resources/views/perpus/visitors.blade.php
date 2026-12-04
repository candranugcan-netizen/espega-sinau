@extends('layouts.perpus')

@section('page_title', 'Buku Tamu, Rekap Pengunjung & Export PDF')

@section('content')
<div class="space-y-6">

    <!-- Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-900">Buku Tamu &amp; Rekap Aktivitas Perpustakaan</h2>
            <p class="text-xs text-slate-500 mt-1">Catat kunjungan tamu secara manual atau pantau isian mandiri dari halaman perpustakaan, serta ekspor laporan PDF.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('perpus.reports.pdf', ['tanggal_mulai' => $startDate, 'tanggal_selesai' => $endDate, 'tipe' => $tipe, 'jenis' => 'semua']) }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-sm transition">
                <i class="fa-solid fa-file-pdf text-rose-400"></i>
                <span>Export PDF Lengkap</span>
            </a>
            <button type="button" onclick="openModal('addVisitModal')" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-sm transition">
                <i class="fa-solid fa-plus"></i>
                <span>Catat Pengunjung Manual</span>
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

    <!-- Filter Periode -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('perpus.visitors') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Tanggal Mulai</label>
                <input type="date" name="tanggal_mulai" value="{{ $startDate }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Tanggal Selesai</label>
                <input type="date" name="tanggal_selesai" value="{{ $endDate }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Kategori Pengunjung</label>
                <select name="tipe" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    <option value="">Semua (Siswa, Guru &amp; Tamu)</option>
                    <option value="siswa" {{ $tipe === 'siswa' ? 'selected' : '' }}>Siswa</option>
                    <option value="guru" {{ $tipe === 'guru' ? 'selected' : '' }}>Guru</option>
                    <option value="tamu" {{ $tipe === 'tamu' ? 'selected' : '' }}>Tamu Umum</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 py-2 px-4 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs">Terapkan</button>
                <a href="{{ route('perpus.visitors') }}" class="py-2 px-3 rounded-xl border border-slate-200 text-slate-600 font-bold text-xs">Reset</a>
            </div>
        </form>
    </div>

    <!-- Stat Cards + Export Per Kategori -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center justify-between gap-3">
            <div>
                <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Jumlah Pengunjung</div>
                <div class="text-2xl font-extrabold text-brand-600 font-mono mt-1">{{ number_format($totalPengunjung) }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Tercatat di buku tamu</div>
            </div>
            <a href="{{ route('perpus.reports.pdf', ['tanggal_mulai' => $startDate, 'tanggal_selesai' => $endDate, 'tipe' => $tipe, 'jenis' => 'pengunjung']) }}" target="_blank" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] shrink-0 transition" title="Export PDF Pengunjung">
                <i class="fa-solid fa-file-pdf text-rose-600 mr-1"></i> PDF
            </a>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center justify-between gap-3">
            <div>
                <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Jumlah Peminjam Buku</div>
                <div class="text-2xl font-extrabold text-slate-900 font-mono mt-1">{{ number_format($totalPeminjam) }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Transaksi sirkulasi</div>
            </div>
            <a href="{{ route('perpus.reports.pdf', ['tanggal_mulai' => $startDate, 'tanggal_selesai' => $endDate, 'tipe' => $tipe, 'jenis' => 'peminjam']) }}" target="_blank" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] shrink-0 transition" title="Export PDF Peminjam">
                <i class="fa-solid fa-file-pdf text-rose-600 mr-1"></i> PDF
            </a>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center justify-between gap-3">
            <div>
                <div class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Jumlah Pembaca E-Book</div>
                <div class="text-2xl font-extrabold text-brand-600 font-mono mt-1">{{ number_format($totalPembacaEbook) }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Aktivitas baca online</div>
            </div>
            <a href="{{ route('perpus.reports.pdf', ['tanggal_mulai' => $startDate, 'tanggal_selesai' => $endDate, 'tipe' => $tipe, 'jenis' => 'ebook']) }}" target="_blank" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] shrink-0 transition" title="Export PDF Pembaca E-Book">
                <i class="fa-solid fa-file-pdf text-rose-600 mr-1"></i> PDF
            </a>
        </div>
    </div>

    <!-- Tabel Buku Tamu / Pengunjung -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-sm">Daftar Pengunjung / Buku Tamu</h3>
            <span class="text-xs text-slate-400">{{ $totalPengunjung }} kunjungan</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-4 py-3">Nama Pengunjung</th>
                        <th class="px-4 py-3">Kategori &amp; Identitas</th>
                        <th class="px-4 py-3">Keperluan</th>
                        <th class="px-4 py-3">Sumber</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($visits as $v)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5 text-slate-600 font-mono text-[11px]">{{ $v->visited_at ? $v->visited_at->format('d M Y, H:i') : '-' }}</td>
                        <td class="px-4 py-3.5 font-bold text-slate-900">{{ $v->nama_pengunjung }}</td>
                        <td class="px-4 py-3.5">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $v->tipe_pengunjung === 'guru' ? 'bg-slate-900 text-white' : ($v->tipe_pengunjung === 'siswa' ? 'bg-brand-50 text-brand-700 border border-brand-200' : 'bg-slate-100 text-slate-700') }}">
                                {{ $v->tipe_pengunjung }}
                            </span>
                            @if($v->identitas)
                                <span class="ml-1 text-[11px] text-slate-500 font-mono">{{ $v->identitas }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-slate-700">{{ $v->keperluan }}</td>
                        <td class="px-4 py-3.5 text-[11px] text-slate-500 capitalize">{{ $v->sumber }}</td>
                        <td class="px-5 py-3.5 text-right">
                            <form action="{{ route('perpus.visitors.destroy', $v) }}" method="POST" onsubmit="return confirm('Hapus catatan kunjungan ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[11px]">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-5 py-8 text-center text-slate-400">Belum ada data pengunjung pada periode ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($visits->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $visits->links() }}</div>
        @endif
    </div>

    <!-- Rekap Peminjam & Pembaca E-Book -->
    <div class="grid lg:grid-cols-2 gap-6">
        <!-- Ringkasan Peminjam Buku -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-sm">Rekap Peminjam Buku ({{ $totalPeminjam }})</h3>
                <a href="{{ route('perpus.circulation') }}" class="text-xs font-bold text-brand-600 hover:underline">Sirkulasi</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2.5">Peminjam</th>
                            <th class="px-4 py-2.5">Buku</th>
                            <th class="px-4 py-2.5 text-right">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($loans as $l)
                        <tr>
                            <td class="px-4 py-2.5 font-bold text-slate-900">{{ $l->member?->user?->nama_lengkap ?? '-' }}</td>
                            <td class="px-4 py-2.5 text-slate-600">{{ Str::limit($l->book?->judul ?? '-', 30) }}</td>
                            <td class="px-4 py-2.5 text-right text-slate-500 font-mono text-[11px]">{{ $l->tanggal_pinjam?->format('d/m/y') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="px-4 py-6 text-center text-slate-400">Belum ada peminjaman pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Ringkasan Pembaca E-Book -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-sm">Rekap Pembaca E-Book Online ({{ $totalPembacaEbook }})</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-2.5">Pembaca</th>
                            <th class="px-4 py-2.5">Judul E-Book</th>
                            <th class="px-4 py-2.5 text-right">Waktu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($ebookReads as $r)
                        <tr>
                            <td class="px-4 py-2.5">
                                <div class="font-bold text-slate-900">{{ $r->nama_pembaca }}</div>
                                <div class="text-[10px] text-slate-400 uppercase">{{ $r->tipe_pembaca }} {{ $r->identitas ? '• '.$r->identitas : '' }}</div>
                            </td>
                            <td class="px-4 py-2.5 text-slate-600">{{ Str::limit($r->book?->judul ?? '-', 30) }}</td>
                            <td class="px-4 py-2.5 text-right text-slate-500 font-mono text-[11px]">{{ $r->read_at?->format('d/m/y H:i') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="px-4 py-6 text-center text-slate-400">Belum ada aktivitas baca e-book pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- Modal Catat Pengunjung Manual -->
<div id="addVisitModal" class="modal-overlay fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true">
    <div class="modal-dialog bg-white rounded-3xl p-6 sm:p-7 max-w-lg w-full shadow-2xl space-y-5 my-auto relative border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="font-extrabold text-slate-900 text-base">Catat Pengunjung Manual (Buku Tamu)</h3>
            <button type="button" onclick="closeModal('addVisitModal')" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form action="{{ route('perpus.visitors.store') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Pilih dari Data Siswa / Guru (Opsional)</label>
                <select name="user_id" id="manual_visit_user_id" onchange="toggleManualGuestFields(this)" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    <option value="">-- Atau Input Tamu Umum / Manual di Bawah --</option>
                    @foreach($eligibleUsers as $u)
                        <option value="{{ $u->id }}">
                            [{{ $u->role_id === 2 ? 'GURU' : 'SISWA ' . ($u->kelas ?: '') }}] {{ $u->nama_lengkap }} ({{ $u->nis ?: $u->username }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div id="manualGuestFields" class="space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 uppercase mb-1">Nama Pengunjung</label>
                        <input type="text" name="nama_pengunjung" placeholder="Nama lengkap pengunjung" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 uppercase mb-1">Kategori</label>
                        <select name="tipe_pengunjung" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                            <option value="siswa">Siswa</option>
                            <option value="guru">Guru</option>
                            <option value="tamu">Tamu Umum</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Identitas / Kelas / Instansi (Opsional)</label>
                    <input type="text" name="identitas" placeholder="Contoh: 8A / Wali Murid / Pengawas" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Keperluan Kunjungan <span class="text-rose-500">*</span></label>
                <select name="keperluan" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    <option value="Membaca di Tempat">Membaca di Tempat</option>
                    <option value="Meminjam Buku">Meminjam Buku</option>
                    <option value="Mengembalikan Buku">Mengembalikan Buku</option>
                    <option value="Mengerjakan Tugas / Belajar">Mengerjakan Tugas / Belajar</option>
                    <option value="Kunjungan Tamu / Lainnya">Kunjungan Tamu / Lainnya</option>
                </select>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('addVisitModal')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold">Simpan Kunjungan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleManualGuestFields(selectEl) {
        const box = document.getElementById('manualGuestFields');
        if (selectEl.value) {
            box.classList.add('opacity-50');
        } else {
            box.classList.remove('opacity-50');
        }
    }
</script>
@endsection
