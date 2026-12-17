<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\BankSoal;
use App\Models\Berita;
use App\Models\Exam;
use App\Models\ExamSession;
use App\Models\LayananGuru;
use App\Models\PermohonanInformasi;
use App\Models\Question;
use App\Models\Rombel;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $activeYear = AcademicYear::getActive();

        $totalSiswaAktif = User::where('role_id', 3)
            ->where(function ($q) {
                $q->where('status_siswa', 'aktif')
                  ->orWhereNull('status_siswa');
            })
            ->where('kelas', '!=', 'Alumni')
            ->count();

        $totalAlumni = User::where('role_id', 3)
            ->where(function ($q) {
                $q->where('status_siswa', 'alumni')
                  ->orWhere('kelas', 'Alumni')
                  ->orWhereNotNull('tahun_lulus_id');
            })
            ->count();

        $totalSiswa = $totalSiswaAktif;
        $totalGuru = User::where('role_id', 2)->count();
        $totalUjian = Exam::count();
        $totalTerblokir = ExamSession::where('status_siswa', 'terblokir')->count();

        $totalBankSoal = BankSoal::count();
        $totalButirSoal = Question::count();
        $totalMapel = Subject::count();

        // Ujian aktif hari ini
        $ujianAktif = Exam::with('subject')
            ->orderBy('waktu_mulai', 'desc')
            ->take(5)
            ->get();

        // Sesi ujian terbaru
        $sesiTerbaru = ExamSession::with(['exam.subject', 'user'])
            ->orderBy('id', 'desc')
            ->take(6)
            ->get();

        return view('admin.dashboard', compact(
            'totalSiswa',
            'totalSiswaAktif',
            'totalAlumni',
            'totalGuru',
            'totalUjian',
            'totalTerblokir',
            'totalBankSoal',
            'totalButirSoal',
            'totalMapel',
            'ujianAktif',
            'sesiTerbaru',
            'activeYear'
        ));
    }

    public function kepalaSekolah()
    {
        $activeYear = AcademicYear::getActive();

        $totalSiswaAktif = User::where('role_id', 3)
            ->where(function ($q) {
                $q->where('status_siswa', 'aktif')
                    ->orWhereNull('status_siswa');
            })
            ->where('kelas', '!=', 'Alumni')
            ->count();

        $totalAlumni = User::where('role_id', 3)
            ->where(function ($q) {
                $q->where('status_siswa', 'alumni')
                    ->orWhere('kelas', 'Alumni')
                    ->orWhereNotNull('tahun_lulus_id');
            })
            ->count();

        $totalGuru = User::where('role_id', 2)->count();
        $totalTataUsaha = User::whereHas('role', fn ($q) => $q->where('nama_role', 'tata_usaha'))->count();
        $totalRombel = Rombel::count();
        $totalMapel = Subject::count();
        $totalBankSoal = BankSoal::count();
        $totalUjian = Exam::count();
        $totalSesiSelesai = ExamSession::where('status_siswa', 'selesai')->count();
        $totalTerblokir = ExamSession::where('status_siswa', 'terblokir')->count();
        $avgNilai = round((float) (ExamSession::where('status_siswa', 'selesai')->avg('skor') ?? 0), 1);
        $pendingPermohonan = PermohonanInformasi::where('status', 'pending')->count();

        $ujianTerbaru = Exam::with('subject')
            ->withCount('sessions')
            ->orderBy('waktu_mulai', 'desc')
            ->take(6)
            ->get();

        return view('kepsek.dashboard', compact(
            'activeYear',
            'totalSiswaAktif',
            'totalAlumni',
            'totalGuru',
            'totalTataUsaha',
            'totalRombel',
            'totalMapel',
            'totalBankSoal',
            'totalUjian',
            'totalSesiSelesai',
            'totalTerblokir',
            'avgNilai',
            'pendingPermohonan',
            'ujianTerbaru'
        ));
    }

    public function tataUsaha()
    {
        $activeYear = AcademicYear::getActive();

        $totalSiswaAktif = User::where('role_id', 3)
            ->where(function ($q) {
                $q->where('status_siswa', 'aktif')
                    ->orWhereNull('status_siswa');
            })
            ->where('kelas', '!=', 'Alumni')
            ->count();

        $totalAlumni = User::where('role_id', 3)
            ->where(function ($q) {
                $q->where('status_siswa', 'alumni')
                    ->orWhere('kelas', 'Alumni')
                    ->orWhereNotNull('tahun_lulus_id');
            })
            ->count();

        $totalPegawai = User::where('role_id', '!=', 3)->count();
        $totalBerita = Berita::count();
        $pendingLayananGuru = LayananGuru::where('status', 'pending')->count();
        $diprosesLayananGuru = LayananGuru::where('status', 'diproses')->count();
        $pendingPermohonan = PermohonanInformasi::where('status', 'pending')->count();

        $layananTerbaru = LayananGuru::with('guru')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'diproses' THEN 1 ELSE 2 END ASC")
            ->orderBy('id', 'desc')
            ->take(6)
            ->get();

        $permohonanTerbaru = PermohonanInformasi::orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END ASC")
            ->orderBy('id', 'desc')
            ->take(6)
            ->get();

        return view('tu.dashboard', compact(
            'activeYear',
            'totalSiswaAktif',
            'totalAlumni',
            'totalPegawai',
            'totalBerita',
            'pendingLayananGuru',
            'diprosesLayananGuru',
            'pendingPermohonan',
            'layananTerbaru',
            'permohonanTerbaru'
        ));
    }
}

