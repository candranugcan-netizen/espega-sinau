<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Label Buku 5x3 cm - Widya Mandala</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        @media print {
            body { background: #ffffff !important; }
            .no-print { display: none !important; }
            .label-5x3 { break-inside: avoid; page-break-inside: avoid; }
        }
        .label-5x3 {
            width: 5cm;
            height: 3cm;
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 font-sans antialiased">

    <!-- Toolbar Cetak -->
    <div class="no-print sticky top-0 z-30 bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between gap-3 shadow-sm">
        <div>
            <h1 class="text-sm font-bold text-slate-900">Cetak Label Punggung / Sisi Buku 5x3 cm ({{ $books->count() }} Label)</h1>
            <p class="text-xs text-slate-500">Ukuran presisi 5 cm x 3 cm untuk ditempel di sisi/punggung buku koleksi perpustakaan.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('perpus.books') }}" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50">Kembali</a>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm">Cetak Label (5x3 cm)</button>
        </div>
    </div>

    <div class="max-w-[210mm] mx-auto p-4 sm:p-6">
        @if($books->isEmpty())
            <div class="bg-white rounded-2xl p-10 text-center text-sm text-slate-500 border border-slate-200">
                Tidak ada data buku untuk dicetak labelnya.
            </div>
        @else
            <div class="flex flex-wrap gap-2 justify-start">
                @foreach($books as $book)
                <div class="label-5x3 bg-white border border-slate-400 rounded-md overflow-hidden flex flex-col justify-between">
                    <div class="bg-slate-900 text-white px-2 py-1 flex items-center justify-between">
                        <span class="text-[7px] font-extrabold uppercase tracking-wider truncate">PERPUS WIDYA MANDALA</span>
                        <span class="text-[7px] text-amber-300 font-bold shrink-0">SMPN 3 NGAWEN</span>
                    </div>

                    <div class="px-2 py-1 flex-1 flex flex-col justify-center space-y-0.5 overflow-hidden">
                        <div class="text-[10px] font-mono font-extrabold text-blue-700 leading-none truncate">
                            {{ $book->kode_buku ?: ('BK-'.$book->id) }}
                        </div>
                        <div class="text-[8.5px] font-bold text-slate-900 leading-tight line-clamp-2">
                            {{ $book->judul }}
                        </div>
                        <div class="text-[7px] text-slate-600 truncate">
                            {{ $book->pengarang ?: '-' }}
                        </div>
                    </div>

                    <div class="bg-slate-50 border-t border-slate-200 px-2 py-0.5 flex items-center justify-between text-[7px] font-semibold text-slate-600">
                        <span class="truncate max-w-[2.8cm]">{{ $book->rak ?: 'Rak Utama' }}</span>
                        <span class="shrink-0">{{ $book->tahun_terbit ?: $book->kategori }}</span>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>

</body>
</html>
