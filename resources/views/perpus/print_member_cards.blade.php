<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Kartu Anggota Perpustakaan - Widya Mandala</title>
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
            .card-item { break-inside: avoid; page-break-inside: avoid; }
        }
        .member-card {
            width: 8.8cm;
            height: 5.5cm;
            print-color-adjust: exact;
            -webkit-print-color-adjust: exact;
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 font-sans antialiased">

    <!-- Toolbar Cetak -->
    <div class="no-print sticky top-0 z-30 bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between gap-3 shadow-sm">
        <div>
            <h1 class="text-sm font-bold text-slate-900">Cetak Kartu Anggota Perpustakaan ({{ $members->count() }} Kartu)</h1>
            <p class="text-xs text-slate-500">QR Code pada kartu dapat dipindai langsung untuk Buku Tamu &amp; Peminjaman Buku.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('perpus.members') }}" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold hover:bg-slate-50">Kembali</a>
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm">Cetak Kartu</button>
        </div>
    </div>

    <div class="max-w-[210mm] mx-auto p-4 sm:p-6">
        @if($members->isEmpty())
            <div class="bg-white rounded-2xl p-10 text-center text-sm text-slate-500 border border-slate-200">
                Tidak ada data anggota untuk dicetak.
            </div>
        @else
            <div class="flex flex-wrap gap-3 justify-start">
                @foreach($members as $m)
                <div class="card-item member-card bg-white rounded-xl border border-slate-300 overflow-hidden flex flex-col justify-between shadow-sm">
                    <!-- Header Kartu -->
                    <div class="bg-slate-900 text-white px-3 py-2 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <img src="/assets/img/logo-espega.png" alt="Logo" class="w-6 h-6 object-contain rounded bg-white p-0.5 shrink-0">
                            <div class="min-w-0">
                                <div class="text-[9px] font-extrabold tracking-wider uppercase leading-tight truncate">PERPUSTAKAAN WIDYA MANDALA</div>
                                <div class="text-[8px] text-amber-300 font-semibold leading-tight truncate">SMP NEGERI 3 NGAWEN</div>
                            </div>
                        </div>
                        <span class="px-1.5 py-0.5 rounded bg-blue-600 text-[8px] font-bold uppercase shrink-0">
                            {{ $m->tipe_anggota === 'siswa' ? 'SISWA' : ($m->user?->isKepalaSekolah() ? 'KEPSEK' : ($m->user?->isTataUsaha() ? 'TU' : ($m->tipe_anggota === 'pegawai' ? 'PEGAWAI' : 'GURU'))) }}
                        </span>
                    </div>

                    <!-- Isi Kartu + QR -->
                    <div class="flex-1 px-3 py-2 flex items-center justify-between gap-2.5 bg-white">
                        <div class="min-w-0 flex-1 space-y-1">
                            <div>
                                <div class="text-[8px] uppercase tracking-wider text-slate-400 font-bold">Nama Anggota</div>
                                <div class="text-[11px] font-extrabold text-slate-900 leading-tight line-clamp-2">{{ $m->user?->nama_lengkap ?? '-' }}</div>
                            </div>
                            <div class="grid grid-cols-2 gap-1 pt-0.5">
                                <div>
                                    <div class="text-[7px] uppercase text-slate-400 font-bold">No. Anggota</div>
                                    <div class="text-[9px] font-mono font-extrabold text-blue-700 truncate">{{ $m->nomor_anggota }}</div>
                                </div>
                                <div>
                                    <div class="text-[7px] uppercase text-slate-400 font-bold">{{ $m->tipe_anggota === 'siswa' ? 'Kelas' : 'NIP/User' }}</div>
                                    <div class="text-[9px] font-bold text-slate-700 truncate">
                                        {{ $m->tipe_anggota === 'siswa' ? ($m->user?->kelas ?: '-') : ($m->user?->nip ?: $m->user?->username) }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="shrink-0 flex flex-col items-center">
                            <div class="qr-box p-1 bg-white border border-slate-200 rounded-lg" data-qr="WM-MEM:{{ $m->nomor_anggota }}"></div>
                            <span class="text-[7px] text-slate-400 font-mono mt-0.5">Scan QR</span>
                        </div>
                    </div>

                    <!-- Footer Kartu -->
                    <div class="bg-slate-50 border-t border-slate-200 px-3 py-1 flex items-center justify-between text-[7px] text-slate-500">
                        <span>Kartu Anggota Resmi</span>
                        <span class="font-mono">{{ $m->status === 'aktif' ? 'AKTIF' : 'NONAKTIF' }}</span>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.qr-box').forEach(function (el) {
                const value = el.getAttribute('data-qr');
                if (!value || typeof QRCode === 'undefined') return;
                new QRCode(el, {
                    text: value,
                    width: 66,
                    height: 66,
                    colorDark: '#0f172a',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
            });
        });
    </script>
</body>
</html>
