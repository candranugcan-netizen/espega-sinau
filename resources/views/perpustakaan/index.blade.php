@extends('layouts.app')

@section('title', 'Perpustakaan Widya Mandala - SMP Negeri 3 Ngawen')

@section('body')
<div class="min-h-screen bg-slate-50 flex flex-col font-sans">

    <!-- Navbar Perpustakaan Widya Mandala -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200 shadow-sm">
        <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 h-16 sm:h-18 flex items-center justify-between gap-2">
            <a href="{{ route('perpus.landing') }}" class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white border border-slate-200 p-1 flex items-center justify-center shrink-0">
                    <img src="/assets/img/logo-espega.png" alt="Logo SMPN 3 Ngawen" class="w-full h-full object-contain">
                </div>
                <div class="min-w-0">
                    <span class="block text-sm sm:text-base font-extrabold text-slate-900 tracking-tight truncate">WIDYA MANDALA</span>
                    <span class="block text-[10px] font-bold text-brand-600 uppercase tracking-wider truncate">Perpustakaan SMPN 3 Ngawen</span>
                </div>
            </a>

            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                <a href="{{ route('landing') }}" class="inline-flex items-center justify-center gap-1.5 px-2.5 sm:px-3 py-2 rounded-xl border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50 font-bold text-xs transition whitespace-nowrap" title="Web Sekolah">
                    <i class="fa-solid fa-house text-xs"></i>
                    <span class="hidden sm:inline">Web Sekolah</span>
                </a>
                <button type="button" onclick="openModal('guestbookModal')" class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-800 font-bold text-xs transition whitespace-nowrap">
                    <i class="fa-solid fa-clipboard-user text-brand-600 text-xs"></i>
                    <span class="hidden sm:inline">Buku Tamu</span>
                    <span class="sm:hidden">Tamu</span>
                </button>

                @if($reader)
                    <div class="inline-flex items-center gap-1.5 sm:gap-2 px-2.5 sm:px-3 py-1.5 rounded-xl bg-brand-50 border border-brand-200 text-xs">
                        <i class="fa-solid {{ $reader->isGuru() ? 'fa-chalkboard-user' : 'fa-user-graduate' }} text-brand-600"></i>
                        <span class="font-bold text-slate-900 max-w-[85px] sm:max-w-[160px] truncate">{{ $reader->nama_lengkap }}</span>
                        @if(!auth()->check())
                            <form action="{{ route('perpus.reader.logout') }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="text-slate-400 hover:text-rose-600 ml-0.5" title="Keluar Pembaca">
                                    <i class="fa-solid fa-right-from-bracket"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                @else
                    <button type="button" onclick="openModal('readerLoginModal')" class="inline-flex items-center gap-1.5 px-2.5 sm:px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs transition whitespace-nowrap">
                        <i class="fa-solid fa-right-to-bracket text-xs"></i>
                        <span class="hidden sm:inline">Masuk Pembaca</span>
                        <span class="sm:hidden">Masuk</span>
                    </button>
                @endif
            </div>
        </div>
    </header>

    <!-- Hero & OPAC Search -->
    <section class="bg-slate-900 text-white border-b border-slate-800 py-6 sm:py-12">
        <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 space-y-5 sm:space-y-6">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 sm:gap-5">
                <div class="space-y-2 max-w-2xl">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-slate-800 border border-slate-700 text-brand-300 text-[10px] sm:text-[11px] font-bold uppercase tracking-wider">
                        <i class="fa-solid fa-book-open-reader text-brand-400"></i>
                        <span>OPAC &amp; Perpustakaan Digital</span>
                    </span>
                    <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight">Perpustakaan Widya Mandala</h1>
                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                        Jelajahi katalog buku cetak pada rak perpustakaan atau baca koleksi digital secara online dengan masuk sebagai Siswa atau Guru SMP Negeri 3 Ngawen.
                    </p>
                </div>

                <!-- Ringkasan Statistik -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-3 shrink-0">
                    <div class="px-3 py-2 sm:py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-center">
                        <div class="text-base sm:text-xl font-extrabold text-white font-mono">{{ $stats['total_judul'] }}</div>
                        <div class="text-[10px] text-slate-400 font-semibold">Judul Buku</div>
                    </div>
                    <div class="px-3 py-2 sm:py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-center">
                        <div class="text-base sm:text-xl font-extrabold text-brand-300 font-mono">{{ $stats['total_eksemplar'] }}</div>
                        <div class="text-[10px] text-slate-400 font-semibold">Eksemplar</div>
                    </div>
                    <div class="px-3 py-2 sm:py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-center">
                        <div class="text-base sm:text-xl font-extrabold text-white font-mono">{{ $stats['total_digital'] }}</div>
                        <div class="text-[10px] text-slate-400 font-semibold">E-Book</div>
                    </div>
                    <div class="px-3 py-2 sm:py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-center">
                        <div class="text-base sm:text-xl font-extrabold text-brand-300 font-mono">{{ $stats['total_anggota'] }}</div>
                        <div class="text-[10px] text-slate-400 font-semibold">Anggota</div>
                    </div>
                </div>
            </div>

            <!-- OPAC Search Bar -->
            <form method="GET" action="{{ route('perpus.landing') }}" class="bg-white text-slate-900 rounded-2xl p-3 sm:p-4 shadow-lg grid grid-cols-2 sm:grid-cols-12 gap-2 sm:gap-2.5">
                <div class="col-span-2 sm:col-span-5 relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="OPAC: Cari judul, pengarang, kode, ISBN..." class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div class="col-span-1 sm:col-span-2">
                    <select name="kategori" onchange="this.form.submit()" class="w-full px-2.5 sm:px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium focus:ring-2 focus:ring-brand-500 focus:outline-none">
                        <option value="">Kategori</option>
                        @foreach($kategoris as $kat)
                            <option value="{{ $kat }}" {{ request('kategori') == $kat ? 'selected' : '' }}>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-1 sm:col-span-2">
                    <select name="rak" onchange="this.form.submit()" class="w-full px-2.5 sm:px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium focus:ring-2 focus:ring-brand-500 focus:outline-none">
                        <option value="">Semua Rak</option>
                        @foreach($raks as $r)
                            <option value="{{ $r }}" {{ request('rak') == $r ? 'selected' : '' }}>{{ $r }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-1 sm:col-span-2">
                    <select name="filter" onchange="this.form.submit()" class="w-full px-2.5 sm:px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium focus:ring-2 focus:ring-brand-500 focus:outline-none">
                        <option value="">Status</option>
                        <option value="tersedia" {{ request('filter') == 'tersedia' ? 'selected' : '' }}>Tersedia</option>
                        <option value="digital" {{ request('filter') == 'digital' ? 'selected' : '' }}>E-Book</option>
                    </select>
                </div>
                <div class="col-span-1 sm:col-span-1 flex gap-1.5">
                    <button type="submit" class="w-full py-2.5 px-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs transition">
                        Cari
                    </button>
                </div>
            </form>
        </div>
    </section>

    <!-- Tampilan Rak Buku (Bookshelf View) -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-3.5 sm:px-6 lg:px-8 py-5 sm:py-10 space-y-6 sm:space-y-8">

        @if(request()->hasAny(['q', 'kategori', 'rak', 'filter']))
            <div class="flex items-center justify-between bg-white px-4 py-3 rounded-xl border border-slate-200 text-xs">
                <span class="text-slate-600">Menampilkan <strong>{{ $books->count() }}</strong> hasil katalog OPAC.</span>
                <a href="{{ route('perpus.landing') }}" class="font-bold text-brand-600 hover:underline">Reset Filter</a>
            </div>
        @endif

        @forelse($shelves as $rakName => $rakBooks)
            <section class="space-y-3">
                <!-- Label Rak Buku -->
                <div class="flex items-center justify-between">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-white border border-slate-200 shadow-sm">
                        <i class="fa-solid fa-bookmark text-brand-600 text-xs"></i>
                        <h2 class="font-extrabold text-slate-900 text-sm">{{ $rakName }}</h2>
                        <span class="text-[11px] text-slate-400 font-mono">({{ $rakBooks->count() }} judul)</span>
                    </div>
                </div>

                <!-- Deretan Buku di Rak -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="p-3 sm:p-6 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 sm:gap-5">
                        @foreach($rakBooks as $book)
                            <div class="group flex flex-col justify-between bg-slate-50 rounded-xl border border-slate-200 hover:border-brand-400 overflow-hidden transition-all">
                                <!-- Cover Buku -->
                                <button type="button" onclick='openBookDetail(@json($book), {{ $book->stok_tersedia }}, {{ $book->has_digital ? "true" : "false" }})' class="text-left block w-full focus:outline-none">
                                    <div class="relative aspect-[3/4] bg-slate-200 overflow-hidden border-b border-slate-200">
                                        @if($book->cover)
                                            <img src="{{ asset($book->cover) }}" alt="{{ $book->judul }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                        @else
                                            <div class="w-full h-full bg-slate-800 text-white p-3.5 flex flex-col justify-between">
                                                <span class="text-[9px] font-bold uppercase tracking-wider text-brand-300">{{ $book->kategori }}</span>
                                                <div class="font-extrabold text-xs leading-snug line-clamp-4">{{ $book->judul }}</div>
                                                <div class="text-[10px] text-slate-300 truncate">{{ $book->pengarang ?: 'Widya Mandala' }}</div>
                                            </div>
                                        @endif

                                        <!-- Badge Ketersediaan & Digital -->
                                        <div class="absolute top-2 left-2 right-2 flex items-center justify-between gap-1">
                                            <span class="px-2 py-0.5 rounded text-[9px] font-extrabold {{ $book->stok_tersedia > 0 ? 'bg-slate-900/85 text-white' : 'bg-rose-600 text-white' }}">
                                                {{ $book->stok_tersedia > 0 ? 'Tersedia: '.$book->stok_tersedia : 'Dipinjam' }}
                                            </span>
                                            @if($book->has_digital)
                                                <span class="px-2 py-0.5 rounded text-[9px] font-extrabold bg-brand-600 text-white">E-Book</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="p-2.5 sm:p-3 space-y-1">
                                        <h3 class="font-bold text-slate-900 text-xs leading-snug line-clamp-2 group-hover:text-brand-600 transition-colors">{{ $book->judul }}</h3>
                                        <p class="text-[11px] text-slate-500 truncate">{{ $book->pengarang ?: '-' }}</p>
                                    </div>
                                </button>

                                <!-- Aksi Cepat -->
                                <div class="px-2.5 pb-2.5 sm:px-3 sm:pb-3 pt-1 flex items-center gap-1.5">
                                    <button type="button" onclick='openBookDetail(@json($book), {{ $book->stok_tersedia }}, {{ $book->has_digital ? "true" : "false" }})' class="flex-1 py-1.5 px-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 font-bold text-[11px] transition">
                                        Detail
                                    </button>
                                    @if($book->has_digital)
                                        <a href="{{ route('perpus.read', $book) }}" class="flex-1 py-1.5 px-2 rounded-lg bg-brand-600 hover:bg-brand-700 text-white font-bold text-[11px] text-center transition">
                                            Baca
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <!-- Papan Rak Bawah -->
                    <div class="h-3 bg-slate-200 border-t border-slate-300"></div>
                </div>
            </section>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-12 text-center space-y-3">
                <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-2xl">
                    <i class="fa-solid fa-book-open"></i>
                </div>
                <h3 class="font-bold text-slate-900 text-base">Koleksi Buku Belum Tersedia / Tidak Ditemukan</h3>
                <p class="text-xs text-slate-500 max-w-md mx-auto">Pustakawan Widya Mandala belum menambahkan koleksi yang sesuai dengan pencarian Anda.</p>
            </div>
        @endforelse

    </main>

    <!-- Footer -->
    <footer class="bg-slate-900 text-slate-400 text-xs py-6 border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-center">
            <span class="font-bold text-white">Perpustakaan Widya Mandala &bull; SMP Negeri 3 Ngawen</span>
            <span>&copy; {{ date('Y') }} Platform Espega Sinau.</span>
        </div>
    </footer>
</div>

<!-- Modal Detail Bibliografi Buku -->
<div id="bookDetailModal" class="modal-overlay fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-3.5 sm:p-4 overflow-y-auto" role="dialog" aria-modal="true">
    <div class="modal-dialog bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-7 max-w-xl w-full shadow-2xl space-y-4 my-auto relative border border-slate-200">
        <div class="flex items-start justify-between pb-3 border-b border-slate-100 gap-3">
            <div class="min-w-0">
                <span id="det_kategori" class="text-[10px] font-bold text-brand-600 uppercase tracking-wider block"></span>
                <h3 id="det_judul" class="font-extrabold text-slate-900 text-base sm:text-lg mt-0.5 leading-snug"></h3>
            </div>
            <button type="button" onclick="closeModal('bookDetailModal')" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center shrink-0"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3 p-3 sm:p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs">
            <div><span class="text-[10px] text-slate-400 uppercase font-bold block">Pengarang</span><strong id="det_pengarang" class="text-slate-800"></strong></div>
            <div><span class="text-[10px] text-slate-400 uppercase font-bold block">Penerbit &amp; Tahun</span><strong id="det_penerbit" class="text-slate-800"></strong></div>
            <div><span class="text-[10px] text-slate-400 uppercase font-bold block">Kode / No. Panggil</span><strong id="det_kode" class="font-mono text-slate-800"></strong></div>
            <div><span class="text-[10px] text-slate-400 uppercase font-bold block">ISBN</span><strong id="det_isbn" class="font-mono text-slate-800"></strong></div>
            <div><span class="text-[10px] text-slate-400 uppercase font-bold block">Lokasi Rak</span><strong id="det_rak" class="text-slate-800"></strong></div>
            <div><span class="text-[10px] text-slate-400 uppercase font-bold block">Stok Tersedia</span><strong id="det_stok" class="text-brand-700"></strong></div>
        </div>

        <div id="det_deskripsi_box" class="hidden">
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Sinopsis / Deskripsi</div>
            <p id="det_deskripsi" class="text-xs text-slate-700 leading-relaxed max-h-40 overflow-y-auto whitespace-pre-line"></p>
        </div>

        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
            <button type="button" onclick="closeModal('bookDetailModal')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold text-xs">Tutup</button>
            <a id="det_baca_btn" href="#" class="hidden px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs items-center gap-1.5">
                <i class="fa-solid fa-book-open"></i>
                <span>Baca Online</span>
            </a>
        </div>
    </div>
</div>

<!-- Modal Buku Tamu Perpustakaan (Pengunjung Mandiri) -->
<div id="guestbookModal" class="modal-overlay fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-3.5 sm:p-4 overflow-y-auto" role="dialog" aria-modal="true">
    <div class="modal-dialog bg-white rounded-2xl sm:rounded-3xl p-5 sm:p-7 max-w-md w-full shadow-2xl space-y-4 my-auto relative border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h3 class="font-extrabold text-slate-900 text-base">Buku Tamu Widya Mandala</h3>
                <p class="text-[11px] text-slate-500">Isi daftar hadir pengunjung Perpustakaan SMPN 3 Ngawen.</p>
            </div>
            <button type="button" onclick="closeModal('guestbookModal')" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form action="{{ route('perpus.guestbook.store') }}" method="POST" class="space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Status Pengunjung <span class="text-rose-500">*</span></label>
                <select name="tipe_pengunjung" id="gb_tipe" onchange="updateGuestbookHint()" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white font-semibold focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    <option value="siswa">Siswa SMPN 3 Ngawen</option>
                    <option value="guru">Guru / Tenaga Pendidik</option>
                    <option value="tamu">Tamu Umum / Wali Murid</option>
                </select>
            </div>

            <div>
                <label id="gb_identitas_label" class="block font-bold text-slate-700 uppercase mb-1">NIS Siswa / Nama Depan Guru</label>
                <input type="text" name="identitas" id="gb_identitas" placeholder="Contoh: 3157 atau Nama Depan Guru" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white font-mono font-bold focus:ring-2 focus:ring-brand-500 focus:outline-none">
                <p id="gb_hint" class="text-[11px] text-slate-500 mt-1">Masukkan NIS (untuk Siswa) atau Nama Depan (untuk Guru) agar nama terisi otomatis.</p>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Nama Lengkap (Opsional jika NIS/Nama Depan diisi)</label>
                <input type="text" name="nama_pengunjung" placeholder="Tulis nama lengkap jika tamu umum / manual" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Keperluan Kunjungan <span class="text-rose-500">*</span></label>
                <select name="keperluan" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    <option value="Membaca di Tempat">Membaca di Tempat</option>
                    <option value="Meminjam Buku">Meminjam Buku</option>
                    <option value="Mengembalikan Buku">Mengembalikan Buku</option>
                    <option value="Mengerjakan Tugas / Belajar">Mengerjakan Tugas / Belajar</option>
                    <option value="Kunjungan Tamu / Lainnya">Kunjungan Tamu / Lainnya</option>
                </select>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-extrabold text-xs sm:text-sm transition">
                Catat Kehadiran di Buku Tamu
            </button>
        </form>
    </div>
</div>

<!-- Modal Login Pembaca (Siswa / Guru) untuk Baca Online -->
<div id="readerLoginModal" class="modal-overlay fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-3.5 sm:p-4 overflow-y-auto" role="dialog" aria-modal="true">
    <div class="modal-dialog bg-white rounded-2xl sm:rounded-3xl p-5 sm:p-7 max-w-md w-full shadow-2xl space-y-4 my-auto relative border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h3 class="font-extrabold text-slate-900 text-base">Masuk Pembaca Widya Mandala</h3>
                <p class="text-[11px] text-slate-500">Masuk sebagai Siswa atau Guru untuk membaca e-book online.</p>
            </div>
            <button type="button" onclick="closeModal('readerLoginModal')" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form action="{{ route('perpus.reader.login') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <input type="hidden" name="redirect_book_id" id="redirect_book_id" value="{{ request('book') }}">

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1.5">NIS (Siswa) / Nama Depan (Guru)</label>
                <input type="text" name="identitas" required placeholder="Masukkan NIS atau Nama Depan Guru" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white font-mono font-bold text-sm focus:ring-2 focus:ring-brand-500 focus:outline-none">
                <p class="text-[11px] text-slate-500 mt-1">Siswa masuk dengan <strong>NIS</strong>, Guru masuk dengan <strong>Nama Depan</strong>.</p>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-extrabold text-xs sm:text-sm transition">
                Masuk &amp; Baca Online
            </button>
        </form>

        <div class="pt-3 border-t border-slate-100 text-center">
            <a href="{{ route('login') }}" class="text-[11px] font-bold text-brand-600 hover:underline">
                Pengelola Perpustakaan? Login di Halaman Utama &rarr;
            </a>
        </div>
    </div>
</div>

<script>
    function updateGuestbookHint() {
        const tipe = document.getElementById('gb_tipe').value;
        const label = document.getElementById('gb_identitas_label');
        const input = document.getElementById('gb_identitas');
        const hint = document.getElementById('gb_hint');
        if (tipe === 'siswa') {
            label.textContent = 'NIS Siswa';
            input.placeholder = 'Masukkan NIS Anda';
            hint.textContent = 'Masukkan NIS siswa aktif agar nama & kelas tercatat otomatis.';
        } else if (tipe === 'guru') {
            label.textContent = 'Nama Depan Guru';
            input.placeholder = 'Masukkan nama depan guru';
            hint.textContent = 'Masukkan nama depan guru agar data tercatat otomatis.';
        } else {
            label.textContent = 'Asal Instansi / Keterangan (Opsional)';
            input.placeholder = 'Contoh: Wali Murid / Dinas Pendidikan';
            hint.textContent = 'Isi Nama Lengkap Anda pada kolom di bawah.';
        }
    }

    function openBookDetail(book, stokTersedia, hasDigital) {
        document.getElementById('det_kategori').textContent = book.kategori || 'Koleksi Perpustakaan';
        document.getElementById('det_judul').textContent = book.judul || '-';
        document.getElementById('det_pengarang').textContent = book.pengarang || '-';
        document.getElementById('det_penerbit').textContent = (book.penerbit || '-') + (book.tahun_terbit ? ' (' + book.tahun_terbit + ')' : '');
        document.getElementById('det_kode').textContent = book.kode_buku || '-';
        document.getElementById('det_isbn').textContent = book.isbn || '-';
        document.getElementById('det_rak').textContent = book.rak || '-';
        document.getElementById('det_stok').textContent = stokTersedia + ' dari ' + (book.stok || 0) + ' eksemplar';

        const descBox = document.getElementById('det_deskripsi_box');
        if (book.deskripsi) {
            document.getElementById('det_deskripsi').textContent = book.deskripsi;
            descBox.classList.remove('hidden');
        } else {
            descBox.classList.add('hidden');
        }

        const bacaBtn = document.getElementById('det_baca_btn');
        if (hasDigital) {
            bacaBtn.href = '/perpustakaan/baca/' + book.id;
            bacaBtn.classList.remove('hidden');
            bacaBtn.classList.add('inline-flex');
        } else {
            bacaBtn.classList.add('hidden');
            bacaBtn.classList.remove('inline-flex');
        }

        openModal('bookDetailModal');
    }

    @if(request()->boolean('login') && !$reader)
        document.addEventListener('DOMContentLoaded', function() {
            openModal('readerLoginModal');
        });
    @endif
</script>
@endsection
