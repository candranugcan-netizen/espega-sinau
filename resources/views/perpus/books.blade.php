@extends('layouts.perpus')

@section('page_title', 'Bibliografi & Koleksi Buku')

@section('content')
<div class="space-y-6">

    <!-- Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-900">Katalog Bibliografi &amp; Koleksi Digital</h2>
            <p class="text-xs text-slate-500 mt-1">Kelola data bibliografi, penempatan rak buku, sampul WebP, dan unggah file PDF/teks untuk baca online.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('perpus.books.print_labels', request()->only(['q', 'kategori', 'rak'])) }}" target="_blank" class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-sm transition">
                <i class="fa-solid fa-tag text-amber-600"></i>
                <span>Label Buku (5x3)</span>
            </a>
            <a href="{{ route('perpus.books.print_qr_labels', request()->only(['q', 'kategori', 'rak'])) }}" target="_blank" class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-sm transition">
                <i class="fa-solid fa-qrcode text-brand-600"></i>
                <span>QR Buku (4x4)</span>
            </a>
            <a href="{{ route('perpus.books.export', request()->only(['q', 'kategori', 'rak'])) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition">
                <i class="fa-solid fa-file-export"></i>
                <span>Export Excel</span>
            </a>
            <button type="button" onclick="openModal('importBookModal')" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-sm transition">
                <i class="fa-solid fa-file-excel text-emerald-600"></i>
                <span>Import Excel</span>
            </button>
            <button type="button" onclick="openModal('addBookModal')" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-sm transition">
                <i class="fa-solid fa-plus"></i>
                <span>Tambah Buku Baru</span>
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

    <!-- Filter Bar -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('perpus.books') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari judul, pengarang, kode, ISBN..." class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none">
            <select name="kategori" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                <option value="">Semua Kategori</option>
                @foreach($kategoris as $kat)
                    <option value="{{ $kat }}" {{ request('kategori') == $kat ? 'selected' : '' }}>{{ $kat }}</option>
                @endforeach
            </select>
            <select name="rak" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                <option value="">Semua Rak Buku</option>
                @foreach($raks as $r)
                    <option value="{{ $r }}" {{ request('rak') == $r ? 'selected' : '' }}>{{ $r }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 py-2 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs">Cari</button>
                @if(request()->hasAny(['q', 'kategori', 'rak']))
                    <a href="{{ route('perpus.books') }}" class="py-2 px-3 rounded-xl border border-slate-200 text-slate-600 font-bold text-xs">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Bibliografi -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Buku &amp; Bibliografi</th>
                        <th class="px-4 py-3">Kode / ISBN</th>
                        <th class="px-4 py-3">Kategori &amp; Rak</th>
                        <th class="px-4 py-3">Stok</th>
                        <th class="px-4 py-3">Format Digital</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($books as $book)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                @if($book->cover)
                                    <img src="{{ asset($book->cover) }}" alt="{{ $book->judul }}" class="w-10 h-14 object-cover rounded-lg border border-slate-200 shrink-0">
                                @else
                                    <div class="w-10 h-14 rounded-lg bg-slate-100 border border-slate-200 text-slate-400 flex items-center justify-center shrink-0">
                                        <i class="fa-solid fa-book"></i>
                                    </div>
                                @endif
                                <div>
                                    <div class="font-bold text-slate-900 text-sm">{{ $book->judul }}</div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ $book->pengarang ?: 'Pengarang tidak dicatat' }}
                                        @if($book->penerbit) &bull; {{ $book->penerbit }} @endif
                                        @if($book->tahun_terbit) ({{ $book->tahun_terbit }}) @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3.5 font-mono text-[11px] text-slate-700">
                            <div>Kode: <strong>{{ $book->kode_buku ?: '-' }}</strong></div>
                            <div class="text-slate-400">ISBN: {{ $book->isbn ?: '-' }}</div>
                        </td>
                        <td class="px-4 py-3.5">
                            <span class="px-2 py-0.5 rounded bg-brand-50 text-brand-700 font-bold text-[10px] border border-brand-200">{{ $book->kategori }}</span>
                            <div class="text-[11px] text-slate-600 mt-1"><i class="fa-solid fa-layer-group text-slate-400 mr-1"></i>{{ $book->rak }}</div>
                        </td>
                        <td class="px-4 py-3.5 font-mono">
                            <span class="font-bold {{ $book->stok_tersedia > 0 ? 'text-brand-700' : 'text-rose-600' }}">{{ $book->stok_tersedia }}</span>
                            <span class="text-slate-400">/ {{ $book->stok }}</span>
                        </td>
                        <td class="px-4 py-3.5">
                            @if($book->has_digital)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-brand-50 text-brand-700 border border-brand-200">
                                    <i class="fa-solid fa-tablet-screen-button mr-1"></i>Baca Online
                                </span>
                            @else
                                <span class="text-[11px] text-slate-400">Cetak Saja</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('perpus.books.print_labels', ['book_id' => $book->id]) }}" target="_blank" class="px-2 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 font-bold text-[11px] transition" title="Cetak Label Buku 5x3 cm">
                                    <i class="fa-solid fa-tag"></i>
                                </a>
                                <a href="{{ route('perpus.books.print_qr_labels', ['book_id' => $book->id]) }}" target="_blank" class="px-2 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-brand-700 font-bold text-[11px] transition" title="Cetak QR Buku 4x4 cm">
                                    <i class="fa-solid fa-qrcode"></i>
                                </a>
                                <button type="button" onclick='openEditBookModal(@json($book))' class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition">
                                    Edit
                                </button>
                                <form action="{{ route('perpus.books.destroy', $book) }}" method="POST" onsubmit="return confirm('Hapus buku ini dari katalog?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[11px] transition">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada koleksi buku. Klik <strong>Tambah Buku Baru</strong> untuk mengisi katalog.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($books->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $books->links() }}</div>
        @endif
    </div>

