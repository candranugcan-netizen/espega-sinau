@extends('layouts.guru')

@section('page_title', 'Layanan Guru ke Tata Usaha')

@section('content')
<div class="space-y-6">

    <!-- Flash Messages -->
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
    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            <div class="font-bold">Gagal mengirim permintaan:</div>
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Header & Action -->
    <div class="bg-white rounded-2xl p-5 sm:p-6 border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-lg sm:text-xl font-bold text-slate-900">Layanan Guru ke Tata Usaha</h2>
            <p class="text-xs text-slate-500 mt-1">Ajukan permintaan cetak dokumen/gambar, pembuatan surat tugas/keterangan, atau permintaan informasi &amp; dokumen dari Tata Usaha.</p>
        </div>
        <button type="button" onclick="openLayananModal()" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs shadow-sm transition-colors shrink-0">
            <i class="fa-solid fa-plus"></i>
            <span>Ajukan Layanan Baru</span>
        </button>
    </div>

    <!-- Stat Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm">
            <div class="text-[11px] font-bold text-slate-500 uppercase">Total Pengajuan</div>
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

    <!-- Filter -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('guru.layanan.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <select name="jenis" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:ring-2 focus:ring-cyan-500 focus:outline-none">
                <option value="">Semua Jenis Layanan</option>
                <option value="cetak" {{ request('jenis') === 'cetak' ? 'selected' : '' }}>Cetak Dokumen</option>
                <option value="surat" {{ request('jenis') === 'surat' ? 'selected' : '' }}>Persuratan</option>
                <option value="informasi" {{ request('jenis') === 'informasi' ? 'selected' : '' }}>Layanan Informasi Lain</option>
            </select>
            <select name="status" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs bg-white focus:ring-2 focus:ring-cyan-500 focus:outline-none">
                <option value="">Semua Status</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu</option>
                <option value="diproses" {{ request('status') === 'diproses' ? 'selected' : '' }}>Diproses</option>
                <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                <option value="ditolak" {{ request('status') === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
            </select>
            <div class="flex gap-2">
                @if(request()->hasAny(['jenis', 'status']))
                    <a href="{{ route('guru.layanan.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50">Reset Filter</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Daftar Permintaan Layanan -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider">
                    <tr>
                        <th class="py-3.5 px-4">Nomor &amp; Jenis</th>
                        <th class="py-3.5 px-4">Rincian Keperluan</th>
                        <th class="py-3.5 px-4">Lampiran Anda</th>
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
                            <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                {{ $item->jenis_label }}
                            </span>
                            <div class="text-[10px] text-slate-400 mt-1">{{ $item->created_at?->format('d/m/Y H:i') }}</div>
                        </td>
                        <td class="py-3.5 px-4 align-top max-w-xs space-y-1">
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
                                <a href="{{ route('guru.layanan.download_lampiran', $item) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px]">
                                    <i class="fa-solid fa-paperclip text-cyan-600"></i>
                                    <span class="max-w-[140px] truncate">{{ $item->nama_file_lampiran ?: 'Lampiran' }}</span>
                                </a>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 align-top max-w-xs space-y-1.5">
                            @if($item->tanggapan_tu)
                                <p class="text-[11px] text-slate-700 whitespace-pre-line">{{ $item->tanggapan_tu }}</p>
                            @else
                                <span class="text-[11px] text-slate-400 italic">Belum ada tanggapan TU</span>
                            @endif
                            @if($item->file_balasan)
                                <div>
                                    <a href="{{ route('guru.layanan.download_balasan', $item) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] shadow-sm">
                                        <i class="fa-solid fa-download"></i>
                                        <span class="max-w-[150px] truncate">{{ $item->nama_file_balasan ?: 'Unduh Dokumen TU' }}</span>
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
                            @if($item->status === 'pending')
                                <form action="{{ route('guru.layanan.destroy', $item) }}" method="POST" onsubmit="return confirm('Batalkan permintaan layanan ini?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-slate-100" title="Batalkan Permintaan">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            @else
                                <span class="text-[10px] text-slate-400">-</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-slate-400">Belum ada pengajuan layanan guru ke Tata Usaha.</td>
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

<!-- Modal Ajukan Layanan Baru -->
<div id="layananModal" onclick="closeLayananModal()" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden my-auto" onclick="event.stopPropagation()">
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
            <h3 class="font-bold text-sm flex items-center gap-2">
                <i class="fa-solid fa-print text-cyan-400"></i>
                <span>Ajukan Layanan Tata Usaha</span>
            </h3>
            <button type="button" onclick="closeLayananModal()" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form action="{{ route('guru.layanan.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 text-xs">
            @csrf

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1.5">Jenis Layanan <span class="text-rose-500">*</span></label>
                <select name="jenis_layanan" id="jenisLayananSelect" onchange="toggleLayananFields()" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white font-semibold focus:outline-none focus:border-cyan-500">
                    <option value="cetak">Cetak Dokumen / Gambar</option>
                    <option value="surat">Persuratan (Surat Tugas / Keterangan / Undangan)</option>
                    <option value="informasi">Layanan Informasi Lain (Minta Dokumen / Data TU)</option>
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Judul / Nama Keperluan <span class="text-rose-500">*</span></label>
                <input type="text" name="judul" required placeholder="Contoh: Cetak Soal Ulangan Harian / Surat Tugas Lomba" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 focus:outline-none focus:border-cyan-500">
            </div>

            <!-- Field Khusus Cetak Dokumen -->
            <div id="fieldCetak" class="space-y-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Jumlah Cetak (Rangkap)</label>
                    <input type="number" name="jumlah_cetak" value="1" min="1" max="5000" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:border-cyan-500">
                </div>
            </div>

            <!-- Field Khusus Persuratan -->
            <div id="fieldSurat" class="hidden space-y-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Hal / Perihal Surat <span class="text-rose-500">*</span></label>
                    <input type="text" name="perihal_surat" id="inputPerihalSurat" placeholder="Contoh: Permohonan Surat Tugas Pendamping Lomba" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:border-cyan-500">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 uppercase mb-1">Waktu / Tanggal</label>
                        <input type="text" name="waktu_surat" placeholder="Contoh: Senin, 21 Des 2026 • 08.00 WIB" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:border-cyan-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 uppercase mb-1">Tempat</label>
                        <input type="text" name="tempat_surat" placeholder="Contoh: Dinas Pendidikan Kab. Gunungkidul" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 bg-white focus:outline-none focus:border-cyan-500">
                    </div>
                </div>
            </div>

            <!-- Upload Dokumen / Gambar -->
            <div id="fieldUpload">
                <label class="block font-bold text-slate-700 uppercase mb-1">
                    <span id="uploadLabelText">Upload Dokumen atau Gambar</span>
                    <span id="uploadRequiredMark" class="text-rose-500">*</span>
                </label>
                <input type="file" name="file_lampiran" id="inputFileLampiran" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp" class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:font-bold file:bg-cyan-50 file:text-cyan-700 hover:file:bg-cyan-100 border border-slate-300 rounded-xl bg-white">
                <p class="text-[10px] text-slate-400 mt-1">Format: PDF, Word, Excel, PowerPoint, atau Gambar (maks. 20 MB).</p>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">
                    <span id="deskripsiLabelText">Catatan / Keterangan Tambahan</span>
                    <span id="deskripsiRequiredMark" class="text-rose-500 hidden">*</span>
                </label>
                <textarea name="deskripsi" id="inputDeskripsi" rows="3" placeholder="Tuliskan detail ukuran kertas, warna/hitam-putih, rincian surat, atau dokumen yang dibutuhkan dari TU..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 focus:outline-none focus:border-cyan-500"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeLayananModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold hover:bg-slate-50">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white font-bold">Kirim ke Tata Usaha</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openLayananModal() {
        toggleLayananFields();
        const modal = document.getElementById('layananModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeLayananModal() {
        const modal = document.getElementById('layananModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function toggleLayananFields() {
        const jenis = document.getElementById('jenisLayananSelect').value;
        const fieldCetak = document.getElementById('fieldCetak');
        const fieldSurat = document.getElementById('fieldSurat');
        const inputPerihal = document.getElementById('inputPerihalSurat');
        const inputFile = document.getElementById('inputFileLampiran');
        const uploadReqMark = document.getElementById('uploadRequiredMark');
        const uploadLabel = document.getElementById('uploadLabelText');
        const deskripsiReqMark = document.getElementById('deskripsiRequiredMark');
        const inputDeskripsi = document.getElementById('inputDeskripsi');

        fieldCetak.classList.toggle('hidden', jenis !== 'cetak');
        fieldSurat.classList.toggle('hidden', jenis !== 'surat');

        inputPerihal.required = (jenis === 'surat');
        inputFile.required = (jenis === 'cetak');
        uploadReqMark.classList.toggle('hidden', jenis !== 'cetak');
        uploadLabel.textContent = jenis === 'cetak'
            ? 'Upload Dokumen atau Gambar untuk Dicetak'
            : 'Lampiran Pendukung (Opsional)';

        inputDeskripsi.required = (jenis === 'informasi');
        deskripsiReqMark.classList.toggle('hidden', jenis !== 'informasi');
    }
</script>
@endpush
@endsection
