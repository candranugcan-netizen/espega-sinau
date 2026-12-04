@extends('layouts.app')

@section('title', 'Bilik Suara Pemilihan OSIS - SMP Negeri 3 Ngawen')

@section('body')
<div class="min-h-screen bg-slate-50 flex flex-col font-sans">

    <!-- Topbar Bilik Suara (2 Warna: Slate & Brand Blue) -->
    <header class="sticky top-0 z-40 bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <img src="/assets/img/logo-espega.png" alt="Logo SMPN 3 Ngawen" class="w-9 h-9 object-contain shrink-0">
                <div class="min-w-0">
                    <span class="block text-sm sm:text-base font-extrabold text-slate-900 truncate">Bilik Suara Digital</span>
                    <span class="block text-[10px] sm:text-xs font-semibold text-brand-600 truncate">{{ $election?->judul ?? 'Pemilihan OSIS' }}</span>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <div class="hidden sm:block text-right">
                    <div class="text-xs font-extrabold text-slate-900">{{ $voter->nama_lengkap }}</div>
                    <div class="text-[11px] text-slate-500 font-mono">
                        @if($voter->isGuru())
                            Guru &bull; {{ $voter->username }}
                        @else
                            NIS: {{ $voter->nis ?: $voter->username }} &bull; {{ $voter->kelas ?: '-' }}
                        @endif
                    </div>
                </div>
                <form action="{{ route('osis.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-300 bg-slate-50 hover:bg-slate-100 text-slate-700 font-bold text-xs transition whitespace-nowrap">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-7xl w-full mx-auto px-3.5 sm:px-6 lg:px-8 py-5 sm:py-8 space-y-5">

        <!-- Identitas Pemilih -->
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-brand-50 text-brand-600 border border-brand-200 flex items-center justify-center font-bold text-base sm:text-lg shrink-0">
                    <i class="fa-solid {{ $voter->isGuru() ? 'fa-chalkboard-user' : 'fa-user-graduate' }}"></i>
                </div>
                <div class="min-w-0">
                    <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Pemilih Terverifikasi</div>
                    <div class="text-sm sm:text-base font-extrabold text-slate-900 truncate">{{ $voter->nama_lengkap }}</div>
                    <div class="text-xs text-slate-500 font-mono truncate">
                        @if($voter->isGuru())
                            Guru / Tenaga Pendidik &bull; {{ $voter->username }}
                        @else
                            NIS: {{ $voter->nis ?: $voter->username }} &bull; Kelas: {{ $voter->kelas ?: '-' }}
                        @endif
                    </div>
                </div>
            </div>

            @if($existingVote)
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-brand-50 text-brand-700 border border-brand-200 text-xs font-extrabold self-start sm:self-auto shrink-0">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>Sudah Memilih</span>
                </span>
            @elseif($election && $election->isOpenForVoting())
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 text-slate-800 border border-slate-200 text-xs font-extrabold self-start sm:self-auto shrink-0">
                    <i class="fa-solid fa-hourglass-half text-brand-600"></i>
                    <span>Silakan Pilih Paslon</span>
                </span>
            @endif
        </div>

        @if(!$election)
            <div class="bg-white rounded-2xl p-6 sm:p-10 border border-slate-200 text-center space-y-3">
                <i class="fa-solid fa-calendar-xmark text-3xl text-slate-300"></i>
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900">Belum Ada Pemilihan OSIS Aktif</h2>
                <p class="text-xs text-slate-500 max-w-md mx-auto">Saat ini belum ada periode pemilihan OSIS yang dibuka oleh panitia.</p>
                <a href="{{ route('osis.landing') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 text-white text-xs font-bold">Kembali ke Halaman Pilketos</a>
            </div>
        @elseif($existingVote)
            <!-- Bukti Sudah Memilih -->
            <div class="bg-white rounded-2xl p-5 sm:p-8 border border-brand-200 shadow-sm text-center max-w-xl mx-auto space-y-4">
                <div class="w-14 h-14 rounded-2xl bg-brand-50 text-brand-600 border border-brand-200 flex items-center justify-center mx-auto text-2xl">
                    <i class="fa-solid fa-check-double"></i>
                </div>
                <div class="space-y-1.5">
                    <span class="inline-block px-3 py-1 rounded-full bg-brand-50 text-brand-700 border border-brand-200 text-[11px] font-extrabold uppercase">Suara Tercatat</span>
                    <h2 class="text-lg sm:text-2xl font-extrabold text-slate-900">Terima Kasih Atas Partisipasi Anda!</h2>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Hak suara Anda pada <strong>{{ $election->judul }}</strong> telah berhasil direkam pada
                        <strong>{{ $existingVote->voted_at ? $existingVote->voted_at->format('d F Y, H:i') : '-' }} WIB</strong>.
                    </p>
                </div>

                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600 leading-relaxed">
                    Untuk menjaga asas <strong>LUBER &amp; JURDIL</strong>, setiap siswa hanya dapat memilih satu kali dan pilihan suara bersifat rahasia.
                </div>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-2.5 pt-1">
                    <a href="{{ route('osis.landing') }}" class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs transition">
                        Halaman Pilketos
                    </a>
                    <form action="{{ route('osis.logout') }}" method="POST" class="w-full sm:w-auto">
                        @csrf
                        <button type="submit" class="w-full px-6 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition">
                            Selesai &amp; Keluar
                        </button>
                    </form>
                </div>
            </div>
        @elseif(!$election->isOpenForVoting())
            <!-- Pemilihan Sedang Ditutup -->
            <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-sm text-center max-w-xl mx-auto space-y-3">
                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-600 border border-slate-200 flex items-center justify-center mx-auto text-xl">
                    <i class="fa-solid fa-lock"></i>
                </div>
                <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">Pemungutan Suara Belum / Tidak Dibuka</h2>
                <p class="text-xs sm:text-sm text-slate-600">
                    Status pemilihan saat ini: <strong>{{ $election->status_label }}</strong>.
                    @if($election->waktu_mulai && $election->waktu_selesai)
                        Jadwal: {{ $election->waktu_mulai->format('d M Y H:i') }} s/d {{ $election->waktu_selesai->format('d M Y H:i') }}.
                    @endif
                </p>
                <a href="{{ route('osis.landing') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 text-white text-xs font-bold">
                    Kembali ke Halaman Pilketos
                </a>
            </div>
        @else
            <!-- Form Pemilihan Paslon -->
            <div class="space-y-4">
                <div class="text-center max-w-2xl mx-auto">
                    <h2 class="text-lg sm:text-2xl font-extrabold text-slate-900">Pilih Pasangan Calon OSIS</h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">Klik tombol <strong>Pilih Paslon</strong> pada kandidat pilihan Anda.</p>
                </div>

                <form id="osisVoteForm" action="{{ route('osis.vote.post') }}" method="POST">
                    @csrf
                    <input type="hidden" name="osis_candidate_id" id="selected_candidate_id">
                </form>

                <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-5">
                    @forelse($candidates as $cand)
                    @php
                        $depanKetua = explode(' ', trim($cand->nama_ketua))[0] ?? $cand->nama_ketua;
                        $depanWakil = $cand->nama_wakil ? (explode(' ', trim($cand->nama_wakil))[0] ?? $cand->nama_wakil) : null;
                        $namaDepanPaslon = $depanWakil ? ($depanKetua . ' & ' . $depanWakil) : $depanKetua;
                    @endphp
                    <div class="bg-white rounded-2xl border border-slate-200 hover:border-brand-500 shadow-sm overflow-hidden flex flex-col justify-between transition-all">
                        <div>
                            <div class="relative aspect-[4/4] sm:h-56 w-full bg-slate-100 border-b border-slate-200 overflow-hidden">
                                @if($cand->foto)
                                    <img src="{{ asset($cand->foto) }}" alt="Paslon {{ $cand->nomor_urut }}" class="w-full h-full object-cover object-top">
                                @else
                                    <div class="w-full h-full flex flex-col items-center justify-center text-slate-400">
                                        <i class="fa-solid fa-user-tie text-3xl sm:text-4xl mb-1.5"></i>
                                        <span class="text-[11px] font-semibold">Paslon {{ $cand->nomor_urut }}</span>
                                    </div>
                                @endif
                                <div class="absolute top-2 left-2 sm:top-3 sm:left-3 px-2.5 py-0.5 sm:px-3 sm:py-1 rounded-lg bg-slate-900/90 text-white font-extrabold text-[10px] sm:text-xs border border-slate-700">
                                    NO. {{ $cand->nomor_urut }}
                                </div>
                            </div>

                            <div class="p-3 sm:p-4 text-center">
                                <h3 class="text-sm sm:text-base font-extrabold text-slate-900 leading-snug truncate" title="{{ $cand->display_name }}">
                                    {{ $namaDepanPaslon }}
                                </h3>
                            </div>
                        </div>

                        <div class="px-3 pb-3 sm:px-4 sm:pb-4">
                            <button type="button"
                                    onclick="confirmVote({{ $cand->id }}, '{{ $cand->nomor_urut }}', '{{ addslashes($cand->display_name) }}')"
                                    class="w-full py-2.5 px-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-extrabold text-xs sm:text-sm shadow-sm transition-colors flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-check-to-slot text-xs"></i>
                                <span>Pilih No. {{ $cand->nomor_urut }}</span>
                            </button>
                        </div>
                    </div>
                    @empty
                    <div class="col-span-2 lg:col-span-3 bg-white rounded-2xl p-8 border border-slate-200 text-center text-slate-500 text-sm">
                        Belum ada pasangan calon yang terdaftar pada pemilihan ini.
                    </div>
                    @endforelse
                </div>
            </div>
        @endif

    </main>
</div>

<script>
    function confirmVote(candidateId, nomorUrut, namaPaslon) {
        Swal.fire({
            icon: 'question',
            title: 'Konfirmasi Pilihan Anda',
            html: `<p class="text-sm text-slate-600">Apakah Anda yakin memilih <strong>Paslon Nomor Urut ${nomorUrut}</strong> (${namaPaslon})?</p><p class="text-xs text-slate-700 bg-slate-50 border border-slate-200 rounded-lg p-2.5 mt-3">Pilihan yang sudah disimpan <strong>tidak dapat diubah</strong> kembali.</p>`,
            showCancelButton: true,
            confirmButtonText: '<i class="fa-solid fa-check mr-1"></i> Ya, Saya Yakin',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#0c83ce',
            cancelButtonColor: '#64748b'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('selected_candidate_id').value = candidateId;
                document.getElementById('osisVoteForm').submit();
            }
        });
    }
</script>
@endsection
