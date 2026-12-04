@extends('layouts.app')

@section('title', ($election?->judul ?? 'Pemilihan OSIS') . ' - SMP Negeri 3 Ngawen')

@section('body')
<div class="min-h-screen bg-slate-50 flex flex-col font-sans">

    <!-- Navbar Pemilihan OSIS (2 Warna: Slate & Brand Blue) -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-2">
            <a href="{{ route('osis.landing') }}" class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white border border-slate-200 p-1 flex items-center justify-center shrink-0">
                    <img src="/assets/img/logo-espega.png" alt="Logo SMPN 3 Ngawen" class="w-full h-full object-contain">
                </div>
                <div class="min-w-0">
                    <span class="block text-sm sm:text-base font-extrabold text-slate-900 tracking-tight truncate">PILKETOS ESPEGA</span>
                    <span class="block text-[10px] font-semibold text-brand-600 uppercase tracking-wider truncate">Pemilihan OSIS</span>
                </div>
            </a>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('landing') }}" class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-2 rounded-xl border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50 font-bold text-xs transition whitespace-nowrap">
                    <i class="fa-solid fa-house text-xs"></i>
                    <span class="hidden sm:inline">Web Sekolah</span>
                </a>
                @if($voter)
                    <a href="{{ route('osis.vote') }}" class="inline-flex items-center gap-1.5 px-3 sm:px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs transition whitespace-nowrap">
                        <i class="fa-solid fa-check-to-slot text-xs"></i>
                        <span>Bilik Suara</span>
                    </a>
                @else
                    <a href="{{ route('osis.login') }}" class="inline-flex items-center gap-1.5 px-3 sm:px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs transition whitespace-nowrap">
                        <i class="fa-solid fa-right-to-bracket text-xs"></i>
                        <span>Login Pemilih</span>
                    </a>
                @endif
            </div>
        </div>
    </header>

    <!-- Hero Pemilihan OSIS -->
    <section class="bg-slate-900 text-white border-b border-slate-800 py-7 sm:py-12">
        <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-12 gap-6 lg:gap-10 items-center">
                <div class="lg:col-span-7 space-y-4 text-center lg:text-left">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-slate-800 border border-slate-700 text-brand-200 text-[11px] font-bold uppercase tracking-wider">
                        <i class="fa-solid fa-check-to-slot text-brand-400"></i>
                        <span>E-Voting OSIS &bull; ESPEGA</span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight leading-snug">
                        {{ $election?->judul ?? 'Pemilihan Ketua & Wakil Ketua OSIS' }}
                    </h1>

                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed max-w-2xl mx-auto lg:mx-0">
                        {{ $election?->deskripsi ?: 'Salurkan hak suara Anda secara langsung, umum, bebas, rahasia, jujur, dan adil untuk memilih pemimpin OSIS SMP Negeri 3 Ngawen.' }}
                    </p>

                    @if($election)
                    <div class="flex flex-wrap items-center justify-center lg:justify-start gap-2 text-[11px]">
                        <span class="px-3 py-1 rounded-lg bg-brand-600/20 text-brand-200 border border-brand-500/40 font-bold">
                            {{ $election->status_label }}
                        </span>
                        @if($election->academicYear)
                            <span class="px-3 py-1 rounded-lg bg-slate-800 text-slate-300 border border-slate-700 font-semibold">
                                TA: {{ $election->academicYear->full_label }}
                            </span>
                        @endif
                        @if($election->waktu_mulai && $election->waktu_selesai)
                            <span class="px-3 py-1 rounded-lg bg-slate-800 text-slate-300 border border-slate-700 font-semibold">
                                {{ $election->waktu_mulai->format('d M Y H:i') }} - {{ $election->waktu_selesai->format('d M Y H:i') }}
                            </span>
                        @endif
                    </div>
                    @endif

                    <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-2.5 pt-1">
                        <a href="{{ $voter ? route('osis.vote') : route('osis.login') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-brand-600 hover:bg-brand-500 text-white font-bold text-xs sm:text-sm transition whitespace-nowrap">
                            <i class="fa-solid fa-fingerprint"></i>
                            <span>{{ $voter ? 'Masuk ke Bilik Suara' : 'Masuk Bilik Suara' }}</span>
                        </a>
                        <a href="#kandidat" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-xs sm:text-sm border border-slate-700 transition whitespace-nowrap">
                            <i class="fa-solid fa-users"></i>
                            <span>Lihat Profil Paslon</span>
                        </a>
                    </div>
                </div>

                <!-- Statistik Partisipasi -->
                <div class="lg:col-span-5">
                    <div class="bg-white text-slate-900 rounded-2xl p-4 sm:p-6 border border-slate-200 space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <div>
                                <span class="text-[10px] font-bold text-brand-600 uppercase tracking-wider block">Statistik Pemilihan</span>
                                <h2 class="font-extrabold text-slate-900 text-sm sm:text-base">Partisipasi Pemilih</h2>
                            </div>
                            <div class="w-9 h-9 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center">
                                <i class="fa-solid fa-chart-pie text-base"></i>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-2 sm:gap-3 text-center">
                            <div class="p-2.5 sm:p-3 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="text-lg sm:text-2xl font-extrabold text-slate-900 font-mono">{{ $totalDpt }}</div>
                                <div class="text-[10px] font-bold text-slate-500 uppercase mt-0.5">Total Pemilih</div>
                            </div>
                            <div class="p-2.5 sm:p-3 rounded-xl bg-brand-50 border border-brand-200">
                                <div class="text-lg sm:text-2xl font-extrabold text-brand-700 font-mono">{{ $totalSuara }}</div>
                                <div class="text-[10px] font-bold text-brand-700 uppercase mt-0.5">Suara Masuk</div>
                            </div>
                            <div class="p-2.5 sm:p-3 rounded-xl bg-slate-50 border border-slate-200">
                                <div class="text-lg sm:text-2xl font-extrabold text-slate-900 font-mono">{{ $partisipasi }}%</div>
                                <div class="text-[10px] font-bold text-slate-500 uppercase mt-0.5">Partisipasi</div>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-[11px] font-bold text-slate-600">
                                <span>Progres Suara Masuk</span>
                                <span>{{ $totalSuara }} / {{ $totalDpt }}</span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden border border-slate-200">
                                <div class="h-full bg-brand-600 rounded-full transition-all duration-500" style="width: {{ min(100, $partisipasi) }}%"></div>
                            </div>
                        </div>

                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-600 flex items-start gap-2">
                            <i class="fa-solid fa-shield-halved text-brand-600 mt-0.5 shrink-0"></i>
                            <span>Siswa login dengan <strong>NIS</strong>, Guru login dengan <strong>Nama Depan</strong>. Hanya berlaku <strong>1 kali pemilihan</strong>.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Hasil Quick Count (Jika Diaktifkan Admin) -->
    @if($election && $election->tampilkan_hasil && $candidates->isNotEmpty())
    <section class="py-7 sm:py-10 bg-white border-b border-slate-200">
        <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 space-y-4 sm:space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                <div>
                    <span class="text-[11px] font-bold text-brand-600 uppercase tracking-wider">Rekapitulasi Resmi</span>
                    <h2 class="text-lg sm:text-2xl font-extrabold text-slate-900">Perolehan Suara Sementara</h2>
                </div>
                <span class="text-xs text-slate-500 font-medium">Total Suara: <strong>{{ $totalSuara }}</strong></span>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($candidates as $cand)
                    @php
                        $persen = $totalSuara > 0 ? round(($cand->votes_count / $totalSuara) * 100, 1) : 0;
                    @endphp
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-lg bg-brand-600 text-white font-bold text-xs">No. {{ $cand->nomor_urut }}</span>
                            <span class="font-mono text-xs sm:text-sm font-extrabold text-slate-900">{{ $cand->votes_count }} Suara ({{ $persen }}%)</span>
                        </div>
                        <div class="font-bold text-slate-900 text-sm">{{ $cand->display_name }}</div>
                        <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                            <div class="h-full bg-brand-600 rounded-full" style="width: {{ $persen }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- Daftar Pasangan Calon -->
    <section id="kandidat" class="py-8 sm:py-14 flex-1">
        <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 space-y-6 sm:space-y-8">
            <div class="text-center max-w-2xl mx-auto space-y-1.5">
                <span class="inline-block px-3 py-1 rounded-md bg-brand-50 text-brand-700 text-[11px] font-bold uppercase tracking-wider border border-brand-200">
                    Kandidat OSIS
                </span>
                <h2 class="text-xl sm:text-3xl font-extrabold text-slate-900">Profil, Visi &amp; Misi Paslon</h2>
                <p class="text-xs sm:text-sm text-slate-600">Pelajari visi dan misi pasangan calon sebelum menentukan pilihan di bilik suara.</p>
            </div>

            @if($candidates->isNotEmpty())
                <!-- Kontrol Geser & Petunjuk -->
                <div class="flex items-center justify-between gap-3">
                    <span class="text-xs font-semibold text-slate-500 flex items-center gap-1.5">
                        <i class="fa-solid fa-hand-pointer text-brand-600"></i>
                        <span>Geser ke samping untuk melihat semua paslon ({{ $candidates->count() }} Paslon)</span>
                    </span>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" onclick="slidePaslon(-1)" class="w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 flex items-center justify-center transition shadow-sm" aria-label="Geser Kiri">
                            <i class="fa-solid fa-chevron-left text-xs"></i>
                        </button>
                        <button type="button" onclick="slidePaslon(1)" class="w-9 h-9 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 flex items-center justify-center transition shadow-sm" aria-label="Geser Kanan">
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                        </button>
                    </div>
                </div>

                <!-- Carousel Geser Paslon -->
                <div id="paslonSlider" class="flex gap-4 overflow-x-auto snap-x snap-mandatory scroll-smooth pb-2 -mx-3.5 px-3.5 sm:mx-0 sm:px-0" style="scrollbar-width: none; -ms-overflow-style: none;">
                    @foreach($candidates as $cand)
                    <div class="shrink-0 w-[85%] sm:w-[48%] lg:w-[32%] snap-center sm:snap-start bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between hover:border-brand-400 transition-colors">
                        <div>
                            <!-- Foto Paslon -->
                            <div class="relative h-52 sm:h-60 bg-slate-100 border-b border-slate-200 overflow-hidden">
                                @if($cand->foto)
                                    <img src="{{ asset($cand->foto) }}" alt="Paslon {{ $cand->nomor_urut }}" class="w-full h-full object-cover object-top">
                                @else
                                    <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 bg-slate-100">
                                        <i class="fa-solid fa-user-tie text-4xl mb-2"></i>
                                        <span class="text-xs font-semibold">Paslon {{ $cand->nomor_urut }}</span>
                                    </div>
                                @endif
                                <div class="absolute top-3 left-3 px-3 py-1 rounded-lg bg-slate-900/90 text-white font-extrabold text-xs border border-slate-700">
                                    PASLON NO. {{ $cand->nomor_urut }}
                                </div>
                            </div>

                            <!-- Identitas & Visi Misi -->
                            <div class="p-4 sm:p-5 space-y-3">
                                <div>
                                    <h3 class="text-base sm:text-lg font-extrabold text-slate-900 leading-snug">{{ $cand->display_name }}</h3>
                                    <div class="text-[11px] sm:text-xs text-slate-500 font-medium mt-1">
                                        Ketua: {{ $cand->nama_ketua }} {{ $cand->kelas_ketua ? '(' . $cand->kelas_ketua . ')' : '' }}
                                        @if($cand->nama_wakil)
                                            <br>Wakil: {{ $cand->nama_wakil }} {{ $cand->kelas_wakil ? '(' . $cand->kelas_wakil . ')' : '' }}
                                        @endif
                                    </div>
                                    @if($cand->slogan)
                                        <div class="mt-2.5 p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700 italic">
                                            "{{ $cand->slogan }}"
                                        </div>
                                    @endif
                                </div>

                                @if($cand->visi)
                                <div>
                                    <div class="text-[10px] font-extrabold text-brand-700 uppercase tracking-wider mb-0.5">Visi</div>
                                    <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">{{ $cand->visi }}</p>
                                </div>
                                @endif

                                @if($cand->misi)
                                <div>
                                    <div class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider mb-0.5">Misi</div>
                                    <p class="text-xs text-slate-600 leading-relaxed whitespace-pre-line">{{ $cand->misi }}</p>
                                </div>
                                @endif
                            </div>
                        </div>

                        <div class="px-4 pb-4 pt-3 sm:px-5 sm:pb-5 border-t border-slate-100">
                            <a href="{{ $voter ? route('osis.vote') : route('osis.login') }}" class="w-full py-2.5 px-4 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs flex items-center justify-center gap-2 transition-colors">
                                <i class="fa-solid fa-check-to-slot"></i>
                                <span>Pilih Paslon No. {{ $cand->nomor_urut }}</span>
                            </a>
                        </div>
                    </div>
                    @endforeach
                </div>

                <style>
                    #paslonSlider::-webkit-scrollbar { display: none; }
                </style>
                <script>
                    function slidePaslon(dir) {
                        const slider = document.getElementById('paslonSlider');
                        if (!slider) return;
                        const step = Math.max(280, Math.round(slider.clientWidth * 0.8));
                        slider.scrollBy({ left: dir * step, behavior: 'smooth' });
                    }
                </script>
            @else
                <div class="bg-white rounded-2xl border border-slate-200 p-8 sm:p-12 text-center space-y-2.5">
                    <div class="w-12 h-12 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-xl">
                        <i class="fa-solid fa-users-slash"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">Daftar Pasangan Calon Belum Tersedia</h3>
                    <p class="text-xs text-slate-500 max-w-md mx-auto">Panitia Pemilihan OSIS sedang menyiapkan data pasangan calon. Silakan kembali beberapa saat lagi.</p>
                </div>
            @endif
        </div>
    </section>

    <!-- Panduan Tata Cara Memilih -->
    <section class="py-8 sm:py-12 bg-white border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8">
            <div class="text-center mb-6">
                <h3 class="text-lg sm:text-xl font-extrabold text-slate-900">Tata Cara Pemilihan Online</h3>
                <p class="text-xs text-slate-500 mt-1">3 langkah mudah menggunakan hak suara Anda.</p>
            </div>
            <div class="grid sm:grid-cols-3 gap-3.5 sm:gap-5">
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-start gap-3">
                    <span class="w-8 h-8 rounded-lg bg-brand-600 text-white font-extrabold flex items-center justify-center shrink-0 text-xs font-mono">1</span>
                    <div>
                        <h4 class="font-bold text-slate-900 text-xs sm:text-sm">Siapkan NIS / Nama Depan</h4>
                        <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">Siswa menyiapkan NIS aktif; Guru menggunakan nama depan seperti login dashboard guru.</p>
                    </div>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-start gap-3">
                    <span class="w-8 h-8 rounded-lg bg-brand-600 text-white font-extrabold flex items-center justify-center shrink-0 text-xs font-mono">2</span>
                    <div>
                        <h4 class="font-bold text-slate-900 text-xs sm:text-sm">Login Tanpa Password</h4>
                        <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">Klik Login Pemilih, masukkan NIS atau nama depan untuk masuk bilik suara.</p>
                    </div>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-start gap-3">
                    <span class="w-8 h-8 rounded-lg bg-brand-600 text-white font-extrabold flex items-center justify-center shrink-0 text-xs font-mono">3</span>
                    <div>
                        <h4 class="font-bold text-slate-900 text-xs sm:text-sm">Pilih &amp; Konfirmasi</h4>
                        <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">Pilih satu paslon terbaik. Suara bersifat rahasia dan hanya 1 kali.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-slate-900 text-slate-400 text-xs py-5 border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-center">
            <span class="font-bold text-white">Komisi Pemilihan OSIS &bull; SMP Negeri 3 Ngawen</span>
            <span>&copy; {{ date('Y') }} Platform Espega Sinau.</span>
        </div>
    </footer>

</div>
@endsection
