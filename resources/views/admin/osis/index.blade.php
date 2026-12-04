@extends('layouts.admin')

@section('page_title', 'Kelola Pemilihan OSIS (Pilketos)')

@section('content')
<div class="space-y-6">

    <!-- Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-900">Manajemen Pemilihan Ketua &amp; Wakil Ketua OSIS</h2>
            <p class="text-xs text-slate-500 mt-1">Kelola periode pemilihan, pasangan calon, pantau perolehan suara real-time, dan daftar pemilih.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('osis.landing') }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs transition">
                <i class="fa-solid fa-arrow-up-right-from-square text-brand-600"></i>
                <span>Lihat Halaman Pilketos</span>
            </a>
            <button type="button" onclick="openModal('addElectionModal')" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-sm transition">
                <i class="fa-solid fa-plus"></i>
                <span>Buat Periode Pemilihan</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700"><i class="fa-solid fa-xmark"></i></button>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700"><i class="fa-solid fa-xmark"></i></button>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            <div class="font-bold">Terjadi kesalahan input:</div>
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Daftar Periode Pemilihan -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-900 text-sm">Daftar Periode Pemilihan OSIS</h3>
            <span class="text-xs text-slate-400">{{ $elections->count() }} periode</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Judul Pemilihan</th>
                        <th class="px-4 py-3">Tahun Ajaran</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Paslon / Suara</th>
                        <th class="px-4 py-3">Hasil Publik</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($elections as $el)
                    <tr class="{{ $selectedElection && $selectedElection->id === $el->id ? 'bg-brand-50/40' : 'hover:bg-slate-50' }}">
                        <td class="px-5 py-3.5">
                            <a href="{{ route('admin.osis.index', ['election_id' => $el->id]) }}" class="font-bold text-slate-900 hover:text-brand-600">
                                {{ $el->judul }}
                            </a>
                            @if($el->is_active)
                                <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">AKTIF DI WEB</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-slate-600 font-medium">{{ $el->academicYear?->full_label ?? '-' }}</td>
                        <td class="px-4 py-3.5">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $el->status_badge_class }}">
                                {{ $el->status_label }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 font-mono text-slate-700">
                            {{ $el->candidates_count }} Paslon &bull; <strong>{{ $el->votes_count }}</strong> Suara
                        </td>
                        <td class="px-4 py-3.5">
                            @if($el->tampilkan_hasil)
                                <span class="text-emerald-700 font-bold"><i class="fa-solid fa-eye mr-1"></i>Tampil</span>
                            @else
                                <span class="text-slate-400 font-semibold"><i class="fa-solid fa-eye-slash mr-1"></i>Tersembunyi</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                @if(!$el->is_active)
                                    <form action="{{ route('admin.osis.elections.activate', $el) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-[11px] border border-emerald-200 transition">
                                            Aktifkan
                                        </button>
                                    </form>
                                @endif
                                <button type="button" onclick='openEditElectionModal(@json($el))' class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition">
                                    Edit
                                </button>
                                <form action="{{ route('admin.osis.elections.destroy', $el) }}" method="POST" class="inline" onsubmit="return confirm('Hapus periode pemilihan ini beserta seluruh kandidat dan suaranya?')">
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
                        <td colspan="6" class="px-5 py-10 text-center text-slate-400">
                            Belum ada periode pemilihan OSIS. Klik <strong>Buat Periode Pemilihan</strong> untuk memulai.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($selectedElection)
        <!-- Stat Cards Pemilihan Terpilih -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
                <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Pemilih (DPT)</div>
                <div class="text-2xl font-extrabold text-slate-900 font-mono mt-1">{{ number_format($totalDpt) }}</div>
                <div class="text-[11px] text-slate-400 mt-0.5">Siswa aktif &amp; guru terdaftar</div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-emerald-200 shadow-sm">
                <div class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider">Suara Masuk</div>
                <div class="text-2xl font-extrabold text-emerald-700 font-mono mt-1">{{ number_format($totalSuara) }}</div>
                <div class="text-[11px] text-emerald-600 mt-0.5">Sudah menggunakan hak pilih</div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-amber-200 shadow-sm">
                <div class="text-[11px] font-bold text-amber-700 uppercase tracking-wider">Belum Memilih</div>
                <div class="text-2xl font-extrabold text-amber-700 font-mono mt-1">{{ number_format($belumMemilih) }}</div>
                <div class="text-[11px] text-amber-600 mt-0.5">Siswa belum login memilih</div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-brand-200 shadow-sm">
                <div class="text-[11px] font-bold text-brand-700 uppercase tracking-wider">Partisipasi</div>
                <div class="text-2xl font-extrabold text-brand-700 font-mono mt-1">{{ $partisipasi }}%</div>
                <div class="text-[11px] text-brand-600 mt-0.5">Tingkat kehadiran pemilih</div>
            </div>
        </div>

        <!-- Pasangan Calon & Perolehan Suara -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                <div>
                    <span class="text-[10px] font-bold text-brand-600 uppercase tracking-wider">Pasangan Calon &amp; Perolehan Suara</span>
                    <h3 class="text-lg font-extrabold text-slate-900">{{ $selectedElection->judul }}</h3>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if($totalSuara > 0)
                        <form action="{{ route('admin.osis.elections.reset_votes', $selectedElection) }}" method="POST" onsubmit="return confirm('Reset semua suara pada pemilihan ini? Data suara akan dikosongkan.')">
                            @csrf
                            <button type="submit" class="px-3.5 py-2 rounded-xl border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold text-xs transition">
                                <i class="fa-solid fa-rotate-left mr-1"></i> Reset Suara
                            </button>
                        </form>
                    @endif
                    <button type="button" onclick="openModal('addCandidateModal')" class="px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs shadow-sm transition">
                        <i class="fa-solid fa-user-plus mr-1"></i> Tambah Paslon
                    </button>
                </div>
            </div>

            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
                @forelse($selectedElection->candidates as $cand)
                    @php
                        $persen = $totalSuara > 0 ? round(($cand->votes_count / $totalSuara) * 100, 1) : 0;
                    @endphp
                    <div class="rounded-2xl border border-slate-200 overflow-hidden bg-slate-50 flex flex-col justify-between">
                        <div>
                            <div class="relative h-48 bg-slate-200 overflow-hidden">
                                @if($cand->foto)
                                    <img src="{{ asset($cand->foto) }}" alt="Paslon {{ $cand->nomor_urut }}" class="w-full h-full object-cover object-top">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-slate-400">
                                        <i class="fa-solid fa-user-tie text-4xl"></i>
                                    </div>
                                @endif
                                <span class="absolute top-2.5 left-2.5 px-3 py-1 rounded-lg bg-slate-900/90 text-amber-400 font-extrabold text-xs">
                                    NO. {{ $cand->nomor_urut }}
                                </span>
                            </div>

                            <div class="p-4 space-y-3 bg-white">
                                <div>
                                    <h4 class="font-extrabold text-slate-900 text-sm">{{ $cand->display_name }}</h4>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        Ketua: {{ $cand->nama_ketua }} ({{ $cand->kelas_ketua ?: '-' }})
                                        @if($cand->nama_wakil)
                                            <br>Wakil: {{ $cand->nama_wakil }} ({{ $cand->kelas_wakil ?: '-' }})
                                        @endif
                                    </div>
                                </div>

                                <!-- Perolehan Suara -->
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                                    <div class="flex items-center justify-between text-xs font-extrabold">
                                        <span class="text-slate-600">Perolehan Suara</span>
                                        <span class="text-brand-700 font-mono">{{ $cand->votes_count }} Suara ({{ $persen }}%)</span>
                                    </div>
                                    <div class="w-full h-2.5 rounded-full bg-slate-200 overflow-hidden">
                                        <div class="h-full bg-brand-600 rounded-full" style="width: {{ $persen }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="px-4 py-3 bg-white border-t border-slate-100 flex items-center justify-end gap-2">
                            <button type="button" onclick='openEditCandidateModal(@json($cand))' class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                                <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                            </button>
                            <form action="{{ route('admin.osis.candidates.destroy', $cand) }}" method="POST" onsubmit="return confirm('Hapus Paslon No. {{ $cand->nomor_urut }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs transition">
                                    <i class="fa-solid fa-trash mr-1"></i> Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="md:col-span-3 py-10 text-center text-slate-400 text-xs">
                        Belum ada pasangan calon pada periode ini. Klik <strong>Tambah Paslon</strong> untuk menambahkan kandidat.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Daftar Pemilih yang Sudah Memilih -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Log Kehadiran Pemilih (Sudah Memilih)</h3>
                    <p class="text-[11px] text-slate-400">Catatan siswa yang telah menggunakan hak pilih untuk mencegah pemilihan ganda.</p>
                </div>
                <span class="font-mono text-xs font-bold text-brand-700 bg-brand-50 px-3 py-1 rounded-full border border-brand-200">{{ $totalSuara }} Pemilih</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] font-bold border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">NIS / ID</th>
                            <th class="px-4 py-3">Nama Pemilih</th>
                            <th class="px-4 py-3">Kelas / Peran</th>
                            <th class="px-4 py-3">Waktu Memilih</th>
                            <th class="px-5 py-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentVoters as $v)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-mono font-bold text-slate-700">{{ $v->nis_pemilih ?: ($v->voter?->nis ?? $v->voter?->username ?? '-') }}</td>
                            <td class="px-4 py-3 font-bold text-slate-900">{{ $v->voter?->nama_lengkap ?? 'Siswa' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $v->kelas_pemilih ?: ($v->voter?->kelas ?? '-') }}</td>
                            <td class="px-4 py-3 text-slate-500">{{ $v->voted_at ? $v->voted_at->format('d M Y, H:i:s') : '-' }} WIB</td>
                            <td class="px-5 py-3 text-right">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Sah / Tercatat</span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-400">Belum ada suara masuk pada periode ini.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(method_exists($recentVoters, 'hasPages') && $recentVoters->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $recentVoters->links() }}
                </div>
            @endif
        </div>
    @endif

