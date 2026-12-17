@extends('layouts.perpus')

@section('page_title', 'Sirkulasi Peminjaman & Pengembalian')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-900">Sirkulasi Perpustakaan Widya Mandala</h2>
            <p class="text-xs text-slate-500 mt-1">Catat peminjaman buku, perpanjangan masa pinjam, dan pengembalian koleksi anggota.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="openLoanWithScan()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition">
                <i class="fa-solid fa-qrcode"></i>
                <span>Scan QR Pinjam</span>
            </button>
            <button type="button" onclick="openModal('addLoanModal')" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-sm transition">
                <i class="fa-solid fa-plus"></i>
                <span>Catat Peminjaman Baru</span>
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

    <!-- Status Filter Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <a href="{{ route('perpus.circulation') }}" class="bg-white rounded-2xl p-4 border {{ $statusFilter === 'all' ? 'border-brand-500 ring-2 ring-brand-100' : 'border-slate-200' }} shadow-sm">
            <div class="text-[10px] font-bold text-slate-500 uppercase">Semua Transaksi</div>
            <div class="text-2xl font-extrabold text-slate-900 font-mono mt-1">{{ $counts['dipinjam'] + $counts['dikembalikan'] }}</div>
        </a>
        <a href="{{ route('perpus.circulation', ['status' => 'dipinjam']) }}" class="bg-white rounded-2xl p-4 border {{ $statusFilter === 'dipinjam' ? 'border-brand-500 ring-2 ring-brand-100' : 'border-slate-200' }} shadow-sm">
            <div class="text-[10px] font-bold text-brand-700 uppercase">Sedang Dipinjam</div>
            <div class="text-2xl font-extrabold text-brand-600 font-mono mt-1">{{ $counts['dipinjam'] }}</div>
        </a>
        <a href="{{ route('perpus.circulation', ['status' => 'terlambat']) }}" class="bg-white rounded-2xl p-4 border {{ $statusFilter === 'terlambat' ? 'border-rose-500 ring-2 ring-rose-100' : 'border-slate-200' }} shadow-sm">
            <div class="text-[10px] font-bold text-rose-600 uppercase">Terlambat</div>
            <div class="text-2xl font-extrabold text-rose-600 font-mono mt-1">{{ $counts['terlambat'] }}</div>
        </a>
        <a href="{{ route('perpus.circulation', ['status' => 'dikembalikan']) }}" class="bg-white rounded-2xl p-4 border {{ $statusFilter === 'dikembalikan' ? 'border-slate-500 ring-2 ring-slate-200' : 'border-slate-200' }} shadow-sm">
            <div class="text-[10px] font-bold text-slate-500 uppercase">Dikembalikan</div>
            <div class="text-2xl font-extrabold text-slate-700 font-mono mt-1">{{ $counts['dikembalikan'] }}</div>
        </a>
    </div>

    <!-- Search -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('perpus.circulation') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode transaksi, judul buku, atau nama peminjam..." class="flex-1 px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none">
            <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs">Cari</button>
        </form>
    </div>

    <!-- Tabel Sirkulasi -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Kode Transaksi</th>
                        <th class="px-4 py-3">Peminjam</th>
                        <th class="px-4 py-3">Judul Buku</th>
                        <th class="px-4 py-3">Tgl Pinjam / Tempo</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($loans as $loan)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5 font-mono font-bold text-slate-700">{{ $loan->kode_transaksi }}</td>
                        <td class="px-4 py-3.5">
                            <div class="font-bold text-slate-900">{{ $loan->member?->user?->nama_lengkap ?? '-' }}</div>
                            <div class="text-[11px] text-slate-400 font-mono">{{ $loan->member?->nomor_anggota ?? '' }}</div>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="font-semibold text-slate-900">{{ $loan->book?->judul ?? '-' }}</div>
                            <div class="text-[11px] text-slate-400">{{ $loan->book?->kode_buku ?: $loan->book?->rak }}</div>
                        </td>
                        <td class="px-4 py-3.5 text-[11px]">
                            <div>Pinjam: <strong>{{ $loan->tanggal_pinjam?->format('d M Y') }}</strong></div>
                            <div class="{{ $loan->is_overdue ? 'text-rose-600 font-bold' : 'text-slate-500' }}">
                                Tempo: {{ $loan->tanggal_jatuh_tempo?->format('d M Y') }}
                            </div>
                        </td>
                        <td class="px-4 py-3.5">
                            @if($loan->status === 'dikembalikan')
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">Kembali ({{ $loan->tanggal_kembali?->format('d/m/y') }})</span>
                            @elseif($loan->is_overdue)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Terlambat</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-brand-50 text-brand-700 border border-brand-200">Dipinjam</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            @if($loan->status === 'dipinjam')
                                <div class="inline-flex items-center gap-1.5">
                                    <form action="{{ route('perpus.circulation.return', $loan) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white font-bold text-[11px] transition">
                                            Kembalikan
                                        </button>
                                    </form>
                                    <form action="{{ route('perpus.circulation.extend', $loan) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition" title="Perpanjang +7 hari">
                                            +7 Hari
                                        </button>
                                    </form>
                                </div>
                            @else
                                <span class="text-slate-400 text-[11px]">Selesai</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada data sirkulasi peminjaman buku.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($loans->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $loans->links() }}</div>
        @endif
    </div>

