<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Guru;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\OsisPublicController;
use App\Http\Controllers\Perpus\PerpusDashboardController;
use App\Http\Controllers\PerpustakaanPublicController;
use App\Http\Controllers\Siswa;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Sistem Informasi SMP Negeri 3 Ngawen (Espega Sinau)
|--------------------------------------------------------------------------
*/

// Dynamic Stream Fallback for Legacy Question Images
Route::get('/assets/img/soal/{filename}', function ($filename) {
    $path = public_path('assets/img/soal/'.$filename);
    if (! File::exists($path)) {
        $path = base_path('espega_old/assets/img/soal/'.$filename);
    }
    if (File::exists($path)) {
        return response()->file($path);
    }
    abort(404);
})->where('filename', '.*');

// Route Logo Sekolah Resmi SMPN 3 Ngawen
Route::get('/assets/img/logo-espega.png', function () {
    $uploaded = 'C:/Users/PC-ESPEGA CANDRA/.gemini/antigravity/brain/a1c0231b-f73a-4f48-848f-82565028b109/.user_uploaded/media_1794463450830_9c7c4028.jpg';
    $targetDir = public_path('assets/img');
    $target = $targetDir.'/logo-espega.png';
    if (! File::exists($target) && File::exists($uploaded)) {
        if (! File::isDirectory($targetDir)) {
            File::makeDirectory($targetDir, 0755, true);
        }
        File::copy($uploaded, $target);
    }
    if (File::exists($target)) {
        return response()->file($target);
    }
    if (File::exists($uploaded)) {
        return response()->file($uploaded);
    }
    abort(404);
});

// 1. Landing Page Profesional SMP Negeri 3 Ngawen & Berita Publik
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/berita/{slug}', [LandingController::class, 'show'])->name('berita.show');
Route::post('/permohonan-informasi', [LandingController::class, 'storePermohonan'])->name('permohonan.store');
Route::post('/permohonan-informasi/cek', [LandingController::class, 'cekPermohonan'])->name('permohonan.cek');

// 1B. Pemilihan Ketua & Wakil Ketua OSIS (E-Voting Pilketos)
Route::prefix('pemilihan-osis')->name('osis.')->group(function () {
    Route::get('/', [OsisPublicController::class, 'landing'])->name('landing');
    Route::get('/login', [OsisPublicController::class, 'showLogin'])->name('login');
    Route::post('/login', [OsisPublicController::class, 'login'])->name('login.post');
    Route::get('/vote', [OsisPublicController::class, 'votePage'])->name('vote');
    Route::post('/vote', [OsisPublicController::class, 'submitVote'])->name('vote.post');
    Route::match(['get', 'post'], '/logout', [OsisPublicController::class, 'logout'])->name('logout');
});

// 1C. Perpustakaan Widya Mandala (OPAC, Rak Buku, Baca Online, Buku Tamu)
Route::prefix('perpustakaan')->name('perpus.')->group(function () {
    Route::get('/', [PerpustakaanPublicController::class, 'index'])->name('landing');
    Route::post('/reader-login', [PerpustakaanPublicController::class, 'loginReader'])->name('reader.login');
    Route::match(['get', 'post'], '/reader-logout', [PerpustakaanPublicController::class, 'logoutReader'])->name('reader.logout');
    Route::post('/buku-tamu', [PerpustakaanPublicController::class, 'storeGuestbook'])->name('guestbook.store');
    Route::get('/baca/{book}', [PerpustakaanPublicController::class, 'readBook'])->name('read');
});

// 2. Autentikasi Pengguna
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::match(['get', 'post'], '/logout', [LoginController::class, 'logout'])->name('logout');

