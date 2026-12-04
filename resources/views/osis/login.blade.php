@extends('layouts.app')

@section('title', 'Login Bilik Suara Pemilihan OSIS - SMP Negeri 3 Ngawen')

@section('body')
<div class="min-h-screen bg-slate-50 flex flex-col justify-center items-center px-3.5 py-6 sm:p-6 font-sans">

    <div class="w-full max-w-md space-y-4 sm:space-y-5">
        <!-- Brand Header -->
        <div class="text-center space-y-2">
            <a href="{{ route('osis.landing') }}" class="inline-flex items-center justify-center w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-white border border-slate-200 shadow-sm p-2 mx-auto">
                <img src="/assets/img/logo-espega.png" alt="Logo SMPN 3 Ngawen" class="w-full h-full object-contain">
            </a>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">Bilik Suara Pemilihan OSIS</h1>
            <p class="text-xs text-slate-500">SMP Negeri 3 Ngawen &bull; Login Siswa (NIS) &amp; Guru (Nama Depan)</p>
        </div>

        <!-- Login Card (2 Warna: Slate & Brand Blue) -->
        <div class="bg-white rounded-2xl p-5 sm:p-7 border border-slate-200 shadow-sm space-y-4 sm:space-y-5">

            @if($election)
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Periode Aktif</span>
                        <div class="text-xs font-extrabold text-slate-900 truncate">{{ $election->judul }}</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold border bg-brand-50 text-brand-700 border-brand-200 shrink-0">
                        {{ $election->status_label }}
                    </span>
                </div>
            @endif

            @if($errors->any())
                <div class="p-3 rounded-xl bg-slate-100 border border-slate-300 text-slate-900 text-xs font-semibold">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('osis.login.post') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="identitas" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                        NIS (Siswa) / Nama Depan (Guru)
                    </label>
                    <div class="relative">
                        <i class="fa-solid fa-id-card absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input type="text"
                               id="identitas"
                               name="identitas"
                               value="{{ old('identitas') }}"
                               required
                               autofocus
                               autocomplete="off"
                               placeholder="Masukkan NIS atau Nama Depan Guru"
                               class="w-full pl-10 pr-4 py-3 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white text-sm font-mono font-bold text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 focus:outline-none transition">
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1.5">
                        Siswa masuk menggunakan <strong>NIS</strong>, Guru masuk menggunakan <strong>nama depan</strong> (tanpa password).
                    </p>
                </div>

                <button type="submit" class="w-full py-3 px-5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-extrabold text-sm shadow-sm transition-colors flex items-center justify-center gap-2">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    <span>Masuk Bilik Suara</span>
                </button>
            </form>

            <div class="p-3 rounded-xl bg-brand-50 border border-brand-200 text-[11px] text-slate-700 flex items-start gap-2.5 leading-relaxed">
                <i class="fa-solid fa-circle-info text-brand-600 mt-0.5 shrink-0"></i>
                <div>
                    Setiap siswa dan guru berhak memilih <strong>1 (satu) kali</strong>. Jika NIS atau nama depan belum terdaftar, silakan hubungi panitia atau admin sekolah.
                </div>
            </div>
        </div>

        <!-- Back Links -->
        <div class="flex flex-wrap items-center justify-center gap-3 text-xs font-bold text-slate-500">
            <a href="{{ route('osis.landing') }}" class="hover:text-brand-600 transition flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left text-[11px]"></i>
                <span>Halaman Pilketos</span>
            </a>
            <span class="text-slate-300">|</span>
            <a href="{{ route('landing') }}" class="hover:text-slate-800 transition">
                Beranda Sekolah
            </a>
        </div>
    </div>

</div>
@endsection