</div>

<!-- Modal Catat Peminjaman -->
<div id="addLoanModal" class="modal-overlay fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true">
    <div class="modal-dialog bg-white rounded-3xl p-6 sm:p-7 max-w-lg w-full shadow-2xl space-y-5 my-auto relative border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="font-extrabold text-slate-900 text-base">Catat Peminjaman Buku</h3>
            <button type="button" onclick="closeModal('addLoanModal')" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form action="{{ route('perpus.circulation.store') }}" method="POST" class="space-y-4 text-xs">
            @csrf

            <!-- Scan QR Cepat (Kartu Anggota & QR Buku 4x4) -->
            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="fa-solid fa-qrcode text-emerald-600"></i>
                        <span>Scan QR Anggota &amp; QR Buku</span>
                    </span>
                    <button type="button" onclick="toggleLoanQrCamera()" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-[11px]">
                        <i class="fa-solid fa-camera mr-1 text-emerald-600"></i><span id="loanCameraBtnText">Kamera</span>
                    </button>
                </div>
                <div class="flex gap-2">
                    <input type="text" id="loanQrInput" placeholder="Scan QR Kartu Anggota atau QR Buku lalu Enter..." class="flex-1 px-3 py-2 rounded-xl border border-slate-200 bg-white font-mono text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    <button type="button" onclick="applyLoanQr()" class="px-3 py-2 rounded-xl bg-slate-900 text-white font-bold text-[11px]">Terapkan</button>
                </div>
                <div id="loanQrReader" class="hidden rounded-xl overflow-hidden border border-slate-200"></div>
                <div id="loanQrStatus" class="hidden text-[11px] font-semibold"></div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Anggota Peminjam <span class="text-rose-500">*</span></label>
                <select name="library_member_id" id="loanMemberSelect" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    <option value="">-- Pilih Anggota (Siswa / Guru) --</option>
                    @foreach($activeMembers as $m)
                        <option value="{{ $m->id }}" data-nomor="{{ $m->nomor_anggota }}">
                            [{{ strtoupper($m->tipe_anggota) }}] {{ $m->user?->nama_lengkap ?? '-' }} ({{ $m->nomor_anggota }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Buku yang Dipinjam <span class="text-rose-500">*</span></label>
                <select name="library_book_id" id="loanBookSelect" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    <option value="">-- Pilih Koleksi Buku Tersedia --</option>
                    @foreach($availableBooks as $b)
                        <option value="{{ $b->id }}" data-kode="{{ $b->kode_buku }}">
                            {{ $b->judul }} (Tersedia: {{ $b->stok_tersedia }} • {{ $b->rak }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Tanggal Pinjam <span class="text-rose-500">*</span></label>
                    <input type="date" name="tanggal_pinjam" value="{{ now()->toDateString() }}" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Jatuh Tempo <span class="text-rose-500">*</span></label>
                    <input type="date" name="tanggal_jatuh_tempo" value="{{ now()->addDays(7)->toDateString() }}" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Catatan (Opsional)</label>
                <textarea name="catatan" rows="2" placeholder="Kondisi buku atau keterangan tambahan..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="stopLoanQrCamera(); closeModal('addLoanModal')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold">Simpan Peminjaman</button>
            </div>
        </form>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    let loanQrScanner = null;
    let loanCameraRunning = false;

    function openLoanWithScan() {
        openModal('addLoanModal');
        const input = document.getElementById('loanQrInput');
        if (input) {
            input.value = '';
            setTimeout(() => input.focus(), 150);
        }
    }

    document.getElementById('loanQrInput')?.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            applyLoanQr();
        }
    });

    function applyLoanQr(overrideCode = null) {
        const input = document.getElementById('loanQrInput');
        const raw = (overrideCode ?? input.value ?? '').trim();
        const statusEl = document.getElementById('loanQrStatus');
        if (!raw) return;

        let matched = false;
        statusEl.classList.remove('hidden', 'text-emerald-700', 'text-rose-600');

        if (raw.startsWith('WM-BOOK:')) {
            const bookId = raw.replace('WM-BOOK:', '').trim();
            const bookSelect = document.getElementById('loanBookSelect');
            const opt = Array.from(bookSelect.options).find(o => String(o.value) === bookId);
            if (opt) {
                bookSelect.value = opt.value;
                matched = true;
                statusEl.classList.add('text-emerald-700');
                statusEl.textContent = 'Buku terpilih: ' + opt.text;
            }
        } else {
            const nomor = raw.startsWith('WM-MEM:') ? raw.replace('WM-MEM:', '').trim() : raw;
            const memberSelect = document.getElementById('loanMemberSelect');
            const mOpt = Array.from(memberSelect.options).find(o => (o.dataset.nomor || '').toUpperCase() === nomor.toUpperCase());
            if (mOpt) {
                memberSelect.value = mOpt.value;
                matched = true;
                statusEl.classList.add('text-emerald-700');
                statusEl.textContent = 'Anggota terpilih: ' + mOpt.text;
            } else {
                const bookSelect = document.getElementById('loanBookSelect');
                const bOpt = Array.from(bookSelect.options).find(o => (o.dataset.kode || '').toUpperCase() === raw.toUpperCase());
                if (bOpt) {
                    bookSelect.value = bOpt.value;
                    matched = true;
                    statusEl.classList.add('text-emerald-700');
                    statusEl.textContent = 'Buku terpilih: ' + bOpt.text;
                }
            }
        }

        if (!matched) {
            statusEl.classList.add('text-rose-600');
            statusEl.textContent = 'Kode QR tidak cocok dengan anggota aktif atau buku tersedia.';
        } else {
            input.value = '';
        }
    }

    function toggleLoanQrCamera() {
        if (loanCameraRunning) {
            stopLoanQrCamera();
        } else {
            startLoanQrCamera();
        }
    }

    function startLoanQrCamera() {
        if (typeof Html5Qrcode === 'undefined') return;
        const readerEl = document.getElementById('loanQrReader');
        readerEl.classList.remove('hidden');
        loanQrScanner = new Html5Qrcode('loanQrReader');
        loanCameraRunning = true;
        document.getElementById('loanCameraBtnText').textContent = 'Matikan';

        loanQrScanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 200, height: 200 } },
            (decodedText) => {
                applyLoanQr(decodedText);
                stopLoanQrCamera();
            }
        ).catch(() => {
            stopLoanQrCamera();
        });
    }

    function stopLoanQrCamera() {
        const readerEl = document.getElementById('loanQrReader');
        if (loanQrScanner && loanCameraRunning) {
            loanQrScanner.stop().then(() => loanQrScanner.clear()).catch(() => {});
        }
        loanCameraRunning = false;
        if (readerEl) readerEl.classList.add('hidden');
        const btnText = document.getElementById('loanCameraBtnText');
        if (btnText) btnText.textContent = 'Kamera';
    }
</script>
@endsection