// 3. Modul Administrator & Tata Usaha (SIAKAD & CBT Admin)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin,tata_usaha'])->group(function () {
    // Dashboard Khusus Admin
    Route::middleware('role:admin')->group(function () {
        Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');
    });

    // Modul Tata Usaha (dan Admin): Alumni, Berita, Permohonan Informasi, Data Siswa, Administrasi Siswa, Data Guru
    Route::middleware('role:admin,tata_usaha')->group(function () {
        Route::get('/alumni', [Admin\AcademicYearController::class, 'alumni'])->name('alumni.index');

        // Berita Harian & Buku Harian Sekolah
        Route::get('/berita', [Admin\BeritaController::class, 'index'])->name('berita.index');
        Route::post('/berita', [Admin\BeritaController::class, 'store'])->name('berita.store');
        Route::put('/berita/{berita}', [Admin\BeritaController::class, 'update'])->name('berita.update');
        Route::post('/berita/{berita}/toggle-web', [Admin\BeritaController::class, 'toggleWeb'])->name('berita.toggle_web');
        Route::delete('/berita/{berita}', [Admin\BeritaController::class, 'destroy'])->name('berita.destroy');

        // Layanan Permohonan Informasi & Pengaduan Publik
        Route::get('/permohonan-informasi', [Admin\PermohonanInformasiController::class, 'index'])->name('permohonan.index');
        Route::put('/permohonan-informasi/{permohonan}', [Admin\PermohonanInformasiController::class, 'update'])->name('permohonan.update');
        Route::delete('/permohonan-informasi/{permohonan}', [Admin\PermohonanInformasiController::class, 'destroy'])->name('permohonan.destroy');

        // Manajemen Siswa (Import, Export, Cetak Kartu, Bulk Action)
        Route::get('/users/siswa', [Admin\UserController::class, 'siswa'])->name('users.siswa');
        Route::post('/users/siswa', [Admin\UserController::class, 'storeSiswa'])->name('users.store_siswa');
        Route::put('/users/siswa/{user}', [Admin\UserController::class, 'updateSiswa'])->name('users.update_siswa');
        Route::post('/users/siswa/import', [Admin\UserController::class, 'importSiswa'])->name('users.siswa.import');
        Route::get('/users/siswa/export', [Admin\UserController::class, 'exportSiswa'])->name('users.siswa.export');
        Route::get('/users/siswa/template', [Admin\UserController::class, 'templateSiswa'])->name('users.siswa.template');
        Route::get('/users/siswa/cetak-kartu', [Admin\UserController::class, 'cetakKartu'])->name('users.siswa.cetak_kartu');
        Route::post('/users/siswa/bulk-action', [Admin\UserController::class, 'bulkAction'])->name('users.siswa.bulk_action');

        // Administrasi lengkap dan arsip dokumen siswa
        Route::get('/student-administration', [Admin\StudentAdministrationController::class, 'index'])->name('student_administration.index');
        Route::get('/student-administration/{student}', [Admin\StudentAdministrationController::class, 'show'])->name('student_administration.show');
        Route::put('/student-administration/{student}', [Admin\StudentAdministrationController::class, 'update'])->name('student_administration.update');
        Route::post('/student-administration/{student}/documents', [Admin\StudentAdministrationController::class, 'storeDocument'])->name('student_administration.documents.store');
        Route::get('/student-administration/{student}/documents/{document}', [Admin\StudentAdministrationController::class, 'downloadDocument'])->name('student_administration.documents.download');
        Route::delete('/student-administration/{student}/documents/{document}', [Admin\StudentAdministrationController::class, 'destroyDocument'])->name('student_administration.documents.destroy');
        Route::post('/student-administration/document-types', [Admin\StudentAdministrationController::class, 'storeDocumentType'])->name('student_administration.document_types.store');

        // Manajemen Guru & Staf (Kepala Sekolah / Tata Usaha)
        Route::get('/users/guru', [Admin\UserController::class, 'guru'])->name('users.guru');
        Route::post('/users/guru', [Admin\UserController::class, 'storeGuru'])->name('users.store_guru');
        Route::put('/users/guru/{user}', [Admin\UserController::class, 'updateGuru'])->name('users.update_guru');
        Route::delete('/users/guru/{user}', [Admin\UserController::class, 'destroyGuru'])->name('users.destroy_guru');
        Route::post('/users/{user}/reset-token', [Admin\UserController::class, 'resetToken'])->name('users.reset_token');
        Route::post('/users/{user}/toggle-blokir', [Admin\UserController::class, 'toggleBlokir'])->name('users.toggle_blokir');
        Route::delete('/users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');
    });

    // Modul Khusus Admin
    Route::middleware('role:admin')->group(function () {
        // Manajemen Tahun Ajaran & SIAKAD Sekolah
        Route::get('/academic-years', [Admin\AcademicYearController::class, 'index'])->name('academic_years.index');
        Route::post('/academic-years', [Admin\AcademicYearController::class, 'store'])->name('academic_years.store');
        Route::put('/academic-years/{academicYear}', [Admin\AcademicYearController::class, 'update'])->name('academic_years.update');
        Route::delete('/academic-years/{academicYear}', [Admin\AcademicYearController::class, 'destroy'])->name('academic_years.destroy');
        Route::post('/academic-years/{academicYear}/set-active', [Admin\AcademicYearController::class, 'setActive'])->name('academic_years.set_active');
        Route::post('/academic-years/kenaikan-kelas', [Admin\AcademicYearController::class, 'kenaikanKelas'])->name('academic_years.kenaikan_kelas');

        // Manajemen Rombongan Belajar (Rombel / Kelas)
        Route::get('/rombels', [Admin\RombelController::class, 'index'])->name('rombels.index');
        Route::post('/rombels', [Admin\RombelController::class, 'store'])->name('rombels.store');
        Route::get('/rombels/{rombel}', [Admin\RombelController::class, 'show'])->name('rombels.show');
        Route::put('/rombels/{rombel}', [Admin\RombelController::class, 'update'])->name('rombels.update');
        Route::delete('/rombels/{rombel}', [Admin\RombelController::class, 'destroy'])->name('rombels.destroy');
        Route::post('/rombels/sync', [Admin\RombelController::class, 'syncFromStudents'])->name('rombels.sync');

        // Manajemen Mata Pelajaran (Mapel)
        Route::get('/subjects', [Admin\SubjectController::class, 'index'])->name('subjects.index');
        Route::post('/subjects', [Admin\SubjectController::class, 'store'])->name('subjects.store');
        Route::put('/subjects/{subject}', [Admin\SubjectController::class, 'update'])->name('subjects.update');
        Route::delete('/subjects/{subject}', [Admin\SubjectController::class, 'destroy'])->name('subjects.destroy');

        // Jadwal Ujian
        Route::get('/exams', [Admin\ExamController::class, 'index'])->name('exams.index');
        Route::post('/exams', [Admin\ExamController::class, 'store'])->name('exams.store');
        Route::put('/exams/{exam}', [Admin\ExamController::class, 'update'])->name('exams.update');
        Route::delete('/exams/{exam}', [Admin\ExamController::class, 'destroy'])->name('exams.destroy');
        Route::post('/exams/{exam}/regenerate-token', [Admin\ExamController::class, 'regenerateToken'])->name('exams.regenerate_token');

        // Sesi Ujian & Live Monitoring
        Route::get('/sessions', [Admin\ExamSessionController::class, 'index'])->name('sessions.index');
        Route::post('/sessions/bulk-action', [Admin\ExamSessionController::class, 'bulkAction'])->name('sessions.bulk_action');
        Route::post('/sessions/{session}/unblock', [Admin\ExamSessionController::class, 'unblock'])->name('sessions.unblock');
        Route::post('/sessions/{session}/force-submit', [Admin\ExamSessionController::class, 'forceSubmit'])->name('sessions.force_submit');
        Route::post('/sessions/{session}/reset', [Admin\ExamSessionController::class, 'resetSession'])->name('sessions.reset');
        Route::delete('/sessions/{session}', [Admin\ExamSessionController::class, 'destroy'])->name('sessions.destroy');

        // Bank Soal & Butir Soal Pusat
        Route::get('/bank-soal', [Admin\BankSoalController::class, 'index'])->name('bank_soal.index');
        Route::post('/bank-soal', [Admin\BankSoalController::class, 'storeBank'])->name('bank_soal.store');
        Route::post('/bank-soal/{bank}/toggle-rilis', [Admin\BankSoalController::class, 'toggleRilis'])->name('bank_soal.toggle_rilis');
        Route::delete('/bank-soal/{bank}', [Admin\BankSoalController::class, 'destroyBank'])->name('bank_soal.destroy');
        Route::post('/bank-soal/{bank}/acak-soal', [Admin\BankSoalController::class, 'acakSemuaSoal'])->name('bank_soal.acak_soal');
        Route::post('/bank-soal/{bank}/reset-urutan', [Admin\BankSoalController::class, 'resetUrutanSoal'])->name('bank_soal.reset_urutan');
        Route::get('/bank-soal/{bank}/export-excel', [Admin\BankSoalController::class, 'exportExcel'])->name('bank_soal.export_excel');
        Route::get('/bank-soal/{bank}/export-pdf', [Admin\BankSoalController::class, 'exportPdf'])->name('bank_soal.export_pdf');
        Route::post('/bank-soal/questions', [Admin\BankSoalController::class, 'storeQuestion'])->name('bank_soal.questions.store');
        Route::post('/bank-soal/questions/bulk-action', [Admin\BankSoalController::class, 'bulkActionQuestions'])->name('bank_soal.questions.bulk_action');
        Route::put('/bank-soal/questions/{question}', [Admin\BankSoalController::class, 'updateQuestion'])->name('bank_soal.questions.update');
        Route::delete('/bank-soal/questions/{question}', [Admin\BankSoalController::class, 'destroyQuestion'])->name('bank_soal.questions.destroy');

        // Absensi siswa harian
        Route::get('/attendance', [Admin\StudentAttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/monthly', [Admin\StudentAttendanceController::class, 'monthly'])->name('attendance.monthly');
        Route::get('/attendance/monthly/export/pdf', [Admin\StudentAttendanceController::class, 'exportMonthlyPdf'])->name('attendance.monthly.export_pdf');
        Route::post('/attendance', [Admin\StudentAttendanceController::class, 'store'])->name('attendance.store');
        Route::get('/attendance/export/pdf', [Admin\StudentAttendanceController::class, 'exportPdf'])->name('attendance.export_pdf');

        // Laporan & Nilai (Export Excel Lengkap)
        Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export-excel', [Admin\ReportController::class, 'exportExcel'])->name('reports.export_excel');

        // Manajemen Pemilihan OSIS (Pilketos)
        Route::get('/osis', [Admin\OsisController::class, 'index'])->name('osis.index');
        Route::post('/osis/elections', [Admin\OsisController::class, 'storeElection'])->name('osis.elections.store');
        Route::put('/osis/elections/{election}', [Admin\OsisController::class, 'updateElection'])->name('osis.elections.update');
        Route::delete('/osis/elections/{election}', [Admin\OsisController::class, 'destroyElection'])->name('osis.elections.destroy');
        Route::post('/osis/elections/{election}/activate', [Admin\OsisController::class, 'setActiveElection'])->name('osis.elections.activate');
        Route::post('/osis/elections/{election}/reset-votes', [Admin\OsisController::class, 'resetVotes'])->name('osis.elections.reset_votes');
        Route::post('/osis/candidates', [Admin\OsisController::class, 'storeCandidate'])->name('osis.candidates.store');
        Route::put('/osis/candidates/{candidate}', [Admin\OsisController::class, 'updateCandidate'])->name('osis.candidates.update');
        Route::delete('/osis/candidates/{candidate}', [Admin\OsisController::class, 'destroyCandidate'])->name('osis.candidates.destroy');

        // Backup & Restore Sistem
        Route::get('/backup', [Admin\BackupController::class, 'index'])->name('backup.index');
        Route::post('/backup/create', [Admin\BackupController::class, 'create'])->name('backup.create');
        Route::get('/backup/progress/{token}', [Admin\BackupController::class, 'progress'])->name('backup.progress');
        Route::get('/backup/file/{token}', [Admin\BackupController::class, 'downloadFile'])->name('backup.download_file');
        Route::post('/backup/download', [Admin\BackupController::class, 'download'])->name('backup.download');
        Route::post('/backup/restore', [Admin\BackupController::class, 'restore'])->name('backup.restore');
        Route::post('/backup/restore-chunk', [Admin\BackupController::class, 'restoreChunk'])->name('backup.restore_chunk');
        Route::post('/backup/restore-execute', [Admin\BackupController::class, 'restoreExecute'])->name('backup.restore_execute');
    });
});