</div>

<!-- Modal Import Excel Buku -->
<div id="importBookModal" class="modal-overlay fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true">
    <div class="modal-dialog bg-white rounded-3xl p-6 sm:p-7 max-w-lg w-full shadow-2xl space-y-5 my-auto relative border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h3 class="font-extrabold text-slate-900 text-base">Import Koleksi Buku dari Excel</h3>
                <p class="text-[11px] text-slate-500">Unggah file .xlsx atau .csv sesuai format template Widya Mandala.</p>
            </div>
            <button type="button" onclick="closeModal('importBookModal')" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5 text-xs">
            <div class="font-bold text-slate-800">Urutan Kolom Excel:</div>
            <p class="text-[11px] text-slate-600 leading-relaxed">
                1. Kode Buku &bull; 2. ISBN &bull; 3. <strong>Judul Buku (Wajib)</strong> &bull; 4. Pengarang &bull; 5. Penerbit &bull; 6. Tahun Terbit &bull; 7. Kategori &bull; 8. Lokasi Rak &bull; 9. Stok &bull; 10. Sinopsis
            </p>
            <div>
                <a href="{{ route('perpus.books.template') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-brand-700 font-bold text-[11px] transition">
                    <i class="fa-solid fa-download"></i>
                    <span>Download Template Excel (.xlsx)</span>
                </a>
            </div>
        </div>

        <form action="{{ route('perpus.books.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1.5">Pilih File Excel / CSV <span class="text-rose-500">*</span></label>
                <input type="file" name="file_excel" accept=".xlsx,.xls,.csv" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50">
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('importBookModal')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold flex items-center gap-1.5">
                    <i class="fa-solid fa-file-import"></i>
                    <span>Mulai Import</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Buku -->
