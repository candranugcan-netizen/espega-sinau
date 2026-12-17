<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Label QR Buku 4x4 cm - Widya Mandala</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        @media print {
            body { background: #ffffff !important; }
            .no-print { display: none !important; }
            .label-4x4 { break-inside: avoid; page-break-inside: avoid; }
        }
        .label-4x4 {
            width: 4cm;
            height: 4cm;
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 font-sans antialiased">

    <!-- Toolbar Cetak -->
    <div class="no-print sticky top-0 z-30 bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between gap-3 shadow-sm">
        <div>
            <h1 class="text-sm font-bold text-slate-900">Cetak Label QR Code Buku 4x4 cm ({{ $books->count() }} Label)</h1>
            <p class="text-xs text-slate-500">Ukuran presisi 4 cm x 4 cm untuk pemindaian cepat saat peminjaman buku.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('perpus.books') }}" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50">Kembali</a>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm">Cetak QR (4x4 cm)</button>
        </div>
    </div>

    <div class="max-w-[210mm] mx-auto p-4 sm:p-6">
        @if($books->isEmpty())
            <div class="bg-white rounded-2xl p-10 text-center text-sm text-slate-500 border border-slate-200">
                Tidak ada data buku untuk dicetak label QR-nya.
            </div>
        @else
            <div class="flex flex-wrap gap-2.5 justify-start">
                @foreach($books as $book)
                <div class="label-4x4 bg-white border border-slate-400 rounded-md p-1.5 flex flex-col items-center justify-between text-center overflow-hidden">
                    <div class="text-[7px] font-extrabold uppercase tracking-wider text-slate-800 leading-none truncate w-full">
                        WIDYA MANDALA
                    </div>

                    <div class="qr-book-box p-0.5 bg-white" data-qr="WM-BOOK:{{ $book->id }}"></div>

                    <div class="w-full space-y-0.5">
                        <div class="text-[8px] font-mono font-extrabold text-blue-700 leading-none truncate">
                            {{ $book->kode_buku ?: ('BK-'.$book->id) }}
                        </div>
                        <div class="text-[7px] font-semibold text-slate-700 leading-tight truncate">
                            {{ $book->judul }}
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.qr-book-box').forEach(function (el) {
                const value = el.getAttribute('data-qr');
                if (!value || typeof QRCode === 'undefined') return;
                new QRCode(el, {
                    text: value,
                    width: 84,
                    height: 84,
                    colorDark: '#0f172a',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
            });
        });
    </script>
</body>
</html>