// 3A. Modul Kepala Sekolah (Dashboard Eksekutif)
Route::prefix('kepala-sekolah')->name('kepsek.')->middleware(['auth', 'role:kepala_sekolah'])->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'kepalaSekolah'])->name('dashboard');
});

// 3A2. Modul Khusus Tata Usaha (Dashboard & Layanan Guru)
Route::prefix('tata-usaha')->name('tu.')->middleware(['auth', 'role:tata_usaha'])->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'tataUsaha'])->name('dashboard');
    Route::get('/layanan-guru', [Admin\LayananGuruController::class, 'index'])->name('layanan.index');
    Route::put('/layanan-guru/{layanan}', [Admin\LayananGuruController::class, 'update'])->name('layanan.update');
    Route::get('/layanan-guru/{layanan}/lampiran', [Admin\LayananGuruController::class, 'downloadLampiran'])->name('layanan.download_lampiran');
    Route::get('/layanan-guru/{layanan}/balasan', [Admin\LayananGuruController::class, 'downloadBalasan'])->name('layanan.download_balasan');
    Route::delete('/layanan-guru/{layanan}', [Admin\LayananGuruController::class, 'destroy'])->name('layanan.destroy');
});

// 3B. Modul Khusus Pengelola Perpustakaan Widya Mandala (Terpisah dari Admin)
Route::prefix('panel-perpus')->name('perpus.')->middleware(['auth', 'role:perpustakaan'])->group(function () {
    Route::get('/', [PerpusDashboardController::class, 'dashboard'])->name('dashboard');

    // Bibliografi & Koleksi Buku
    Route::get('/books', [PerpusDashboardController::class, 'books'])->name('books');
    Route::post('/books', [PerpusDashboardController::class, 'storeBook'])->name('books.store');
    Route::post('/books/import', [PerpusDashboardController::class, 'importBooks'])->name('books.import');
    Route::get('/books/export', [PerpusDashboardController::class, 'exportBooks'])->name('books.export');
    Route::get('/books/print-labels', [PerpusDashboardController::class, 'printBookLabels'])->name('books.print_labels');
    Route::get('/books/print-qr-labels', [PerpusDashboardController::class, 'printBookQrLabels'])->name('books.print_qr_labels');
    Route::get('/books/template', [PerpusDashboardController::class, 'templateBooks'])->name('books.template');
    Route::put('/books/{book}', [PerpusDashboardController::class, 'updateBook'])->name('books.update');
    Route::delete('/books/{book}', [PerpusDashboardController::class, 'destroyBook'])->name('books.destroy');

    // Kelola Anggota Perpustakaan (Siswa & Guru)
    Route::get('/members', [PerpusDashboardController::class, 'members'])->name('members');
    Route::get('/members/print-cards', [PerpusDashboardController::class, 'printMemberCards'])->name('members.print_cards');
    Route::post('/members/sync', [PerpusDashboardController::class, 'syncMembers'])->name('members.sync');
    Route::post('/members', [PerpusDashboardController::class, 'storeMember'])->name('members.store');
    Route::post('/members/{member}/toggle', [PerpusDashboardController::class, 'toggleMemberStatus'])->name('members.toggle');
    Route::delete('/members/{member}', [PerpusDashboardController::class, 'destroyMember'])->name('members.destroy');

    // Sirkulasi Peminjaman & Pengembalian
    Route::get('/circulation', [PerpusDashboardController::class, 'circulation'])->name('circulation');
    Route::post('/circulation', [PerpusDashboardController::class, 'storeLoan'])->name('circulation.store');
    Route::post('/circulation/{loan}/return', [PerpusDashboardController::class, 'returnLoan'])->name('circulation.return');
    Route::post('/circulation/{loan}/extend', [PerpusDashboardController::class, 'extendLoan'])->name('circulation.extend');

    // Buku Tamu, Rekap Pengunjung & Export PDF
    Route::get('/visitors', [PerpusDashboardController::class, 'visitors'])->name('visitors');
    Route::post('/visitors', [PerpusDashboardController::class, 'storeVisitManual'])->name('visitors.store');
    Route::post('/visitors/scan-qr', [PerpusDashboardController::class, 'scanVisitQr'])->name('visitors.scan_qr');
    Route::delete('/visitors/{visit}', [PerpusDashboardController::class, 'destroyVisit'])->name('visitors.destroy');
    Route::get('/reports/pdf', [PerpusDashboardController::class, 'exportPdfReport'])->name('reports.pdf');
});