</div>

<!-- Modal Buat Periode Pemilihan -->
<div id="addElectionModal" class="modal-overlay fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true">
    <div class="modal-dialog bg-white rounded-3xl p-6 sm:p-7 max-w-lg w-full shadow-2xl space-y-5 my-auto relative border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="font-extrabold text-slate-900 text-base">Buat Periode Pemilihan OSIS</h3>
            <button type="button" onclick="closeModal('addElectionModal')" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form action="{{ route('admin.osis.elections.store') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Judul Pemilihan <span class="text-rose-500">*</span></label>
                <input type="text" name="judul" required placeholder="Contoh: Pemilihan Ketua & Wakil Ketua OSIS 2026/2027" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Tahun Ajaran</label>
                    <select name="academic_year_id" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                        <option value="">-- Otomatis (TA Aktif) --</option>
                        @foreach($academicYears as $ay)
                            <option value="{{ $ay->id }}">{{ $ay->full_label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                        <option value="draft">Persiapan / Draft</option>
                        <option value="berlangsung" selected>Sedang Berlangsung (Buka Voting)</option>
                        <option value="selesai">Pemilihan Selesai</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Waktu Mulai (Opsional)</label>
                    <input type="datetime-local" name="waktu_mulai" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Waktu Selesai (Opsional)</label>
                    <input type="datetime-local" name="waktu_selesai" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Deskripsi / Keterangan</label>
                <textarea name="deskripsi" rows="2" placeholder="Keterangan singkat pemilihan OSIS..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none"></textarea>
            </div>
            <div class="space-y-2 pt-1">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span class="font-semibold text-slate-700">Jadikan Pemilihan Aktif di Halaman Publik</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="tampilkan_hasil" value="1" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span class="font-semibold text-slate-700">Tampilkan Hasil Quick Count di Halaman Publik</span>
                </label>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('addElectionModal')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold">Simpan Periode</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Periode Pemilihan -->
<div id="editElectionModal" class="modal-overlay fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true">
    <div class="modal-dialog bg-white rounded-3xl p-6 sm:p-7 max-w-lg w-full shadow-2xl space-y-5 my-auto relative border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="font-extrabold text-slate-900 text-base">Edit Periode Pemilihan OSIS</h3>
            <button type="button" onclick="closeModal('editElectionModal')" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form id="editElectionForm" method="POST" class="space-y-4 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Judul Pemilihan <span class="text-rose-500">*</span></label>
                <input type="text" name="judul" id="edit_el_judul" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Tahun Ajaran</label>
                    <select name="academic_year_id" id="edit_el_ta" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                        <option value="">-- Pilih Tahun Ajaran --</option>
                        @foreach($academicYears as $ay)
                            <option value="{{ $ay->id }}">{{ $ay->full_label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Status</label>
                    <select name="status" id="edit_el_status" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                        <option value="draft">Persiapan / Draft</option>
                        <option value="berlangsung">Sedang Berlangsung (Buka Voting)</option>
                        <option value="selesai">Pemilihan Selesai</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Waktu Mulai</label>
                    <input type="datetime-local" name="waktu_mulai" id="edit_el_mulai" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Waktu Selesai</label>
                    <input type="datetime-local" name="waktu_selesai" id="edit_el_selesai" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Deskripsi</label>
                <textarea name="deskripsi" id="edit_el_deskripsi" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none"></textarea>
            </div>
            <div class="space-y-2 pt-1">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" id="edit_el_active" value="1" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span class="font-semibold text-slate-700">Jadikan Pemilihan Aktif di Halaman Publik</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="tampilkan_hasil" id="edit_el_hasil" value="1" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span class="font-semibold text-slate-700">Tampilkan Hasil Quick Count di Halaman Publik</span>
                </label>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('editElectionModal')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold">Perbarui</button>
            </div>
        </form>
    </div>
</div>

@if($selectedElection)
<!-- Modal Tambah Paslon -->
<div id="addCandidateModal" class="modal-overlay fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true">
    <div class="modal-dialog bg-white rounded-3xl p-6 sm:p-7 max-w-xl w-full shadow-2xl space-y-5 my-auto relative border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="font-extrabold text-slate-900 text-base">Tambah Pasangan Calon OSIS</h3>
            <button type="button" onclick="closeModal('addCandidateModal')" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form action="{{ route('admin.osis.candidates.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
            @csrf
            <input type="hidden" name="osis_election_id" value="{{ $selectedElection->id }}">

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">No. Urut <span class="text-rose-500">*</span></label>
                    <input type="number" name="nomor_urut" min="1" value="{{ ($selectedElection->candidates->max('nomor_urut') ?? 0) + 1 }}" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 font-mono font-bold focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-700 uppercase mb-1">Slogan / Tagline</label>
                    <input type="text" name="slogan" placeholder="Contoh: Bersama Membangun Espega Berprestasi" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div class="col-span-2">
                    <label class="block font-bold text-slate-700 uppercase mb-1">Nama Calon Ketua <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_ketua" required placeholder="Nama lengkap calon ketua" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Kelas Ketua</label>
                    <input type="text" name="kelas_ketua" placeholder="Misal: 8A" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div class="col-span-2">
                    <label class="block font-bold text-slate-700 uppercase mb-1">Nama Calon Wakil (Opsional)</label>
                    <input type="text" name="nama_wakil" placeholder="Nama lengkap calon wakil" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Kelas Wakil</label>
                    <input type="text" name="kelas_wakil" placeholder="Misal: 7B" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Foto Pasangan Calon (Otomatis WebP)</label>
                <input type="file" name="foto" accept="image/*" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Visi</label>
                <textarea name="visi" rows="2" placeholder="Tuliskan visi pasangan calon..." class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none"></textarea>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Misi</label>
                <textarea name="misi" rows="3" placeholder="Tuliskan misi & program kerja..." class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('addCandidateModal')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold">Simpan Paslon</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Paslon -->
<div id="editCandidateModal" class="modal-overlay fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true">
    <div class="modal-dialog bg-white rounded-3xl p-6 sm:p-7 max-w-xl w-full shadow-2xl space-y-5 my-auto relative border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="font-extrabold text-slate-900 text-base">Edit Data Pasangan Calon</h3>
            <button type="button" onclick="closeModal('editCandidateModal')" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form id="editCandidateForm" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">No. Urut <span class="text-rose-500">*</span></label>
                    <input type="number" name="nomor_urut" id="edit_cand_nomor" min="1" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 font-mono font-bold focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-700 uppercase mb-1">Slogan / Tagline</label>
                    <input type="text" name="slogan" id="edit_cand_slogan" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div class="col-span-2">
                    <label class="block font-bold text-slate-700 uppercase mb-1">Nama Calon Ketua <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_ketua" id="edit_cand_ketua" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Kelas Ketua</label>
                    <input type="text" name="kelas_ketua" id="edit_cand_kelas_ketua" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div class="col-span-2">
                    <label class="block font-bold text-slate-700 uppercase mb-1">Nama Calon Wakil</label>
                    <input type="text" name="nama_wakil" id="edit_cand_wakil" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 uppercase mb-1">Kelas Wakil</label>
                    <input type="text" name="kelas_wakil" id="edit_cand_kelas_wakil" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Ganti Foto (Opsional, Otomatis WebP)</label>
                <input type="file" name="foto" accept="image/*" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50">
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Visi</label>
                <textarea name="visi" id="edit_cand_visi" rows="2" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none"></textarea>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Misi</label>
                <textarea name="misi" id="edit_cand_misi" rows="3" class="w-full px-3 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-brand-500 focus:outline-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeModal('editCandidateModal')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold">Perbarui Paslon</button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
    function toDateTimeLocal(val) {
        if (!val) return '';
        const d = new Date(val);
        if (isNaN(d.getTime())) return '';
        const pad = n => n < 10 ? '0' + n : n;
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
    }

    function openEditElectionModal(el) {
        document.getElementById('editElectionForm').action = '/admin/osis/elections/' + el.id;
        document.getElementById('edit_el_judul').value = el.judul || '';
        document.getElementById('edit_el_ta').value = el.academic_year_id || '';
        document.getElementById('edit_el_status').value = el.status || 'draft';
        document.getElementById('edit_el_mulai').value = toDateTimeLocal(el.waktu_mulai);
        document.getElementById('edit_el_selesai').value = toDateTimeLocal(el.waktu_selesai);
        document.getElementById('edit_el_deskripsi').value = el.deskripsi || '';
        document.getElementById('edit_el_active').checked = !!el.is_active;
        document.getElementById('edit_el_hasil').checked = !!el.tampilkan_hasil;
        openModal('editElectionModal');
    }

    function openEditCandidateModal(cand) {
        document.getElementById('editCandidateForm').action = '/admin/osis/candidates/' + cand.id;
        document.getElementById('edit_cand_nomor').value = cand.nomor_urut || 1;
        document.getElementById('edit_cand_slogan').value = cand.slogan || '';
        document.getElementById('edit_cand_ketua').value = cand.nama_ketua || '';
        document.getElementById('edit_cand_kelas_ketua').value = cand.kelas_ketua || '';
        document.getElementById('edit_cand_wakil').value = cand.nama_wakil || '';
        document.getElementById('edit_cand_kelas_wakil').value = cand.kelas_wakil || '';
        document.getElementById('edit_cand_visi').value = cand.visi || '';
        document.getElementById('edit_cand_misi').value = cand.misi || '';
        openModal('editCandidateModal');
    }
</script>
@endsection
