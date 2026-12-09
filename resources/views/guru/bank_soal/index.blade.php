@extends('layouts.guru')

@section('page_title', 'Bank Soal Saya')

@section('content')
<div class="space-y-4 sm:space-y-6">

    <!-- Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <h2 class="text-lg sm:text-xl font-bold text-slate-900">Kelola Paket Bank Soal Anda</h2>
            <p class="text-sm text-slate-500 mt-1 leading-relaxed">Buat paket soal baru, edit butir soal, dan atur rilis kelas sasaran ujian.</p>
        </div>
        <button type="button" onclick="openModal('addBankModal')" class="inline-flex min-h-11 w-full sm:w-auto justify-center items-center gap-2 px-4 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-sm shadow transition-colors">
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Buat Bank Soal Baru</span>
        </button>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-xl sm:rounded-2xl p-3 sm:p-4 border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('guru.bank_soal.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama bank soal..." class="min-h-11 w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-cyan-500 focus:outline-none">
            </div>
            <div>
                <select name="subject_id" onchange="this.form.submit()" class="min-h-11 w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-cyan-500 focus:outline-none">
                    <option value="">Semua Mapel</option>
                    @foreach($subjects as $s)
                        <option value="{{ $s->id }}" {{ request('subject_id') == $s->id ? 'selected' : '' }}>{{ $s->nama_mapel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="min-h-11 rounded-xl bg-slate-900 px-4 py-2 text-sm font-bold text-white">Filter</button>
                @if(request()->hasAny(['q', 'subject_id']))
                    <a href="{{ route('guru.bank_soal.index') }}" class="inline-flex min-h-11 items-center rounded-xl border border-slate-200 px-3 py-2 text-sm font-bold text-slate-500">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Grid Bank Soal Cards -->
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-6">
        @forelse($banks as $b)
        <div class="min-w-0 bg-white rounded-xl sm:rounded-3xl p-4 sm:p-6 border border-slate-200 shadow-sm flex flex-col justify-between hover:border-cyan-400 hover:shadow-md transition-all">
            <div class="space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <span class="min-w-0 break-words px-2.5 py-1 rounded-lg bg-cyan-50 text-cyan-700 font-bold text-xs border border-cyan-100">
                        {{ $b->subject->nama_mapel ?? 'Mata Pelajaran' }}
                    </span>
                    @if($b->status_rilis === 'rilis')
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Rilis
                        </span>
                    @else
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                            Draft
                        </span>
                    @endif
                </div>

                <h3 class="break-words font-bold text-slate-900 text-base leading-snug">
                    {{ $b->nama_bank }}
                </h3>

                <div class="text-xs text-slate-500 space-y-1">
                    <div><i class="fa-solid fa-list-check mr-1.5 text-slate-400"></i> Jumlah: <strong>{{ $b->questions_count }} Butir Soal</strong></div>
                    <div><i class="fa-solid fa-users mr-1.5 text-slate-400"></i> Kelas Rilis: <strong>{{ $b->kelas_rilis ?: 'Belum Dirilis' }}</strong></div>
                </div>
            </div>

            <div class="pt-4 mt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <a href="{{ route('guru.questions.index', $b) }}" class="flex min-h-11 flex-1 items-center justify-center rounded-xl bg-cyan-600 px-3 py-2 text-center text-xs font-bold text-white transition-colors hover:bg-cyan-700">
                    <i class="fa-solid fa-pen-to-square mr-1"></i> Soal
                </a>
                @if($b->status_rilis === 'draft')
                <button type="button" data-release-action="{{ route('guru.bank_soal.release', $b) }}" data-bank-name="{{ $b->nama_bank }}" onclick="openBankReleaseModal(this)" class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl border border-emerald-200 px-3 py-2 text-xs font-bold text-emerald-700 transition-colors hover:bg-emerald-50">
                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    <span>Rilis</span>
                </button>
                @else
                <form action="{{ route('guru.bank_soal.unrelease', $b) }}" method="POST" onsubmit="return confirm(this.dataset.confirmMessage)" data-confirm-message="Jadikan paket {{ $b->nama_bank }} sebagai Draft? Kelas sasaran tidak lagi mendapat akses ke soal ini.">
                    @csrf
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl border border-amber-300 px-3 py-2 text-xs font-bold text-amber-800 transition-colors hover:bg-amber-50">
                        <i class="fa-solid fa-file-pen" aria-hidden="true"></i>
                        <span>Jadikan Draft</span>
                    </button>
                </form>
                @endif
                <a href="{{ route('guru.questions.export_pdf', $b) }}" target="_blank" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-xs text-white hover:bg-slate-800" title="Cetak PDF Naskah Soal">
                    <i class="fa-solid fa-file-pdf"></i>
                </a>
                <a href="{{ route('guru.questions.export_excel', $b) }}" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-xs text-white hover:bg-emerald-700" title="Export Excel">
                    <i class="fa-solid fa-file-excel"></i>
                </a>
                <form action="{{ route('guru.bank_soal.destroy', $b) }}" method="POST" onsubmit="return confirm('Hapus paket bank soal ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="flex h-11 w-11 items-center justify-center rounded-xl text-slate-400 transition-colors hover:bg-slate-100 hover:text-rose-600" title="Hapus Paket">
                        <i class="fa-solid fa-trash-can text-sm"></i>
                    </button>
                </form>
            </div>
        </div>
        @empty
        <div class="col-span-full bg-white rounded-xl sm:rounded-3xl p-8 sm:p-12 text-center text-sm text-slate-400 border border-slate-200">
            <i class="fa-solid fa-folder-open text-4xl mb-3 text-slate-300"></i>
            <p>Belum ada paket bank soal. Klik tombol "Buat Bank Soal Baru" di atas untuk memulai.</p>
        </div>
        @endforelse
    </div>

    <dialog id="releaseBankModal" class="w-[calc(100%-2rem)] max-w-lg rounded-xl border-0 p-0 shadow-2xl backdrop:bg-slate-900/60" onclick="if (event.target === this) this.close()">
        <div class="max-h-[90vh] overflow-y-auto bg-white p-4 sm:p-6">
            <div class="mb-4 flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                <div>
                    <h3 id="releaseBankTitle" class="text-lg font-extrabold text-slate-900">Rilis Paket Bank Soal</h3>
                    <p class="mt-1 text-sm text-slate-600">Pilih kelas tujuan untuk <span id="releaseBankName" class="font-semibold text-slate-900"></span>.</p>
                </div>
                <button type="button" onclick="document.getElementById('releaseBankModal').close()" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-cyan-700" aria-label="Tutup dialog rilis">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <form id="releaseBankForm" method="POST" onsubmit="return requireReleaseClass(this)" class="space-y-4">
                @csrf
                <fieldset>
                    <legend class="mb-2 text-sm font-bold text-slate-800">Kelas yang mendapat akses</legend>
                    <div class="grid grid-cols-2 gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3 sm:grid-cols-3">
                        @forelse($classesList as $className)
                        <label class="flex min-h-10 cursor-pointer items-center gap-2 rounded-md px-2 text-sm font-medium text-slate-800 hover:bg-white">
                            <input type="checkbox" name="kelas_rilis[]" value="{{ $className }}" class="h-4 w-4 rounded border-slate-400 text-cyan-700 focus:ring-cyan-700">
                            <span>{{ $className }}</span>
                        </label>
                        @empty
                        <p class="col-span-full text-sm text-slate-700">Belum ada kelas siswa yang dapat dipilih.</p>
                        @endforelse
                    </div>
                    <p class="mt-2 text-xs text-slate-600">Pilih minimal satu kelas. Soal akan tersedia bagi kelas yang dipilih.</p>
                </fieldset>
                <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">
                    <button type="button" onclick="document.getElementById('releaseBankModal').close()" class="min-h-11 rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" @disabled(empty($classesList)) class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-800 disabled:cursor-not-allowed disabled:bg-slate-400">
                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                        <span>Rilis Paket</span>
                    </button>
                </div>
            </form>
        </div>
    </dialog>

    @if($banks->hasPages())
    <div class="p-4 bg-white rounded-2xl border border-slate-200">
        {{ $banks->links() }}
    </div>
    @endif

</div>

<!-- Modal Tambah Bank Soal -->
<div id="addBankModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true">
    <div class="bg-white rounded-xl sm:rounded-3xl p-4 sm:p-8 max-w-lg w-full shadow-2xl space-y-5 my-auto relative animate-fadeIn" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="font-extrabold text-slate-900 text-lg">Buat Paket Bank Soal Baru</h3>
            <button type="button" onclick="closeModal('addBankModal')" class="w-9 h-9 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition-colors" title="Tutup Modal"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>

        <form action="{{ route('guru.bank_soal.store') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Nama Paket Bank Soal</label>
                <input type="text" name="nama_bank" required placeholder="Contoh: Bank Soal Matematika Kelas 8" class="min-h-11 w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-cyan-500 focus:outline-none">
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Mata Pelajaran</label>
                <select name="subject_id" required class="min-h-11 w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:ring-2 focus:ring-cyan-500 focus:outline-none">
                    @foreach($subjects as $s)
                        <option value="{{ $s->id }}">{{ $s->nama_mapel }} (Kelas {{ $s->kelas }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-700 uppercase mb-1">Rilis ke Rombel Kelas (Bisa Pilih Beberapa)</label>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 p-3 rounded-xl border border-slate-200 bg-slate-50">
                    @foreach($classesList as $k)
                    <label class="flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" name="kelas_rilis[]" value="{{ $k }}" class="rounded text-cyan-600">
                        <span class="text-xs font-semibold">{{ $k }}</span>
                    </label>
                    @endforeach
                </div>
                <span class="text-[10px] text-slate-400 mt-1 block">Jika tidak ada yang dicentang, paket disimpan sebagai status Draft.</span>
            </div>

            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="closeModal('addBankModal')" class="min-h-11 px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold hover:bg-slate-50">Batal</button>
                <button type="submit" class="min-h-11 px-5 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white font-bold">Simpan Paket</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
    function closeModal(id) { document.getElementById(id).classList.add('hidden'); }

    function openBankReleaseModal(button) {
        document.getElementById('releaseBankForm').action = button.dataset.releaseAction;
        document.getElementById('releaseBankName').textContent = button.dataset.bankName;
        document.getElementById('releaseBankModal').showModal();
    }

    function requireReleaseClass(form) {
        const hasSelectedClass = Array.from(form.querySelectorAll('input[name="kelas_rilis[]"]')).some((input) => input.checked);
        if (!hasSelectedClass) {
            alert('Pilih minimal satu kelas untuk merilis paket.');
            return false;
        }

        return true;
    }
</script>
@endsection