// 4. Modul Guru Pengampu
Route::prefix('guru')->name('guru.')->middleware(['auth', 'role:guru'])->group(function () {
    Route::get('/dashboard', [Guru\DashboardController::class, 'index'])->name('dashboard');

    // Arsip dokumen administrasi pribadi guru
    Route::get('/administrasi', [Guru\AdministrationController::class, 'index'])->name('administration.index');
    Route::post('/administrasi', [Guru\AdministrationController::class, 'store'])->name('administration.store');
    Route::get('/administrasi/{document}/download', [Guru\AdministrationController::class, 'download'])->name('administration.download');
    Route::delete('/administrasi/{document}', [Guru\AdministrationController::class, 'destroy'])->name('administration.destroy');

    // Paket Bank Soal Guru
    Route::get('/bank-soal', [Guru\BankSoalController::class, 'index'])->name('bank_soal.index');
    Route::post('/bank-soal', [Guru\BankSoalController::class, 'store'])->name('bank_soal.store');
    Route::post('/bank-soal/{bank}/release', [Guru\BankSoalController::class, 'release'])->name('bank_soal.release');
    Route::post('/bank-soal/{bank}/unrelease', [Guru\BankSoalController::class, 'unrelease'])->name('bank_soal.unrelease');
    Route::put('/bank-soal/{bank}', [Guru\BankSoalController::class, 'update'])->name('bank_soal.update');
    Route::delete('/bank-soal/{bank}', [Guru\BankSoalController::class, 'destroy'])->name('bank_soal.destroy');

    // Butir Soal per Paket (Import, Export Excel/PDF, Template, Acak, Bulk Action)
    Route::get('/bank-soal/{bank}/questions', [Guru\QuestionController::class, 'index'])->name('questions.index');
    Route::post('/bank-soal/{bank}/questions', [Guru\QuestionController::class, 'store'])->name('questions.store');
    Route::post('/bank-soal/{bank}/questions/import', [Guru\QuestionController::class, 'import'])->name('questions.import');
    Route::get('/bank-soal/{bank}/questions/export-excel', [Guru\QuestionController::class, 'exportExcel'])->name('questions.export_excel');
    Route::get('/bank-soal/{bank}/questions/export-pdf', [Guru\QuestionController::class, 'exportPdf'])->name('questions.export_pdf');
    Route::get('/questions/template', [Guru\QuestionController::class, 'template'])->name('questions.template');
    Route::post('/bank-soal/{bank}/questions/bulk-action', [Guru\QuestionController::class, 'bulkAction'])->name('questions.bulk_action');
    Route::post('/bank-soal/{bank}/questions/acak-semua', [Guru\QuestionController::class, 'acakSemua'])->name('questions.acak_semua');
    Route::post('/bank-soal/{bank}/questions/reset-urutan', [Guru\QuestionController::class, 'resetUrutan'])->name('questions.reset_urutan');
    Route::put('/questions/{question}', [Guru\QuestionController::class, 'update'])->name('questions.update');
    Route::delete('/questions/{question}', [Guru\QuestionController::class, 'destroy'])->name('questions.destroy');

    // Hasil & Nilai Siswa
    Route::get('/results', [Guru\ExamResultController::class, 'index'])->name('results.index');
    Route::get('/results/export-excel', [Guru\ExamResultController::class, 'exportExcel'])->name('results.export_excel');

    // Buku Harian Guru & Warta Sekolah
    Route::get('/berita', [Guru\BeritaController::class, 'index'])->name('berita.index');
    Route::post('/berita', [Guru\BeritaController::class, 'store'])->name('berita.store');
    Route::put('/berita/{berita}', [Guru\BeritaController::class, 'update'])->name('berita.update');
    Route::post('/berita/{berita}/toggle-web', [Guru\BeritaController::class, 'toggleWeb'])->name('berita.toggle_web');
    Route::delete('/berita/{berita}', [Guru\BeritaController::class, 'destroy'])->name('berita.destroy');

    // Layanan Guru ke Tata Usaha (Cetak Dokumen, Persuratan, Informasi)
    Route::get('/layanan-guru', [Guru\LayananGuruController::class, 'index'])->name('layanan.index');
    Route::post('/layanan-guru', [Guru\LayananGuruController::class, 'store'])->name('layanan.store');
    Route::get('/layanan-guru/{layanan}/lampiran', [Guru\LayananGuruController::class, 'downloadLampiran'])->name('layanan.download_lampiran');
    Route::get('/layanan-guru/{layanan}/balasan', [Guru\LayananGuruController::class, 'downloadBalasan'])->name('layanan.download_balasan');
    Route::delete('/layanan-guru/{layanan}', [Guru\LayananGuruController::class, 'destroy'])->name('layanan.destroy');
});

