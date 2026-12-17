@extends('layouts.admin')

@section('page_title', 'Layanan Guru (Tata Usaha)')

@section('content')
<div class="space-y-6">

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-semibold flex items-center justify-between">
            <span><i class="fa-solid fa-circle-check mr-2 text-emerald-600"></i>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm font-semibold flex items-center justify-between">
            <span><i class="fa-solid fa-circle-exclamation mr-2 text-rose-600"></i>{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
    @endif

    <!-- Live Auto-Refresh Indicator -->
    <div class="flex items-center justify-between gap-2 text-xs">
        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 font-semibold">
            <span id="tuLivePulseDot" class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
            <span id="tuLiveStatusText">Pembaruan otomatis setiap 5 detik</span>
        </div>
        <button type="button" id="tuToggleAutoRefreshBtn" onclick="toggleTuAutoRefresh()" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 font-bold text-xs transition-colors flex items-center gap-1.5">
            <i id="tuToggleAutoRefreshIcon" class="fa-solid fa-pause text-[11px]"></i>
            <span id="tuToggleAutoRefreshLabel">Jeda</span>
        </button>
    </div>

    <!-- Header -->
    <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200 shadow-sm">
        <h2 class="text-lg sm:text-xl font-bold text-slate-900">Manajemen Layanan Guru</h2>
        <p class="text-xs text-slate-500 mt-1">Kelola permintaan cetak dokumen, persuratan, dan layanan informasi/dokumen dari Bapak/Ibu Guru. Unggah dokumen balasan agar dapat langsung diunduh guru.</p>
    </div>

    <!-- Stat Cards -->
    <div id="tuLayananStats" class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm">
            <div class="text-[11px] font-bold text-slate-500 uppercase">Total Permintaan</div>
            <div class="text-2xl font-extrabold text-slate-900 font-mono mt-1">{{ $stats['total'] }}</div>
        </div>
        <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm">
            <div class="text-[11px] font-bold text-slate-500 uppercase">Menunggu</div>
            <div class="text-2xl font-extrabold text-amber-600 font-mono mt-1">{{ $stats['pending'] }}</div>
        </div>
        <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm">
            <div class="text-[11px] font-bold text-slate-500 uppercase">Diproses</div>
            <div class="text-2xl font-extrabold text-brand-600 font-mono mt-1">{{ $stats['diproses'] }}</div>
        </div>
        <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm">
            <div class="text-[11px] font-bold text-slate-500 uppercase">Selesai</div>
            <div class="text-2xl font-extrabold text-emerald-600 font-mono mt-1">{{ $stats['selesai'] }}</div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('tu.layanan.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama guru, nomor, judul..." class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-brand-500 focus:outline-none">
            <select name="jenis" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                <option value="">Semua Jenis Layanan</option>
                <option value="cetak" {{ request('jenis') === 'cetak' ? 'selected' : '' }}>Cetak Dokumen</option>
                <option value="surat" {{ request('jenis') === 'surat' ? 'selected' : '' }}>Persuratan</option>
                <option value="informasi" {{ request('jenis') === 'informasi' ? 'selected' : '' }}>Layanan Informasi Lain</option>
            </select>
            <select name="status" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                <option value="">Semua Status</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu</option>
                <option value="diproses" {{ request('status') === 'diproses' ? 'selected' : '' }}>Diproses</option>
                <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                <option value="ditolak" {{ request('status') === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800">Filter</button>
                @if(request()->hasAny(['q', 'jenis', 'status']))
                    <a href="{{ route('tu.layanan.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Tabel Layanan -->
    <div id="tuLayananTableContainer" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider">
                    <tr>
                        <th class="py-3.5 px-4">Nomor &amp; Pemohon</th>
                        <th class="py-3.5 px-4">Jenis &amp; Rincian</th>
                        <th class="py-3.5 px-4">Lampiran Guru</th>
                        <th class="py-3.5 px-4">Tanggapan &amp; File TU</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($layanans as $item)
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3.5 px-4 align-top">
                            <div class="font-mono font-bold text-slate-800">{{ $item->nomor_layanan }}</div>
                            <div class="font-bold text-slate-900 mt-1">{{ $item->guru->nama_lengkap ?? 'Guru' }}</div>
                            <div class="text-[10px] text-slate-400">{{ $item->created_at?->format('d/m/Y H:i') }}</div>
                        </td>
                        <td class="py-3.5 px-4 align-top max-w-xs space-y-1">
                            <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-brand-700 border border-blue-200">{{ $item->jenis_label }}</span>
                            <div class="font-bold text-slate-900 text-sm">{{ $item->judul }}</div>
                            @if($item->jenis_layanan === 'cetak')
                                <div class="text-[11px] text-slate-600">Jumlah cetak: <strong>{{ $item->jumlah_cetak ?? 1 }} rangkap</strong></div>
                            @elseif($item->jenis_layanan === 'surat')
                                <div class="text-[11px] text-slate-600 space-y-0.5">
                                    <div><strong>Hal:</strong> {{ $item->perihal_surat ?: '-' }}</div>
                                    @if($item->waktu_surat)<div><strong>Waktu:</strong> {{ $item->waktu_surat }}</div>@endif
                                    @if($item->tempat_surat)<div><strong>Tempat:</strong> {{ $item->tempat_surat }}</div>@endif
                                </div>
                            @endif
                            @if($item->deskripsi)
                                <p class="text-[11px] text-slate-500 whitespace-pre-line">{{ $item->deskripsi }}</p>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 align-top">
                            @if($item->file_lampiran)
                                <a href="{{ route('tu.layanan.download_lampiran', $item) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px]">
                                    <i class="fa-solid fa-download text-brand-600"></i>
                                    <span class="max-w-[140px] truncate">{{ $item->nama_file_lampiran ?: 'Unduh Lampiran' }}</span>
                                </a>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 align-top max-w-xs space-y-1.5">
                            @if($item->tanggapan_tu)
                                <p class="text-[11px] text-slate-700 whitespace-pre-line">{{ $item->tanggapan_tu }}</p>
                            @else
                                <span class="text-[11px] text-slate-400 italic">Belum ditanggapi</span>
                            @endif
                            @if($item->file_balasan)
                                <div>
                                    <a href="{{ route('tu.layanan.download_balasan', $item) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold text-[11px]">
                                        <i class="fa-solid fa-file-arrow-down"></i>
                                        <span class="max-w-[140px] truncate">{{ $item->nama_file_balasan ?: 'File Balasan TU' }}</span>
                                    </a>
                                </div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 align-top text-center">
                            @if($item->status === 'pending')
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Menunggu</span>
                            @elseif($item->status === 'diproses')
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-brand-700 border border-blue-200">Diproses</span>
                            @elseif($item->status === 'selesai')
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Selesai</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Ditolak</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 align-top text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <button type="button"
                                        onclick="openProsesModal({{ $item->id }}, @js($item->nomor_layanan), @js($item->judul), @js($item->status), @js($item->tanggapan_tu ?? ''))"
                                        class="px-3 py-1.5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white font-bold text-[11px] shadow-sm">
                                    Proses
                                </button>
                                <form action="{{ route('tu.layanan.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus data layanan ini?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-slate-100" title="Hapus">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-400">Belum ada permintaan layanan guru.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($layanans->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $layanans->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Modal Proses & Upload Balasan TU -->
<div id="prosesModal" onclick="closeProsesModal()" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden my-auto" onclick="event.stopPropagation()">
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
            <div>
                <h3 class="font-bold text-sm">Proses Layanan Guru</h3>
                <p id="prosesSubtitle" class="text-[11px] text-slate-300 font-mono"></p>
            </div>
            <button type="button" onclick="closeProsesModal()" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form id="prosesForm" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 text-xs">
            @csrf
            @method('PUT')

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Status Layanan</label>
                <select name="status" id="prosesStatus" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white font-semibold focus:outline-none focus:border-brand-500">
                    <option value="pending">Menunggu</option>
                    <option value="diproses">Sedang Diproses</option>
                    <option value="selesai">Selesai</option>
                    <option value="ditolak">Ditolak</option>
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Tanggapan / Catatan Tata Usaha</label>
                <textarea name="tanggapan_tu" id="prosesTanggapan" rows="3" placeholder="Tuliskan keterangan, jadwal pengambilan cetakan, atau informasi untuk guru..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 focus:outline-none focus:border-brand-500"></textarea>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Upload Dokumen untuk Diunduh Guru (Opsional)</label>
                <input type="file" name="file_balasan" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp,.zip" class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:font-bold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 border border-slate-300 rounded-xl bg-white">
                <p class="text-[10px] text-slate-400 mt-1">Gunakan ini untuk mengirim dokumen hasil surat, file informasi, atau arsip yang diminta guru (maks. 20 MB).</p>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeProsesModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold hover:bg-slate-50">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold">Simpan Tanggapan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openProsesModal(id, nomor, judul, status, tanggapan) {
        document.getElementById('prosesForm').action = "{{ url('/tata-usaha/layanan-guru') }}/" + id;
        document.getElementById('prosesSubtitle').textContent = nomor + ' — ' + judul;
        document.getElementById('prosesStatus').value = status || 'pending';
        document.getElementById('prosesTanggapan').value = tanggapan || '';

        const modal = document.getElementById('prosesModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeProsesModal() {
        const modal = document.getElementById('prosesModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    // Auto-refresh setiap 5 detik tanpa reload penuh halaman
    let tuAutoRefreshEnabled = true;
    let tuIsRefreshing = false;

    function toggleTuAutoRefresh() {
        tuAutoRefreshEnabled = !tuAutoRefreshEnabled;
        const dot = document.getElementById('tuLivePulseDot');
        const text = document.getElementById('tuLiveStatusText');
        const icon = document.getElementById('tuToggleAutoRefreshIcon');
        const label = document.getElementById('tuToggleAutoRefreshLabel');

        if (tuAutoRefreshEnabled) {
            if (dot) dot.classList.remove('hidden');
            if (text) text.textContent = 'Pembaruan otomatis setiap 5 detik';
            if (icon) icon.className = 'fa-solid fa-pause text-[11px]';
            if (label) label.textContent = 'Jeda';
        } else {
            if (dot) dot.classList.add('hidden');
            if (text) text.textContent = 'Pembaruan otomatis dijeda';
            if (icon) icon.className = 'fa-solid fa-play text-[11px]';
            if (label) label.textContent = 'Lanjutkan';
        }
    }

    async function refreshTuLayananData() {
        if (!tuAutoRefreshEnabled || tuIsRefreshing || document.hidden) return;

        // Jangan timpa DOM saat modal proses terbuka atau petugas sedang mengetik di pencarian
        const prosesModal = document.getElementById('prosesModal');
        if (prosesModal && !prosesModal.classList.contains('hidden')) return;

        const searchInput = document.querySelector('input[name="q"]');
        if (searchInput && document.activeElement === searchInput) return;

        tuIsRefreshing = true;
        try {
            const response = await fetch(window.location.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store'
            });
            if (!response.ok) return;

            const html = await response.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');

            ['tuLayananStats', 'tuLayananTableContainer', 'tuLayananBadgeWrap'].forEach((id) => {
                const currentEl = document.getElementById(id);
                const freshEl = doc.getElementById(id);
                if (currentEl && freshEl) {
                    currentEl.innerHTML = freshEl.innerHTML;
                }
            });
        } catch (_) {
            // Abaikan gangguan jaringan sesaat
        } finally {
            tuIsRefreshing = false;
        }
    }

    setInterval(refreshTuLayananData, 5000);
</script>
@endsection