<div id="addBookModal" class="modal-overlay fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true">
    <div class="modal-dialog bg-white rounded-3xl p-6 sm:p-7 max-w-2xl w-full shadow-2xl space-y-5 my-auto relative border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="font-extrabold text-slate-900 text-base">Tambah Koleksi / Bibliografi Buku</h3>
            <button type="button" onclick="closeModal('addBookModal')" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form action="{{ route('perpus.books.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Judul Buku <span class="text-rose-500">*</span></label>
                <input type="text" name="judul" required placeholder="Contoh: Laskar Pelangi / Matematika Kelas VIII" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Kode / No. Panggil</label>
                    <input type="text" name="kode_buku" placeholder="Misal: 813.HIR.l" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 font-mono focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">ISBN</label>
                    <input type="text" name="isbn" placeholder="978-xxx-xxx" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 font-mono focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <label class="block font-bold text-slate-700 uppercase mb-1">Tahun Terbit</label>
                    <input type="text" name="tahun_terbit" placeholder="2024" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 font-mono focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Pengarang / Penulis</label>
                    <input type="text" name="pengarang" placeholder="Nama pengarang" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Penerbit</label>
                    <input type="text" name="penerbit" placeholder="Nama penerbit" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Kategori <span class="text-rose-500">*</span></label>
                    <input type="text" name="kategori" required value="Pelajaran" placeholder="Pelajaran / Fiksi / Referensi" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Lokasi Rak <span class="text-rose-500">*</span></label>
                    <input type="text" name="rak" required value="Rak A - Umum" placeholder="Rak A / Rak Fiksi" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Jumlah Eksemplar <span class="text-rose-500">*</span></label>
                    <input type="number" name="stok" min="0" value="5" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 font-mono font-bold focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Sampul Buku (Otomatis WebP)</label>
                    <input type="file" name="cover" accept="image/*" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">File E-Book PDF (Baca Online)</label>
                    <input type="file" name="file_pdf" accept="application/pdf" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Sinopsis / Deskripsi Singkat</label>
                <textarea name="deskripsi" rows="2" placeholder="Ringkasan isi buku..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none"></textarea>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Konten Teks Baca Online (Opsional jika tanpa PDF)</label>
                <textarea name="konten_online" rows="3" placeholder="Tuliskan materi/isi bacaan online jika buku berbentuk teks..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('addBookModal')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold">Simpan Koleksi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Buku -->
<div id="editBookModal" class="modal-overlay fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true">
    <div class="modal-dialog bg-white rounded-3xl p-6 sm:p-7 max-w-2xl w-full shadow-2xl space-y-5 my-auto relative border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="font-extrabold text-slate-900 text-base">Edit Data Bibliografi Buku</h3>
            <button type="button" onclick="closeModal('editBookModal')" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form id="editBookForm" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Judul Buku <span class="text-rose-500">*</span></label>
                <input type="text" name="judul" id="edit_judul" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Kode / No. Panggil</label>
                    <input type="text" name="kode_buku" id="edit_kode" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 font-mono focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">ISBN</label>
                    <input type="text" name="isbn" id="edit_isbn" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 font-mono focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <label class="block font-bold text-slate-700 uppercase mb-1">Tahun Terbit</label>
                    <input type="text" name="tahun_terbit" id="edit_tahun" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 font-mono focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Pengarang</label>
                    <input type="text" name="pengarang" id="edit_pengarang" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Penerbit</label>
                    <input type="text" name="penerbit" id="edit_penerbit" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Kategori <span class="text-rose-500">*</span></label>
                    <input type="text" name="kategori" id="edit_kategori" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Lokasi Rak <span class="text-rose-500">*</span></label>
                    <input type="text" name="rak" id="edit_rak" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Stok <span class="text-rose-500">*</span></label>
                    <input type="number" name="stok" id="edit_stok" min="0" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 font-mono font-bold focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Ganti Sampul (Opsional, WebP)</label>
                    <input type="file" name="cover" accept="image/*" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Ganti File PDF (Opsional)</label>
                    <input type="file" name="file_pdf" accept="application/pdf" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Sinopsis / Deskripsi</label>
                <textarea name="deskripsi" id="edit_deskripsi" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none"></textarea>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Konten Teks Baca Online</label>
                <textarea name="konten_online" id="edit_konten_online" rows="3" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('editBookModal')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold">Perbarui Buku</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditBookModal(book) {
        document.getElementById('editBookForm').action = '/panel-perpus/books/' + book.id;
        document.getElementById('edit_judul').value = book.judul || '';
        document.getElementById('edit_kode').value = book.kode_buku || '';
        document.getElementById('edit_isbn').value = book.isbn || '';
        document.getElementById('edit_tahun').value = book.tahun_terbit || '';
        document.getElementById('edit_pengarang').value = book.pengarang || '';
        document.getElementById('edit_penerbit').value = book.penerbit || '';
        document.getElementById('edit_kategori').value = book.kategori || '';
        document.getElementById('edit_rak').value = book.rak || '';
        document.getElementById('edit_stok').value = book.stok ?? 1;
        document.getElementById('edit_deskripsi').value = book.deskripsi || '';
        document.getElementById('edit_konten_online').value = book.konten_online || '';
        openModal('editBookModal');
    }
</script>
@endsection