// 5. Modul Siswa (CBT Engine)
Route::prefix('siswa')->name('siswa.')->middleware(['auth', 'role:siswa'])->group(function () {
    Route::get('/dashboard', [Siswa\DashboardController::class, 'index'])->name('dashboard');

    // Ujian CBT
    Route::post('/exam/{exam}/verify-token', [Siswa\ExamController::class, 'verifyToken'])->name('exam.verify_token');
    Route::get('/exam/{exam}', [Siswa\ExamController::class, 'show'])->name('exam.show');
    Route::get('/exam/{exam}/get-soal', [Siswa\ExamController::class, 'getSoal'])->name('exam.get_soal');
    Route::post('/exam/{exam}/save-answer', [Siswa\ExamController::class, 'saveAnswer'])->name('exam.save_answer');
    Route::post('/exam/{exam}/update-timer', [Siswa\ExamController::class, 'updateTimer'])->name('exam.update_timer');
    Route::post('/exam/{exam}/submit', [Siswa\ExamController::class, 'submit'])->name('exam.submit');
    Route::get('/exam/{exam}/result', [Siswa\ExamController::class, 'result'])->name('exam.result');
    Route::post('/exam/{exam}/report-cheating', [Siswa\ExamController::class, 'reportCheating'])->name('exam.report_cheating');
});
