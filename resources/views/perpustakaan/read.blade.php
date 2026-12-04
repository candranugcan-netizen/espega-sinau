@extends('layouts.app')

@section('title', 'Baca Online: ' . $book->judul . ' - Widya Mandala')

@section('body')
<div class="min-h-screen bg-slate-100 flex flex-col font-sans">

    <!-- Header Baca Online -->
    <header class="sticky top-0 z-40 bg-white border-b border-slate-200 shadow-sm">
        <div class="max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('perpus.landing') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50 font-bold text-xs transition shrink-0">
                    <i class="fa-solid fa-arrow-left text-xs"></i>
                    <span class="hidden sm:inline">Kembali ke Rak</span>
                </a>
                <div class="min-w-0">
                    <h1 class="text-sm sm:text-base font-extrabold text-slate-900 truncate">{{ $book->judul }}</h1>
                    <p class="text-[11px] text-slate-500 truncate">{{ $book->pengarang ?: 'Perpustakaan Widya Mandala' }}</p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-brand-50 text-brand-700 border border-brand-200 text-xs font-bold">
                    <i class="fa-solid {{ $reader->isGuru() ? 'fa-chalkboard-user' : 'fa-user-graduate' }}"></i>
                    <span>{{ $reader->nama_lengkap }}</span>
                </span>
                @if($book->file_pdf)
                    <a href="{{ asset($book->file_pdf) }}" target="_blank" class="px-3 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs transition whitespace-nowrap">
                        <i class="fa-solid fa-up-right-from-square mr-1"></i> Buka Tab Baru
                    </a>
                @endif
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-6xl w-full mx-auto px-3.5 sm:px-6 py-5 sm:py-8 space-y-6">

        @if($book->file_pdf)
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <iframe src="{{ asset($book->file_pdf) }}#toolbar=1" class="w-full h-[75vh] sm:h-[82vh]" title="{{ $book->judul }}"></iframe>
            </div>
        @endif

        @if($book->konten_online)
            <article class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-10 space-y-5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div>
                        <span class="text-[11px] font-bold text-brand-600 uppercase tracking-wider">{{ $book->kategori }}</span>
                        <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-0.5">{{ $book->judul }}</h2>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" onclick="adjustFont(-1)" class="w-8 h-8 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100 font-bold text-xs">A-</button>
                        <button type="button" onclick="adjustFont(1)" class="w-8 h-8 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100 font-bold text-xs">A+</button>
                    </div>
                </div>
                <div id="readerContent" class="text-sm sm:text-base text-slate-800 leading-relaxed whitespace-pre-line font-sans">
                    {!! nl2br(e($book->konten_online)) !!}
                </div>
            </article>
        @endif

    </main>
</div>

<script>
    let currentSize = 15;
    function adjustFont(delta) {
        const el = document.getElementById('readerContent');
        if (!el) return;
        currentSize = Math.min(24, Math.max(12, currentSize + delta));
        el.style.fontSize = currentSize + 'px';
    }
</script>
@endsection
