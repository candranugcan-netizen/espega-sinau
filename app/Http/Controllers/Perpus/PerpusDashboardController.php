<?php

namespace App\Http\Controllers\Perpus;

use App\Http\Controllers\Controller;
use App\Models\LibraryBook;
use App\Models\LibraryEbookRead;
use App\Models\LibraryLoan;
use App\Models\LibraryMember;
use App\Models\LibraryVisit;
use App\Models\User;
use App\Services\ExcelService;
use App\Services\ImageOptimizerService;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PerpusDashboardController extends Controller
{
    public function dashboard()
    {
        $totalJudul = LibraryBook::count();
        $totalEksemplar = (int) LibraryBook::sum('stok');
        $totalDigital = LibraryBook::where(function ($q) {
            $q->whereNotNull('file_pdf')->where('file_pdf', '!=', '')
                ->orWhere(function ($q2) {
                    $q2->whereNotNull('konten_online')->where('konten_online', '!=', '');
                });
        })->count();
        $totalAnggota = LibraryMember::where('status', 'aktif')->count();
        $pinjamanAktif = LibraryLoan::where('status', 'dipinjam')->count();
        $pinjamanTerlambat = LibraryLoan::where('status', 'dipinjam')
            ->whereDate('tanggal_jatuh_tempo', '<', now()->toDateString())
            ->count();

        $recentLoans = LibraryLoan::with(['book', 'member.user'])
            ->orderBy('id', 'desc')
            ->limit(8)
            ->get();

        $popularBooks = LibraryBook::orderBy('dibaca', 'desc')
            ->orderBy('id', 'desc')
            ->limit(5)
            ->get();

        return view('perpus.dashboard', compact(
            'totalJudul',
            'totalEksemplar',
            'totalDigital',
            'totalAnggota',
            'pinjamanAktif',
            'pinjamanTerlambat',
            'recentLoans',
            'popularBooks'
        ));
    }

    // ==================== BIBLIOGRAFI & KOLEKSI BUKU ====================

    public function books(Request $request)
    {
        $query = LibraryBook::withCount('activeLoans');

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where(function ($sq) use ($q) {
                $sq->where('judul', 'LIKE', "%$q%")
                    ->orWhere('pengarang', 'LIKE', "%$q%")
                    ->orWhere('kode_buku', 'LIKE', "%$q%")
                    ->orWhere('isbn', 'LIKE', "%$q%");
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->input('kategori'));
        }

        if ($request->filled('rak')) {
            $query->where('rak', $request->input('rak'));
        }

        $books = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        $kategoris = LibraryBook::select('kategori')->distinct()->whereNotNull('kategori')->pluck('kategori');
        $raks = LibraryBook::select('rak')->distinct()->whereNotNull('rak')->pluck('rak');

        return view('perpus.books', compact('books', 'kategoris', 'raks'));
    }

    public function exportBooks(Request $request)
    {
        return ExcelService::exportBooks(
            $request->input('q'),
            $request->input('kategori'),
            $request->input('rak')
        );
    }

    public function printBookLabels(Request $request)
    {
        $books = $this->filteredBooksForPrint($request);

        return view('perpus.print_book_labels', compact('books'));
    }

    public function printBookQrLabels(Request $request)
    {
        $books = $this->filteredBooksForPrint($request);

        return view('perpus.print_book_qr', compact('books'));
    }

    private function filteredBooksForPrint(Request $request)
    {
        $query = LibraryBook::query();

        if ($request->filled('book_id')) {
            $query->where('id', (int) $request->input('book_id'));
        }

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where(function ($sq) use ($q) {
                $sq->where('judul', 'LIKE', "%$q%")
                    ->orWhere('pengarang', 'LIKE', "%$q%")
                    ->orWhere('kode_buku', 'LIKE', "%$q%")
                    ->orWhere('isbn', 'LIKE', "%$q%");
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->input('kategori'));
        }

        if ($request->filled('rak')) {
            $query->where('rak', $request->input('rak'));
        }

        return $query->orderBy('judul')->get();
    }

    public function storeBook(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'kode_buku' => 'nullable|string|max:50',
            'isbn' => 'nullable|string|max:40',
            'pengarang' => 'nullable|string|max:150',
            'penerbit' => 'nullable|string|max:150',
            'tahun_terbit' => 'nullable|string|max:10',
            'kategori' => 'required|string|max:80',
            'rak' => 'required|string|max:80',
            'stok' => 'required|integer|min:0',
            'cover' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
            'file_pdf' => 'nullable|mimes:pdf|max:20480',
            'konten_online' => 'nullable|string',
            'deskripsi' => 'nullable|string',
        ]);

        $coverPath = null;
        if ($request->hasFile('cover')) {
            $dest = public_path('uploads/perpus/covers');
            $filename = ImageOptimizerService::uploadAndConvertToWebp($request->file('cover'), $dest, 1000, 82, 'cover_');
            $coverPath = 'uploads/perpus/covers/'.$filename;
        }

        $pdfPath = null;
        if ($request->hasFile('file_pdf')) {
            $destPdf = public_path('uploads/perpus/pdf');
            if (! File::isDirectory($destPdf)) {
                File::makeDirectory($destPdf, 0755, true);
            }
            $pdfName = 'ebook_'.time().'_'.Str::random(6).'.pdf';
            $request->file('file_pdf')->move($destPdf, $pdfName);
            $pdfPath = 'uploads/perpus/pdf/'.$pdfName;
        }

        $book = LibraryBook::create([
            'kode_buku' => $request->input('kode_buku'),
            'isbn' => $request->input('isbn'),
            'judul' => trim($request->input('judul')),
            'pengarang' => $request->input('pengarang'),
            'penerbit' => $request->input('penerbit'),
            'tahun_terbit' => $request->input('tahun_terbit'),
            'kategori' => trim($request->input('kategori')),
            'rak' => trim($request->input('rak')),
            'stok' => (int) $request->input('stok'),
            'cover' => $coverPath,
            'file_pdf' => $pdfPath,
            'konten_online' => $request->input('konten_online'),
            'deskripsi' => $request->input('deskripsi'),
        ]);

        return back()->with('success', "Buku '{$book->judul}' berhasil ditambahkan ke katalog Widya Mandala.");
    }

    public function updateBook(Request $request, LibraryBook $book)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'kode_buku' => 'nullable|string|max:50',
            'isbn' => 'nullable|string|max:40',
            'pengarang' => 'nullable|string|max:150',
            'penerbit' => 'nullable|string|max:150',
            'tahun_terbit' => 'nullable|string|max:10',
            'kategori' => 'required|string|max:80',
            'rak' => 'required|string|max:80',
            'stok' => 'required|integer|min:0',
            'cover' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
            'file_pdf' => 'nullable|mimes:pdf|max:20480',
            'konten_online' => 'nullable|string',
            'deskripsi' => 'nullable|string',
        ]);

        $coverPath = $book->cover;
        if ($request->hasFile('cover')) {
            if ($book->cover && File::exists(public_path($book->cover))) {
                File::delete(public_path($book->cover));
            }
            $dest = public_path('uploads/perpus/covers');
            $filename = ImageOptimizerService::uploadAndConvertToWebp($request->file('cover'), $dest, 1000, 82, 'cover_');
            $coverPath = 'uploads/perpus/covers/'.$filename;
        }

        $pdfPath = $book->file_pdf;
        if ($request->hasFile('file_pdf')) {
            if ($book->file_pdf && File::exists(public_path($book->file_pdf))) {
                File::delete(public_path($book->file_pdf));
            }
            $destPdf = public_path('uploads/perpus/pdf');
            if (! File::isDirectory($destPdf)) {
                File::makeDirectory($destPdf, 0755, true);
            }
            $pdfName = 'ebook_'.time().'_'.Str::random(6).'.pdf';
            $request->file('file_pdf')->move($destPdf, $pdfName);
            $pdfPath = 'uploads/perpus/pdf/'.$pdfName;
        }

        $book->update([
            'kode_buku' => $request->input('kode_buku'),
            'isbn' => $request->input('isbn'),
            'judul' => trim($request->input('judul')),
            'pengarang' => $request->input('pengarang'),
            'penerbit' => $request->input('penerbit'),
            'tahun_terbit' => $request->input('tahun_terbit'),
            'kategori' => trim($request->input('kategori')),
            'rak' => trim($request->input('rak')),
            'stok' => (int) $request->input('stok'),
            'cover' => $coverPath,
            'file_pdf' => $pdfPath,
            'konten_online' => $request->input('konten_online'),
            'deskripsi' => $request->input('deskripsi'),
        ]);

        return back()->with('success', "Data bibliografi '{$book->judul}' berhasil diperbarui.");
    }

    public function destroyBook(LibraryBook $book)
    {
        if ($book->activeLoans()->exists()) {
            return back()->with('error', 'Buku tidak dapat dihapus karena masih ada eksemplar yang sedang dipinjam.');
        }

        if ($book->cover && File::exists(public_path($book->cover))) {
            File::delete(public_path($book->cover));
        }
        if ($book->file_pdf && File::exists(public_path($book->file_pdf))) {
            File::delete(public_path($book->file_pdf));
        }

        $judul = $book->judul;
        $book->loans()->delete();
        $book->delete();

        return back()->with('success', "Buku '{$judul}' berhasil dihapus dari koleksi.");
    }

    public function importBooks(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|file|mimes:xlsx,xls,csv,txt',
        ]);

        try {
            $count = ExcelService::importBooks($request->file('file_excel'));

            return back()->with('success', "Berhasil mengimpor {$count} koleksi buku ke Perpustakaan Widya Mandala.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengimpor file Excel: '.$e->getMessage());
        }
    }

    public function templateBooks()
    {
        return ExcelService::templateBooks();
    }

    // ==================== KELOLA ANGGOTA PERPUSTAKAAN ====================

    public function members(Request $request)
    {
        $query = LibraryMember::with('user')->withCount('activeLoans');

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where(function ($sq) use ($q) {
                $sq->where('nomor_anggota', 'LIKE', "%$q%")
                    ->orWhereHas('user', function ($uq) use ($q) {
                        $uq->where('nama_lengkap', 'LIKE', "%$q%")
                            ->orWhere('nis', 'LIKE', "%$q%")
                            ->orWhere('username', 'LIKE', "%$q%")
                            ->orWhere('kelas', 'LIKE', "%$q%");
                    });
            });
        }

        if ($request->filled('tipe')) {
            if ($request->input('tipe') === 'guru') {
                $query->whereIn('tipe_anggota', ['guru', 'pegawai']);
            } else {
                $query->where('tipe_anggota', $request->input('tipe'));
            }
        }

        $members = $query->orderBy('tipe_anggota')->orderBy('id', 'desc')->paginate(20)->withQueryString();

        // Daftar siswa aktif & pegawai (guru, kepala sekolah, TU, dll.) yang belum menjadi anggota perpus
        $registeredUserIds = LibraryMember::pluck('user_id')->toArray();
        $unregisteredUsers = User::with('role')
            ->whereNotIn('id', $registeredUserIds)
            ->where(function ($q) {
                $q->where('role_id', '!=', 3)
                    ->orWhere(function ($sq) {
                        $sq->where('role_id', 3)
                            ->where(function ($s1) {
                                $s1->whereNull('status_siswa')->orWhereNotIn('status_siswa', ['alumni', 'mutasi', 'keluar']);
                            })->where(function ($s2) {
                                $s2->whereNull('kelas')->orWhere('kelas', '!=', 'Alumni');
                            });
                    });
            })
            ->orderBy('role_id')
            ->orderBy('nama_lengkap')
            ->get();

        $totalSiswaAnggota = LibraryMember::where('tipe_anggota', 'siswa')->count();
        $totalGuruAnggota = LibraryMember::whereIn('tipe_anggota', ['guru', 'pegawai'])->count();

        return view('perpus.members', compact(
            'members',
            'unregisteredUsers',
            'totalSiswaAnggota',
            'totalGuruAnggota'
        ));
    }

    public function printMemberCards(Request $request)
    {
        $query = LibraryMember::with('user');

        if ($request->filled('member_id')) {
            $query->where('id', (int) $request->input('member_id'));
        }

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where(function ($sq) use ($q) {
                $sq->where('nomor_anggota', 'LIKE', "%$q%")
                    ->orWhereHas('user', function ($uq) use ($q) {
                        $uq->where('nama_lengkap', 'LIKE', "%$q%")
                            ->orWhere('nis', 'LIKE', "%$q%")
                            ->orWhere('username', 'LIKE', "%$q%")
                            ->orWhere('kelas', 'LIKE', "%$q%");
                    });
            });
        }

        if ($request->filled('tipe')) {
            if ($request->input('tipe') === 'guru') {
                $query->whereIn('tipe_anggota', ['guru', 'pegawai']);
            } else {
                $query->where('tipe_anggota', $request->input('tipe'));
            }
        }

        $members = $query->orderBy('tipe_anggota')->orderBy('nomor_anggota')->get();

        return view('perpus.print_member_cards', compact('members'));
    }

    public function syncMembers()
    {
        $eligibleUsers = User::where(function ($q) {
            $q->where('role_id', '!=', 3)
                ->orWhere(function ($sq) {
                    $sq->where('role_id', 3)
                        ->where(function ($s1) {
                            $s1->whereNull('status_siswa')->orWhereNotIn('status_siswa', ['alumni', 'mutasi', 'keluar']);
                        })->where(function ($s2) {
                            $s2->whereNull('kelas')->orWhere('kelas', '!=', 'Alumni');
                        });
                });
        })->get();

        $added = 0;
        foreach ($eligibleUsers as $u) {
            if (! LibraryMember::where('user_id', $u->id)->exists()) {
                $tipe = $u->isSiswa() ? 'siswa' : ($u->isGuru() ? 'guru' : 'pegawai');
                $kode = match ($tipe) {
                    'guru' => 'WM-G-'.str_pad((string) $u->id, 4, '0', STR_PAD_LEFT),
                    'pegawai' => 'WM-P-'.str_pad((string) $u->id, 4, '0', STR_PAD_LEFT),
                    default => 'WM-S-'.($u->nis ?: ($u->username ?: str_pad((string) $u->id, 4, '0', STR_PAD_LEFT))),
                };

                // Pastikan nomor anggota unik
                if (LibraryMember::where('nomor_anggota', $kode)->exists()) {
                    $kode .= '-'.$u->id;
                }

                LibraryMember::create([
                    'user_id' => $u->id,
                    'nomor_anggota' => $kode,
                    'tipe_anggota' => $tipe,
                    'status' => 'aktif',
                    'tanggal_daftar' => now()->toDateString(),
                ]);
                $added++;
            }
        }

        return back()->with('success', "Sinkronisasi selesai! Sebanyak {$added} anggota baru (siswa & pegawai/guru) berhasil didaftarkan.");
    }

    public function storeMember(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id|unique:library_members,user_id',
        ]);

        $u = User::findOrFail($request->input('user_id'));
        $tipe = $u->isSiswa() ? 'siswa' : ($u->isGuru() ? 'guru' : 'pegawai');
        $kode = match ($tipe) {
            'guru' => 'WM-G-'.str_pad((string) $u->id, 4, '0', STR_PAD_LEFT),
            'pegawai' => 'WM-P-'.str_pad((string) $u->id, 4, '0', STR_PAD_LEFT),
            default => 'WM-S-'.($u->nis ?: ($u->username ?: str_pad((string) $u->id, 4, '0', STR_PAD_LEFT))),
        };

        if (LibraryMember::where('nomor_anggota', $kode)->exists()) {
            $kode .= '-'.$u->id;
        }

        LibraryMember::create([
            'user_id' => $u->id,
            'nomor_anggota' => $kode,
            'tipe_anggota' => $tipe,
            'status' => 'aktif',
            'tanggal_daftar' => now()->toDateString(),
        ]);

        return back()->with('success', "Anggota '{$u->nama_lengkap}' berhasil didaftarkan ({$kode}).");
    }

    public function toggleMemberStatus(LibraryMember $member)
    {
        $newStatus = $member->status === 'aktif' ? 'nonaktif' : 'aktif';
        $member->update(['status' => $newStatus]);

        return back()->with('success', "Status anggota '{$member->user?->nama_lengkap}' diubah menjadi ".strtoupper($newStatus).'.');
    }

    public function destroyMember(LibraryMember $member)
    {
        if ($member->activeLoans()->exists()) {
            return back()->with('error', 'Anggota tidak dapat dihapus karena masih memiliki pinjaman buku aktif.');
        }

        $nama = $member->user?->nama_lengkap ?? $member->nomor_anggota;
        $member->loans()->delete();
        $member->delete();

        return back()->with('success', "Keanggotaan '{$nama}' berhasil dihapus.");
    }

    // ==================== SIRKULASI PEMINJAMAN & PENGEMBALIAN ====================

    public function circulation(Request $request)
    {
        $query = LibraryLoan::with(['book', 'member.user']);

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where(function ($sq) use ($q) {
                $sq->where('kode_transaksi', 'LIKE', "%$q%")
                    ->orWhereHas('book', fn ($bq) => $bq->where('judul', 'LIKE', "%$q%"))
                    ->orWhereHas('user', fn ($uq) => $uq->where('nama_lengkap', 'LIKE', "%$q%"));
            });
        }

        $statusFilter = $request->input('status', 'all');
        if ($statusFilter === 'dipinjam') {
            $query->where('status', 'dipinjam');
        } elseif ($statusFilter === 'terlambat') {
            $query->where('status', 'dipinjam')->whereDate('tanggal_jatuh_tempo', '<', now()->toDateString());
        } elseif ($statusFilter === 'dikembalikan') {
            $query->where('status', 'dikembalikan');
        }

        $loans = $query->orderByRaw("CASE WHEN status = 'dipinjam' THEN 0 ELSE 1 END")
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        $availableBooks = LibraryBook::withCount('activeLoans')
            ->orderBy('judul')
            ->get()
            ->filter(fn ($b) => $b->stok_tersedia > 0)
            ->values();

        $activeMembers = LibraryMember::with('user')
            ->where('status', 'aktif')
            ->orderBy('tipe_anggota')
            ->orderBy('nomor_anggota')
            ->get();

        $counts = [
            'dipinjam' => LibraryLoan::where('status', 'dipinjam')->count(),
            'terlambat' => LibraryLoan::where('status', 'dipinjam')->whereDate('tanggal_jatuh_tempo', '<', now()->toDateString())->count(),
            'dikembalikan' => LibraryLoan::where('status', 'dikembalikan')->count(),
        ];

        return view('perpus.circulation', compact(
            'loans',
            'availableBooks',
            'activeMembers',
            'statusFilter',
            'counts'
        ));
    }

    public function storeLoan(Request $request)
    {
        $request->validate([
            'library_member_id' => 'required|exists:library_members,id',
            'library_book_id' => 'required|exists:library_books,id',
            'tanggal_pinjam' => 'required|date',
            'tanggal_jatuh_tempo' => 'required|date|after_or_equal:tanggal_pinjam',
            'catatan' => 'nullable|string',
        ]);

        $member = LibraryMember::with('user')->findOrFail($request->input('library_member_id'));
        if ($member->status !== 'aktif') {
            return back()->with('error', 'Anggota yang dipilih berstatus nonaktif.');
        }

        $book = LibraryBook::withCount('activeLoans')->findOrFail($request->input('library_book_id'));
        if ($book->stok_tersedia <= 0) {
            return back()->with('error', "Stok buku '{$book->judul}' sedang habis / dipinjam semua.");
        }

        $kode = 'TRX-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));

        LibraryLoan::create([
            'kode_transaksi' => $kode,
            'library_book_id' => $book->id,
            'library_member_id' => $member->id,
            'user_id' => $member->user_id,
            'tanggal_pinjam' => $request->input('tanggal_pinjam'),
            'tanggal_jatuh_tempo' => $request->input('tanggal_jatuh_tempo'),
            'status' => 'dipinjam',
            'catatan' => $request->input('catatan'),
            'petugas_id' => auth()->id(),
        ]);

        return back()->with('success', "Peminjaman '{$book->judul}' oleh '{$member->user?->nama_lengkap}' berhasil dicatat ({$kode}).");
    }

    public function returnLoan(LibraryLoan $loan)
    {
        if ($loan->status === 'dikembalikan') {
            return back()->with('error', 'Buku ini sudah dikembalikan sebelumnya.');
        }

        $loan->update([
            'status' => 'dikembalikan',
            'tanggal_kembali' => now()->toDateString(),
        ]);

        return back()->with('success', "Pengembalian transaksi {$loan->kode_transaksi} berhasil dicatat.");
    }

    public function extendLoan(LibraryLoan $loan)
    {
        if ($loan->status !== 'dipinjam') {
            return back()->with('error', 'Hanya pinjaman aktif yang dapat diperpanjang.');
        }

        $newDue = ($loan->tanggal_jatuh_tempo ?? now())->copy()->addDays(7);
        $loan->update([
            'tanggal_jatuh_tempo' => $newDue->toDateString(),
        ]);

        return back()->with('success', "Jatuh tempo {$loan->kode_transaksi} diperpanjang hingga ".$newDue->format('d M Y').'.');
    }

    // ==================== BUKU TAMU, REKAP PENGUNJUNG & EXPORT PDF ====================

    private function buildReportQueries(Request $request): array
    {
        $startDate = $request->input('tanggal_mulai', now()->startOfMonth()->toDateString());
        $endDate = $request->input('tanggal_selesai', now()->toDateString());
        $tipe = $request->input('tipe');

        $visitsQuery = LibraryVisit::query()
            ->whereDate('visited_at', '>=', $startDate)
            ->whereDate('visited_at', '<=', $endDate);

        if ($tipe) {
            $visitsQuery->where('tipe_pengunjung', $tipe);
        }

        $loansQuery = LibraryLoan::with(['book', 'member.user'])
            ->whereDate('tanggal_pinjam', '>=', $startDate)
            ->whereDate('tanggal_pinjam', '<=', $endDate);

        $ebooksQuery = LibraryEbookRead::with('book')
            ->whereDate('read_at', '>=', $startDate)
            ->whereDate('read_at', '<=', $endDate);

        if ($tipe && in_array($tipe, ['siswa', 'guru'])) {
            $ebooksQuery->where('tipe_pembaca', $tipe);
        }

        return [$startDate, $endDate, $tipe, $visitsQuery, $loansQuery, $ebooksQuery];
    }

    public function visitors(Request $request)
    {
        [$startDate, $endDate, $tipe, $visitsQuery, $loansQuery, $ebooksQuery] = $this->buildReportQueries($request);

        $totalPengunjung = (clone $visitsQuery)->count();
        $totalPeminjam = (clone $loansQuery)->count();
        $totalPembacaEbook = (clone $ebooksQuery)->count();

        $visits = $visitsQuery->orderBy('visited_at', 'desc')->paginate(15, ['*'], 'visits_page')->withQueryString();
        $loans = $loansQuery->orderBy('id', 'desc')->limit(20)->get();
        $ebookReads = $ebooksQuery->orderBy('read_at', 'desc')->limit(20)->get();

        $eligibleUsers = User::where(function ($q) {
            $q->where('role_id', '!=', 3)
                ->orWhere(function ($sq) {
                    $sq->where('role_id', 3)
                        ->where(function ($s1) {
                            $s1->whereNull('status_siswa')->orWhereNotIn('status_siswa', ['alumni', 'mutasi', 'keluar']);
                        })->where(function ($s2) {
                            $s2->whereNull('kelas')->orWhere('kelas', '!=', 'Alumni');
                        });
                });
        })
            ->orderBy('role_id')
            ->orderBy('nama_lengkap')
            ->get();

        return view('perpus.visitors', compact(
            'startDate',
            'endDate',
            'tipe',
            'totalPengunjung',
            'totalPeminjam',
            'totalPembacaEbook',
            'visits',
            'loans',
            'ebookReads',
            'eligibleUsers'
        ));
    }

    public function storeVisitManual(Request $request)
    {
        $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'nama_pengunjung' => 'nullable|string|max:150',
            'tipe_pengunjung' => 'required|in:siswa,guru,tamu',
            'identitas' => 'nullable|string|max:80',
            'keperluan' => 'required|string|max:150',
            'visited_at' => 'nullable|date',
        ]);

        $user = $request->filled('user_id') ? User::find($request->input('user_id')) : null;
        $nama = $user?->nama_lengkap ?: trim((string) $request->input('nama_pengunjung'));

        if ($nama === '') {
            return back()->with('error', 'Pilih siswa/guru atau tuliskan nama pengunjung.');
        }

        $tipe = $user ? ($user->isSiswa() ? 'siswa' : 'guru') : $request->input('tipe_pengunjung');
        $identitas = trim((string) $request->input('identitas'));
        if ($user && $identitas === '') {
            $identitas = ! $user->isSiswa()
                ? ($user->nip ?: $user->username)
                : trim(($user->nis ?: $user->username).' '.($user->kelas ? '('.$user->kelas.')' : ''));
        }

        LibraryVisit::create([
            'user_id' => $user?->id,
            'nama_pengunjung' => $nama,
            'tipe_pengunjung' => $tipe,
            'identitas' => $identitas !== '' ? $identitas : null,
            'keperluan' => trim($request->input('keperluan')),
            'sumber' => 'manual',
            'visited_at' => $request->filled('visited_at') ? $request->input('visited_at') : now(),
        ]);

        return back()->with('success', "Kunjungan '{$nama}' berhasil dicatat ke Buku Tamu.");
    }

    public function destroyVisit(LibraryVisit $visit)
    {
        $visit->delete();

        return back()->with('success', 'Data kunjungan berhasil dihapus.');
    }

    public function scanVisitQr(Request $request)
    {
        $request->validate([
            'qr_code' => 'required|string|max:120',
            'keperluan' => 'nullable|string|max:150',
        ]);

        $raw = trim((string) $request->input('qr_code'));
        $nomor = Str::startsWith($raw, 'WM-MEM:') ? trim(Str::after($raw, 'WM-MEM:')) : $raw;

        $member = LibraryMember::with('user')
            ->where('nomor_anggota', $nomor)
            ->first();

        if (! $member || ! $member->user) {
            return response()->json([
                'ok' => false,
                'message' => "Kartu anggota '{$nomor}' tidak ditemukan dalam sistem.",
            ], 404);
        }

        if ($member->status !== 'aktif') {
            return response()->json([
                'ok' => false,
                'message' => "Keanggotaan {$member->user->nama_lengkap} berstatus nonaktif.",
            ], 422);
        }

        $user = $member->user;
        $tipe = $member->tipe_anggota === 'siswa' ? 'siswa' : 'guru';
        $identitas = $tipe === 'guru'
            ? ($user->nip ?: $user->username)
            : trim(($user->nis ?: $user->username).' '.($user->kelas ? '('.$user->kelas.')' : ''));

        $visit = LibraryVisit::create([
            'user_id' => $user->id,
            'nama_pengunjung' => $user->nama_lengkap,
            'tipe_pengunjung' => $tipe,
            'identitas' => $identitas !== '' ? $identitas : $member->nomor_anggota,
            'keperluan' => trim((string) $request->input('keperluan')) ?: 'Membaca di Tempat',
            'sumber' => 'scan_qr',
            'visited_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Kunjungan {$user->nama_lengkap} ({$member->nomor_anggota}) berhasil dicatat!",
            'visit' => [
                'nama' => $visit->nama_pengunjung,
                'tipe' => ucfirst($visit->tipe_pengunjung),
                'identitas' => $visit->identitas,
                'waktu' => $visit->visited_at->format('d/m/Y H:i'),
            ],
        ]);
    }

    public function exportPdfReport(Request $request)
    {
        [$startDate, $endDate, $tipe, $visitsQuery, $loansQuery, $ebooksQuery] = $this->buildReportQueries($request);

        $visits = $visitsQuery->orderBy('visited_at', 'desc')->get();
        $loans = $loansQuery->orderBy('tanggal_pinjam', 'desc')->get();
        $ebookReads = $ebooksQuery->orderBy('read_at', 'desc')->get();

        $periodeLabel = date('d M Y', strtotime($startDate)).' s/d '.date('d M Y', strtotime($endDate));
        $jenis = $request->input('jenis', 'semua');

        return PdfService::exportLaporanPerpustakaan($visits, $loans, $ebookReads, $periodeLabel, $jenis);
    }
}
