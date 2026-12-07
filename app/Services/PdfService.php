<?php

namespace App\Services;

use App\Models\BankSoal;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PdfService
{
    /**
     * Pastikan FPDF termuat
     */
    protected static function loadFpdf()
    {
        if (! class_exists('FPDF')) {
            $path = app_path('Services/Libraries/fpdf/fpdf.php');
            if (! file_exists($path)) {
                $path = base_path('espega_old/vendor/fpdf/fpdf.php');
            }
            if (file_exists($path)) {
                require_once $path;
            }
        }
    }

    /**
     * Cetak Kartu Peserta Ujian (Grid 2 Kolom x 4 Baris = 8 kartu per halaman A4)
     */
    public static function cetakKartuPeserta(?string $kelas = null, ?string $search = null)
    {
        self::loadFpdf();

        $query = User::where('role_id', 3);
        if (! empty($kelas)) {
            $query->where('kelas', $kelas);
        }
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('username', 'LIKE', "%$search%")
                    ->orWhere('nama_lengkap', 'LIKE', "%$search%");
            });
        }
        $students = $query->orderBy('kelas')->orderBy('nama_lengkap')->get();

        if (! class_exists('FPDF')) {
            abort(500, 'Library FPDF tidak ditemukan.');
        }

        $pdf = new \FPDF('P', 'mm', 'A4');
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();

        // Parameter Ukuran Kartu (A4 = 210 x 297 mm)
        $cardW = 90;
        $cardH = 62;
        $startX = 12;
        $startY = 15;
        $gapX = 6;
        $gapY = 7;

        $x = $startX;
        $y = $startY;
        $count = 0;

        foreach ($students as $s) {
            // Cek pindah halaman jika sudah 8 kartu (2 kolom x 4 baris)
            if ($count > 0 && $count % 8 === 0) {
                $pdf->AddPage();
                $x = $startX;
                $y = $startY;
            }

            // 1. Bingkai Kartu
            $pdf->SetDrawColor(30, 41, 59);
            $pdf->SetLineWidth(0.3);
            $pdf->Rect($x, $y, $cardW, $cardH);

            // 2. Header Kartu (Biru Muda / Slate 100)
            $pdf->SetFillColor(241, 245, 249);
            $pdf->Rect($x + 0.5, $y + 0.5, $cardW - 1, 13, 'F');

            $pdf->SetTextColor(15, 23, 42);
            $pdf->SetFont('Arial', 'B', 9.5);
            $pdf->SetXY($x, $y + 2);
            $pdf->Cell($cardW, 5, 'KARTU PESERTA CBT', 0, 1, 'C');

            $pdf->SetFont('Arial', 'B', 8);
            $pdf->SetTextColor(37, 99, 235); // Biru Cobalt
            $pdf->SetXY($x, $y + 7.5);
            $pdf->Cell($cardW, 4, 'SMP NEGERI 3 NGAWEN', 0, 1, 'C');

            // Garis pembatas header
            $pdf->SetDrawColor(203, 213, 225);
            $pdf->SetLineWidth(0.2);
            $pdf->Line($x, $y + 13.5, $x + $cardW, $y + 13.5);

            // 3. Konten Data Siswa
            $pdf->SetTextColor(30, 41, 59);
            $contentY = $y + 17;
            $lineH = 5.5;
            $labelW = 20;

            // Nama Lengkap
            $pdf->SetFont('Arial', '', 8.5);
            $pdf->SetXY($x + 4, $contentY);
            $pdf->Cell($labelW, $lineH, 'Nama', 0, 0);
            $pdf->Cell(2, $lineH, ':', 0, 0);
            $pdf->SetFont('Arial', 'B', 8.5);
            $nama = Str::limit($s->nama_lengkap, 24);
            $pdf->Cell(60, $lineH, $nama, 0, 1);

            // Kelas
            $pdf->SetFont('Arial', '', 8.5);
            $pdf->SetXY($x + 4, $contentY + $lineH);
            $pdf->Cell($labelW, $lineH, 'Kelas', 0, 0);
            $pdf->Cell(2, $lineH, ':', 0, 0);
            $pdf->SetFont('Arial', 'B', 8.5);
            $pdf->Cell(60, $lineH, $s->kelas ?? '-', 0, 1);

            // Username / NIS
            $pdf->SetFont('Arial', '', 8.5);
            $pdf->SetXY($x + 4, $contentY + ($lineH * 2));
            $pdf->Cell($labelW, $lineH, 'NIS / User', 0, 0);
            $pdf->Cell(2, $lineH, ':', 0, 0);
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->Cell(60, $lineH, $s->username, 0, 1);

            // Token Login
            $pdf->SetFont('Arial', '', 8.5);
            $pdf->SetXY($x + 4, $contentY + ($lineH * 3));
            $pdf->Cell($labelW, $lineH, 'Token Akses', 0, 0);
            $pdf->Cell(2, $lineH, ':', 0, 0);
            $pdf->SetFont('Arial', 'B', 12);
            $pdf->SetTextColor(220, 38, 38); // Merah untuk Token
            $pdf->Cell(60, $lineH, $s->token, 0, 1);
            $pdf->SetTextColor(30, 41, 59);

            // 4. Footer Kartu
            $pdf->SetDrawColor(226, 232, 240);
            $pdf->Line($x + 4, $y + 51, $x + $cardW - 4, $y + 51);

            $pdf->SetFont('Arial', 'I', 7);
            $pdf->SetTextColor(100, 116, 139);
            $pdf->SetXY($x, $y + 53);
            $pdf->Cell($cardW, 4, '*Wajib dibawa saat mengikuti ujian sekolah', 0, 0, 'C');

            // Posisi Grid: Geser ke kanan atau pindah baris
            if ($x === $startX) {
                $x += $cardW + $gapX;
            } else {
                $x = $startX;
                $y += $cardH + $gapY;
            }

            $count++;
        }

        $filename = 'Kartu_Peserta_CBT_'.($kelas ? "Kelas_{$kelas}_" : 'Semua_').date('Ymd').'.pdf';
        $pdf->Output('D', $filename);
        exit;
    }

    /**
     * Export Bank Soal ke format PDF Siap Cetak (2 Kolom + Kop Sekolah + Kunci Jawaban)
     */
    public static function exportBankSoalPdf(int $bankSoalId, bool $withKunci = true)
    {
        self::loadFpdf();

        $bank = BankSoal::with(['subject', 'guru'])->findOrFail($bankSoalId);
        $questions = Question::where('bank_soal_id', $bankSoalId)
            ->orderByRaw('CASE WHEN urutan > 0 THEN urutan ELSE 9999999 END ASC')
            ->orderBy('id')
            ->get();

        if (! class_exists('FPDF')) {
            abort(500, 'Library FPDF tidak ditemukan.');
        }

        $pdf = new \FPDF('P', 'mm', 'A4');
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 15);
        $pdf->AddPage();

        // KOP SURAT RESMI
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 5, 'PEMERINTAH KABUPATEN GUNUNGKIDUL', 0, 1, 'C');
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 5, 'DINAS PENDIDIKAN', 0, 1, 'C');
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Cell(0, 6, 'SMP NEGERI 3 NGAWEN', 0, 1, 'C');
        $pdf->SetFont('Arial', '', 8.5);
        $pdf->Cell(0, 4, 'Alamat: Kapanewon Ngawen, Kabupaten Gunungkidul, D.I. Yogyakarta', 0, 1, 'C');

        $pdf->SetLineWidth(0.8);
        $pdf->Line(15, $pdf->GetY() + 2, 195, $pdf->GetY() + 2);
        $pdf->SetLineWidth(0.2);
        $pdf->Line(15, $pdf->GetY() + 3, 195, $pdf->GetY() + 3);
        $pdf->Ln(6);

        // JUDUL NASKAH
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 5, 'NASKAH BUTIR SOAL UJIAN SEKOLAH', 0, 1, 'C');
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetTextColor(37, 99, 235);
        $pdf->Cell(0, 5, strtoupper($bank->nama_bank), 0, 1, 'C');
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Ln(2);

        // KOTAK INFORMASI UJIAN
        $pdf->SetFont('Arial', '', 8.5);
        $pdf->Cell(35, 5, 'Mata Pelajaran', 0, 0);
        $pdf->Cell(3, 5, ':', 0, 0);
        $pdf->SetFont('Arial', 'B', 8.5);
        $pdf->Cell(70, 5, $bank->subject->nama_mapel ?? '-', 0, 0);

        $pdf->SetFont('Arial', '', 8.5);
        $pdf->Cell(25, 5, 'Kelas Target', 0, 0);
        $pdf->Cell(3, 5, ':', 0, 0);
        $pdf->SetFont('Arial', 'B', 8.5);
        $pdf->Cell(40, 5, $bank->kelas_rilis ?? 'Semua Kelas', 0, 1);

        $pdf->SetFont('Arial', '', 8.5);
        $pdf->Cell(35, 5, 'Guru Pengampu', 0, 0);
        $pdf->Cell(3, 5, ':', 0, 0);
        $pdf->Cell(70, 5, $bank->guru->nama_lengkap ?? '-', 0, 0);

        $pdf->Cell(25, 5, 'Jumlah Soal', 0, 0);
        $pdf->Cell(3, 5, ':', 0, 0);
        $pdf->Cell(40, 5, count($questions).' Butir Pilihan Ganda', 0, 1);

        $pdf->SetLineWidth(0.2);
        $pdf->Line(15, $pdf->GetY() + 2, 195, $pdf->GetY() + 2);
        $pdf->Ln(5);

        // DAFTAR BUTIR SOAL
        $num = 1;
        $distribusi = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'E' => 0];

        foreach ($questions as $q) {
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->Cell(8, 5, $num.'.', 0, 0);

            $pdf->SetFont('Arial', '', 9);
            $cleanPertanyaan = strip_tags($q->pertanyaan);
            $pdf->MultiCell(172, 5, $cleanPertanyaan);

            // Jika ada gambar soal
            if (! empty($q->img_pertanyaan)) {
                $imgPath = public_path('assets/img/soal/'.$q->img_pertanyaan);
                self::renderPdfImage($pdf, $imgPath, 23, $pdf->GetY() + 1.5, 65, 75);
            }

            $pdf->Ln(1);

            // Pilihan Jawaban A, B, C, D, E
            foreach (['A', 'B', 'C', 'D', 'E'] as $opt) {
                $key = strtolower($opt);
                $optText = $q->{'pil_'.$key};
                $optImg = $q->{'img_'.$key};

                if (! empty($optText) || ! empty($optImg)) {
                    $pdf->SetFont('Arial', 'B', 8.5);
                    $pdf->Cell(8, 4.5, '', 0, 0);
                    $pdf->Cell(6, 4.5, $opt.'.', 0, 0);

                    $pdf->SetFont('Arial', '', 8.5);
                    $pdf->MultiCell(166, 4.5, strip_tags((string) $optText));

                    if (! empty($optImg)) {
                        $imgPath = public_path('assets/img/soal/'.$optImg);
                        self::renderPdfImage($pdf, $imgPath, 29, $pdf->GetY() + 1, 45, 45);
                    }
                }
            }

            $kunci = strtoupper(trim($q->kunci_jawaban ?? 'A'));
            if (isset($distribusi[$kunci])) {
                $distribusi[$kunci]++;
            }

            $pdf->Ln(3);
            $num++;
        }

        // KUNCI JAWABAN TERPISAH JIKA DIMINTA
        if ($withKunci) {
            $pdf->AddPage();
            $pdf->SetFont('Arial', 'B', 12);
            $pdf->Cell(0, 6, 'KUNCI JAWABAN & DISTRIBUSI KUNCI', 0, 1, 'C');
            $pdf->SetFont('Arial', '', 9);
            $pdf->Cell(0, 5, strtoupper($bank->nama_bank), 0, 1, 'C');
            $pdf->Ln(4);

            // Tabel 5 Pasang Kolom (No - Kunci)
            $totalQ = count($questions);
            $colPairs = 5;
            $numRows = ceil($totalQ / $colPairs);

            $pdf->SetFont('Arial', 'B', 8.5);
            $pdf->SetFillColor(241, 245, 249);

            for ($c = 0; $c < $colPairs; $c++) {
                $pdf->Cell(18, 6, 'No', 1, 0, 'C', true);
                $pdf->Cell(18, 6, 'Kunci', 1, ($c === $colPairs - 1) ? 1 : 0, 'C', true);
            }

            $pdf->SetFont('Arial', '', 8.5);
            for ($r = 0; $r < $numRows; $r++) {
                for ($c = 0; $c < $colPairs; $c++) {
                    $qIdx = $r + ($c * $numRows);
                    if ($qIdx < $totalQ) {
                        $qItem = $questions[$qIdx];
                        $kunci = strtoupper(trim($qItem->kunci_jawaban ?? 'A'));

                        $pdf->Cell(18, 5.5, ($qIdx + 1), 1, 0, 'C');
                        $pdf->SetFont('Arial', 'B', 9);
                        $pdf->SetTextColor(37, 99, 235);
                        $pdf->Cell(18, 5.5, $kunci, 1, ($c === $colPairs - 1) ? 1 : 0, 'C');
                        $pdf->SetTextColor(0, 0, 0);
                        $pdf->SetFont('Arial', '', 8.5);
                    } else {
                        $pdf->Cell(18, 5.5, '-', 1, 0, 'C');
                        $pdf->Cell(18, 5.5, '-', 1, ($c === $colPairs - 1) ? 1 : 0, 'C');
                    }
                }
            }

            $pdf->Ln(6);
            $pdf->SetFont('Arial', 'B', 8.5);
            $rekap = sprintf('Rekapitulasi: A=%d  |  B=%d  |  C=%d  |  D=%d  |  E=%d  (Total %d Soal)',
                $distribusi['A'], $distribusi['B'], $distribusi['C'], $distribusi['D'], $distribusi['E'], $totalQ
            );
            $pdf->Cell(0, 6, $rekap, 1, 1, 'C', true);
        }

        $safeName = Str::slug($bank->nama_bank, '_');
        $filename = "Naskah_Soal_{$safeName}.pdf";
        $pdf->Output('I', $filename);
        exit;
    }

    public static function exportAttendancePdf(string $className, string $date, Collection $rows, array $summary)
    {
        self::loadFpdf();

        if (! class_exists('FPDF')) {
            abort(500, 'Library FPDF tidak ditemukan.');
        }

        $pdf = new \FPDF('P', 'mm', 'A4');
        $pdf->SetMargins(10, 12, 10);
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->AddPage();
        $pdf->SetTextColor(15, 23, 42);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 6, 'PEMERINTAH KABUPATEN GUNUNGKIDUL', 0, 1, 'C');
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Cell(0, 7, 'SMP NEGERI 3 NGAWEN', 0, 1, 'C');
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(0, 5, 'DAFTAR HADIR SISWA', 0, 1, 'C');
        $pdf->Ln(3);

        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(28, 6, 'Kelas', 0, 0);
        $pdf->Cell(3, 6, ':', 0, 0);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(65, 6, self::pdfText($className), 0, 0);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(25, 6, 'Tanggal', 0, 0);
        $pdf->Cell(3, 6, ':', 0, 0);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(0, 6, $date, 0, 1);
        $pdf->Ln(2);

        $pdf->SetFont('Arial', 'B', 8);
        $pdf->SetFillColor(226, 232, 240);
        $pdf->Cell(9, 7, 'No', 1, 0, 'C', true);
        $pdf->Cell(27, 7, 'NIS', 1, 0, 'C', true);
        $pdf->Cell(62, 7, 'Nama siswa', 1, 0, 'C', true);
        $pdf->Cell(29, 7, 'Status', 1, 0, 'C', true);
        $pdf->Cell(53, 7, 'Catatan', 1, 1, 'C', true);

        $pdf->SetFont('Arial', '', 8);
        foreach ($rows as $row) {
            $pdf->Cell(9, 7, (string) $row['no'], 1, 0, 'C');
            $pdf->Cell(27, 7, self::pdfText(Str::limit((string) $row['nis'], 15, '')), 1, 0);
            $pdf->Cell(62, 7, self::pdfText(Str::limit((string) $row['nama'], 34, '')), 1, 0);
            $pdf->Cell(29, 7, self::pdfText((string) $row['status']), 1, 0, 'C');
            $pdf->Cell(53, 7, self::pdfText(Str::limit((string) $row['catatan'], 30, '')), 1, 1);
        }

        $pdf->Ln(3);
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->Cell(0, 6, sprintf(
            'Hadir: %d    Sakit: %d    Izin: %d    Alpa: %d    Belum diisi: %d',
            $summary['hadir'],
            $summary['sakit'],
            $summary['izin'],
            $summary['alpa'],
            $summary['belum_diisi'],
        ), 0, 1);

        $pdf->Ln(12);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(95, 6, '', 0, 0);
        $pdf->Cell(0, 6, 'Ngawen, '.$date, 0, 1, 'C');
        $pdf->Cell(95, 6, '', 0, 0);
        $pdf->Cell(0, 6, 'Wali Kelas', 0, 1, 'C');
        $pdf->Ln(18);
        $pdf->Cell(95, 6, '', 0, 0);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(0, 6, '( ........................................ )', 0, 1, 'C');

        $filename = 'Daftar_Hadir_'.Str::slug($className, '_').'_'.str_replace('-', '', $date).'.pdf';

        return response($pdf->Output('S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public static function exportMonthlyAttendancePdf(string $className, string $period, Collection $rows, array $summary)
    {
        self::loadFpdf();

        if (! class_exists('FPDF')) {
            abort(500, 'Library FPDF tidak ditemukan.');
        }

        $pdf = new \FPDF('L', 'mm', 'A4');
        $pdf->SetMargins(10, 12, 10);
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->AddPage();
        $pdf->SetTextColor(15, 23, 42);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(0, 6, 'PEMERINTAH KABUPATEN GUNUNGKIDUL', 0, 1, 'C');
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Cell(0, 7, 'SMP NEGERI 3 NGAWEN', 0, 1, 'C');
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(0, 5, 'REKAP ABSENSI BULANAN', 0, 1, 'C');
        $pdf->Ln(3);

        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(28, 6, 'Kelas', 0, 0);
        $pdf->Cell(3, 6, ':', 0, 0);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(75, 6, self::pdfText($className), 0, 0);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(28, 6, 'Periode', 0, 0);
        $pdf->Cell(3, 6, ':', 0, 0);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(0, 6, self::pdfText($period), 0, 1);
        $pdf->Ln(2);

        $pdf->SetFont('Arial', 'B', 8);
        $pdf->SetFillColor(226, 232, 240);
        foreach ([
            ['No', 10],
            ['NIS', 28],
            ['Nama siswa', 90],
            ['Hadir', 20],
            ['Sakit', 20],
            ['Izin', 20],
            ['Alpa', 20],
            ['Hari tercatat', 30],
            ['Kehadiran', 28],
        ] as [$label, $width]) {
            $pdf->Cell($width, 7, self::pdfText($label), 1, 0, 'C', true);
        }
        $pdf->Ln();

        $pdf->SetFont('Arial', '', 8);
        foreach ($rows as $row) {
            $pdf->Cell(10, 7, (string) $row['no'], 1, 0, 'C');
            $pdf->Cell(28, 7, self::pdfText(Str::limit((string) $row['nis'], 16, '')), 1, 0);
            $pdf->Cell(90, 7, self::pdfText(Str::limit((string) $row['nama'], 48, '')), 1, 0);
            $pdf->Cell(20, 7, (string) $row['hadir'], 1, 0, 'C');
            $pdf->Cell(20, 7, (string) $row['sakit'], 1, 0, 'C');
            $pdf->Cell(20, 7, (string) $row['izin'], 1, 0, 'C');
            $pdf->Cell(20, 7, (string) $row['alpa'], 1, 0, 'C');
            $pdf->Cell(30, 7, (string) $row['hari_tercatat'], 1, 0, 'C');
            $percentage = $row['persentase'] === null ? '-' : number_format($row['persentase'], 1).'%';
            $pdf->Cell(28, 7, $percentage, 1, 1, 'C');
        }

        $pdf->Ln(3);
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->Cell(0, 6, sprintf(
            'Hari absensi: %d    Hadir: %d    Sakit: %d    Izin: %d    Alpa: %d    Tingkat hadir: %.1f%%',
            $summary['hari_absensi'],
            $summary['hadir'],
            $summary['sakit'],
            $summary['izin'],
            $summary['alpa'],
            $summary['persentase_hadir'],
        ), 0, 1);

        $pdf->Ln(12);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(185, 6, '', 0, 0);
        $pdf->Cell(0, 6, 'Wali Kelas', 0, 1, 'C');
        $pdf->Ln(18);
        $pdf->Cell(185, 6, '', 0, 0);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(0, 6, '( ........................................ )', 0, 1, 'C');

        $filename = 'Rekap_Absensi_Bulanan_'.Str::slug($className, '_').'_'.str_replace('-', '', $period).'.pdf';

        return response($pdf->Output('S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Export PDF Laporan Perpustakaan Widya Mandala (Pengunjung, Peminjam, Pembaca E-Book)
     */
    public static function exportLaporanPerpustakaan(
        Collection $visits,
        Collection $loans,
        Collection $ebookReads,
        string $periodeLabel,
        string $jenis = 'semua'
    ) {
        self::loadFpdf();
        if (! class_exists('FPDF')) {
            abort(500, 'Library FPDF tidak ditemukan.');
        }

        $pdf = new \FPDF('P', 'mm', 'A4');
        $pdf->SetMargins(14, 14, 14);
        $pdf->SetAutoPageBreak(true, 16);
        $pdf->AddPage();

        // Kop Laporan
        $pdf->SetFont('Arial', 'B', 13);
        $pdf->Cell(0, 6, self::pdfText('PERPUSTAKAAN WIDYA MANDALA - SMP NEGERI 3 NGAWEN'), 0, 1, 'C');
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(0, 5, self::pdfText('Laporan Rekapitulasi Pengunjung, Peminjam Buku, dan Pembaca E-Book'), 0, 1, 'C');
        $pdf->Cell(0, 5, self::pdfText('Periode: '.$periodeLabel), 0, 1, 'C');
        $pdf->Ln(3);
        $pdf->SetDrawColor(12, 131, 206);
        $pdf->SetLineWidth(0.5);
        $pdf->Line(14, $pdf->GetY(), 196, $pdf->GetY());
        $pdf->Ln(4);

        // Ringkasan Jumlah
        $pdf->SetDrawColor(203, 213, 225);
        $pdf->SetLineWidth(0.2);
        $pdf->SetFillColor(248, 250, 252);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(60, 7, self::pdfText('Total Pengunjung: '.$visits->count()), 1, 0, 'C', true);
        $pdf->Cell(61, 7, self::pdfText('Total Peminjam Buku: '.$loans->count()), 1, 0, 'C', true);
        $pdf->Cell(61, 7, self::pdfText('Total Pembaca E-Book: '.$ebookReads->count()), 1, 1, 'C', true);
        $pdf->Ln(5);

        // 1. Bagian Pengunjung / Buku Tamu
        if ($jenis === 'semua' || $jenis === 'pengunjung') {
            $pdf->SetFont('Arial', 'B', 10);
            $pdf->Cell(0, 6, self::pdfText('A. REKAP PENGUNJUNG / BUKU TAMU ('.$visits->count().' Kunjungan)'), 0, 1);
            $pdf->SetFillColor(241, 245, 249);
            $pdf->SetFont('Arial', 'B', 8);
            $pdf->Cell(10, 6, 'No', 1, 0, 'C', true);
            $pdf->Cell(30, 6, 'Waktu', 1, 0, 'C', true);
            $pdf->Cell(50, 6, 'Nama Pengunjung', 1, 0, 'L', true);
            $pdf->Cell(20, 6, 'Kategori', 1, 0, 'C', true);
            $pdf->Cell(32, 6, 'Identitas', 1, 0, 'L', true);
            $pdf->Cell(40, 6, 'Keperluan', 1, 1, 'L', true);

            $pdf->SetFont('Arial', '', 8);
            if ($visits->isEmpty()) {
                $pdf->Cell(182, 6, self::pdfText('Tidak ada data pengunjung pada periode ini.'), 1, 1, 'C');
            } else {
                foreach ($visits as $idx => $v) {
                    $pdf->Cell(10, 6, (string) ($idx + 1), 1, 0, 'C');
                    $pdf->Cell(30, 6, $v->visited_at ? $v->visited_at->format('d/m/y H:i') : '-', 1, 0, 'C');
                    $pdf->Cell(50, 6, self::pdfText(Str::limit((string) $v->nama_pengunjung, 28)), 1, 0, 'L');
                    $pdf->Cell(20, 6, ucfirst((string) $v->tipe_pengunjung), 1, 0, 'C');
                    $pdf->Cell(32, 6, self::pdfText(Str::limit((string) ($v->identitas ?: '-'), 18)), 1, 0, 'L');
                    $pdf->Cell(40, 6, self::pdfText(Str::limit((string) $v->keperluan, 22)), 1, 1, 'L');
                }
            }
            $pdf->Ln(5);
        }

        // 2. Bagian Peminjam Buku (Sirkulasi)
        if ($jenis === 'semua' || $jenis === 'peminjam') {
            $pdf->SetFont('Arial', 'B', 10);
            $pdf->Cell(0, 6, self::pdfText('B. REKAP PEMINJAM BUKU / SIRKULASI ('.$loans->count().' Transaksi)'), 0, 1);
            $pdf->SetFillColor(241, 245, 249);
            $pdf->SetFont('Arial', 'B', 8);
            $pdf->Cell(10, 6, 'No', 1, 0, 'C', true);
            $pdf->Cell(28, 6, 'Kode', 1, 0, 'L', true);
            $pdf->Cell(45, 6, 'Nama Peminjam', 1, 0, 'L', true);
            $pdf->Cell(55, 6, 'Judul Buku', 1, 0, 'L', true);
            $pdf->Cell(22, 6, 'Tgl Pinjam', 1, 0, 'C', true);
            $pdf->Cell(22, 6, 'Status', 1, 1, 'C', true);

            $pdf->SetFont('Arial', '', 8);
            if ($loans->isEmpty()) {
                $pdf->Cell(182, 6, self::pdfText('Tidak ada data peminjam buku pada periode ini.'), 1, 1, 'C');
            } else {
                foreach ($loans as $idx => $l) {
                    $statusText = $l->status === 'dikembalikan' ? 'Kembali' : ($l->is_overdue ? 'Terlambat' : 'Dipinjam');
                    $pdf->Cell(10, 6, (string) ($idx + 1), 1, 0, 'C');
                    $pdf->Cell(28, 6, self::pdfText(Str::limit((string) $l->kode_transaksi, 15)), 1, 0, 'L');
                    $pdf->Cell(45, 6, self::pdfText(Str::limit((string) ($l->member?->user?->nama_lengkap ?? '-'), 24)), 1, 0, 'L');
                    $pdf->Cell(55, 6, self::pdfText(Str::limit((string) ($l->book?->judul ?? '-'), 30)), 1, 0, 'L');
                    $pdf->Cell(22, 6, $l->tanggal_pinjam ? $l->tanggal_pinjam->format('d/m/y') : '-', 1, 0, 'C');
                    $pdf->Cell(22, 6, $statusText, 1, 1, 'C');
                }
            }
            $pdf->Ln(5);
        }

        // 3. Bagian Pembaca E-Book Online
        if ($jenis === 'semua' || $jenis === 'ebook') {
            $pdf->SetFont('Arial', 'B', 10);
            $pdf->Cell(0, 6, self::pdfText('C. REKAP PEMBACA E-BOOK ONLINE ('.$ebookReads->count().' Aktivitas Baca)'), 0, 1);
            $pdf->SetFillColor(241, 245, 249);
            $pdf->SetFont('Arial', 'B', 8);
            $pdf->Cell(10, 6, 'No', 1, 0, 'C', true);
            $pdf->Cell(30, 6, 'Waktu Baca', 1, 0, 'C', true);
            $pdf->Cell(50, 6, 'Nama Pembaca', 1, 0, 'L', true);
            $pdf->Cell(22, 6, 'Peran', 1, 0, 'C', true);
            $pdf->Cell(70, 6, 'Judul E-Book', 1, 1, 'L', true);

            $pdf->SetFont('Arial', '', 8);
            if ($ebookReads->isEmpty()) {
                $pdf->Cell(182, 6, self::pdfText('Tidak ada data pembaca e-book pada periode ini.'), 1, 1, 'C');
            } else {
                foreach ($ebookReads as $idx => $r) {
                    $pdf->Cell(10, 6, (string) ($idx + 1), 1, 0, 'C');
                    $pdf->Cell(30, 6, $r->read_at ? $r->read_at->format('d/m/y H:i') : '-', 1, 0, 'C');
                    $pdf->Cell(50, 6, self::pdfText(Str::limit((string) $r->nama_pembaca, 28)), 1, 0, 'L');
                    $pdf->Cell(22, 6, ucfirst((string) $r->tipe_pembaca), 1, 0, 'C');
                    $pdf->Cell(70, 6, self::pdfText(Str::limit((string) ($r->book?->judul ?? '-'), 38)), 1, 1, 'L');
                }
            }
        }

        // Tanda Tangan Pustakawan
        $pdf->Ln(10);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(120, 5, '', 0, 0);
        $pdf->Cell(62, 5, self::pdfText('Ngawen, '.now()->format('d F Y')), 0, 1, 'C');
        $pdf->Cell(120, 5, '', 0, 0);
        $pdf->Cell(62, 5, 'Pengelola Perpustakaan Widya Mandala', 0, 1, 'C');
        $pdf->Ln(16);
        $pdf->Cell(120, 5, '', 0, 0);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(62, 5, '( ........................................ )', 0, 1, 'C');

        $filename = 'Laporan_Perpustakaan_Widya_Mandala_'.date('Ymd_His').'.pdf';

        return response($pdf->Output('S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private static function renderPdfImage(\FPDF $pdf, string $imgPath, float $x, float $y, float $maxW, float $maxH = 75): bool
    {
        if (! file_exists($imgPath)) {
            return false;
        }

        $ext = strtolower(pathinfo($imgPath, PATHINFO_EXTENSION));
        $isWebp = $ext === 'webp' || (function_exists('exif_imagetype') && @exif_imagetype($imgPath) === IMAGETYPE_WEBP);

        $targetPath = $imgPath;
        $tmpPng = null;
        $pxW = 0;
        $pxH = 0;

        if ($isWebp) {
            if (! function_exists('imagecreatefromwebp')) {
                return false;
            }

            $img = @imagecreatefromwebp($imgPath);
            if (! $img) {
                return false;
            }

            $pxW = imagesx($img);
            $pxH = imagesy($img);
            $tmpPng = sys_get_temp_dir().DIRECTORY_SEPARATOR.'fpdf_'.uniqid('', true).'.png';

            try {
                imagealphablending($img, true);
                imagesavealpha($img, true);
                if (! @imagepng($img, $tmpPng)) {
                    return false;
                }
                $targetPath = $tmpPng;
            } finally {
                imagedestroy($img);
            }
        } else {
            $info = @getimagesize($imgPath);
            if (is_array($info)) {
                $pxW = (int) ($info[0] ?? 0);
                $pxH = (int) ($info[1] ?? 0);
            }
        }

        try {
            if ($pxW > 0 && $pxH > 0) {
                $w = $maxW;
                $h = ($pxH / $pxW) * $w;
                if ($h > $maxH) {
                    $h = $maxH;
                    $w = ($pxW / $pxH) * $h;
                }
            } else {
                $w = $maxW;
                $h = $maxW * 0.75;
            }

            $pageBottom = $pdf->GetPageHeight() - 18;
            if ($y + $h > $pageBottom) {
                $pdf->AddPage();
                $y = $pdf->GetY();
            }

            $pdf->Image($targetPath, $x, $y, $w, $h, $isWebp ? 'PNG' : '');
            $pdf->SetXY(15, $y + $h + 3);

            return true;
        } finally {
            if ($tmpPng && file_exists($tmpPng)) {
                @unlink($tmpPng);
            }
        }
    }

    private static function pdfText(string $text): string
    {
        return iconv('UTF-8', 'windows-1252//TRANSLIT', $text) ?: $text;
    }
}
