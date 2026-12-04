<?php

namespace App\Http\Controllers;

use App\Models\LibraryBook;
use App\Models\LibraryEbookRead;
use App\Models\LibraryMember;
use App\Models\LibraryVisit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PerpustakaanPublicController extends Controller
{
    private function getCurrentReader(): ?User
    {
        if (Auth::check()) {
            return Auth::user();
        }

        $readerId = session('perpus_reader_id');
        if (! $readerId) {
            return null;
        }

        return User::where('id', $readerId)
            ->whereIn('role_id', [2, 3])
            ->first();
    }

    /**
     * Halaman Utama Perpustakaan Widya Mandala (Rak Buku & OPAC)
     */
    public function index(Request $request)
    {
        $query = LibraryBook::withCount('activeLoans');

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where(function ($sq) use ($q) {
                $sq->where('judul', 'LIKE', "%$q%")
                    ->orWhere('pengarang', 'LIKE', "%$q%")
                    ->orWhere('penerbit', 'LIKE', "%$q%")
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

        if ($request->input('filter') === 'digital') {
            $query->where(function ($sq) {
                $sq->whereNotNull('file_pdf')->where('file_pdf', '!=', '')
                    ->orWhere(function ($sq2) {
                        $sq2->whereNotNull('konten_online')->where('konten_online', '!=', '');
                    });
            });
        }

        $books = $query->orderBy('rak')->orderBy('judul')->get();

        if ($request->input('filter') === 'tersedia') {
            $books = $books->filter(fn ($b) => $b->stok_tersedia > 0)->values();
        }

        $shelves = $books->groupBy(fn ($b) => $b->rak ?: 'Rak Utama');

        $kategoris = LibraryBook::select('kategori')->distinct()->whereNotNull('kategori')->where('kategori', '!=', '')->orderBy('kategori')->pluck('kategori');
        $raks = LibraryBook::select('rak')->distinct()->whereNotNull('rak')->where('rak', '!=', '')->orderBy('rak')->pluck('rak');

        $stats = [
            'total_judul' => LibraryBook::count(),
            'total_eksemplar' => (int) LibraryBook::sum('stok'),
            'total_digital' => LibraryBook::where(function ($q) {
                $q->whereNotNull('file_pdf')->where('file_pdf', '!=', '')
                    ->orWhere(function ($q2) {
                        $q2->whereNotNull('konten_online')->where('konten_online', '!=', '');
                    });
            })->count(),
            'total_anggota' => LibraryMember::where('status', 'aktif')->count(),
        ];

        $reader = $this->getCurrentReader();

        return view('perpustakaan.index', compact(
            'books',
            'shelves',
            'kategoris',
            'raks',
            'stats',
            'reader'
        ));
    }

    /**
     * Login Cepat Pembaca (Siswa dengan NIS / Guru dengan Nama Depan) untuk Baca Online
     */
    public function loginReader(Request $request)
    {
        $request->validate([
            'identitas' => 'required|string|max:80',
        ], [
            'identitas.required' => 'Masukkan NIS (Siswa) atau Nama Depan (Guru).',
        ]);

        $identitas = trim($request->input('identitas'));

        // 1. Cari Siswa aktif
        $reader = User::where('role_id', 3)
            ->where(function ($q) use ($identitas) {
                $q->where('nis', $identitas)
                    ->orWhere('username', $identitas);
            })
            ->where(function ($q) {
                $q->whereNull('status_siswa')
                    ->orWhereNotIn('status_siswa', ['alumni', 'mutasi', 'keluar']);
            })
            ->where(function ($q) {
                $q->whereNull('kelas')
                    ->orWhere('kelas', '!=', 'Alumni');
            })
            ->first();

        // 2. Cari Guru (username / nama depan)
        if (! $reader) {
            $inputLower = mb_strtolower($identitas);
            $reader = User::where('role_id', 2)
                ->whereRaw('LOWER(username) = ?', [$inputLower])
                ->first();

            if (! $reader) {
                $reader = User::where('role_id', 2)->get()->first(function ($g) use ($inputLower) {
                    $firstName = mb_strtolower(explode(' ', trim((string) $g->nama_lengkap))[0] ?? '');

                    return $firstName !== '' && $firstName === $inputLower;
                });
            }
        }

        if (! $reader) {
            return back()->with('error', 'NIS siswa atau nama depan guru tidak ditemukan dalam data sekolah.');
        }

        session(['perpus_reader_id' => $reader->id]);

        if ($request->filled('redirect_book_id')) {
            return redirect()->route('perpus.read', $request->input('redirect_book_id'))
                ->with('success', 'Selamat membaca, '.$reader->nama_lengkap.'!');
        }

        return redirect()->route('perpus.landing')
            ->with('success', 'Berhasil masuk sebagai pembaca: '.$reader->nama_lengkap);
    }

    /**
     * Keluar dari sesi pembaca cepat
     */
    public function logoutReader()
    {
        session()->forget('perpus_reader_id');

        return redirect()->route('perpus.landing')->with('success', 'Anda telah keluar dari sesi pembaca perpustakaan.');
    }

    /**
     * Simpan Buku Tamu Pengunjung dari Landing Perpustakaan
     */
    public function storeGuestbook(Request $request)
    {
        $request->validate([
            'tipe_pengunjung' => 'required|in:siswa,guru,tamu',
            'identitas' => 'nullable|string|max:80',
            'nama_pengunjung' => 'nullable|string|max:150',
            'keperluan' => 'required|string|max:150',
        ]);

        $tipe = $request->input('tipe_pengunjung');
        $identitasInput = trim((string) $request->input('identitas'));
        $namaInput = trim((string) $request->input('nama_pengunjung'));

        $matchedUser = null;
        if ($identitasInput !== '' && $tipe === 'siswa') {
            $matchedUser = User::where('role_id', 3)
                ->where(function ($q) use ($identitasInput) {
                    $q->where('nis', $identitasInput)
                        ->orWhere('username', $identitasInput);
                })
                ->first();
        } elseif ($identitasInput !== '' && $tipe === 'guru') {
            $inputLower = mb_strtolower($identitasInput);
            $matchedUser = User::where('role_id', 2)
                ->whereRaw('LOWER(username) = ?', [$inputLower])
                ->first();

            if (! $matchedUser) {
                $matchedUser = User::where('role_id', 2)->get()->first(function ($g) use ($inputLower) {
                    $firstName = mb_strtolower(explode(' ', trim((string) $g->nama_lengkap))[0] ?? '');

                    return $firstName !== '' && $firstName === $inputLower;
                });
            }
        }

        $namaFinal = $matchedUser?->nama_lengkap ?: $namaInput;
        if ($namaFinal === '') {
            return back()->with('error', 'Nama pengunjung wajib diisi (atau masukkan NIS / Nama Depan yang terdaftar).');
        }

        $identitasFinal = $identitasInput;
        if ($matchedUser) {
            $identitasFinal = $matchedUser->isGuru()
                ? ($matchedUser->nip ?: $matchedUser->username)
                : trim(($matchedUser->nis ?: $matchedUser->username).' '.($matchedUser->kelas ? '('.$matchedUser->kelas.')' : ''));
        }

        LibraryVisit::create([
            'user_id' => $matchedUser?->id,
            'nama_pengunjung' => $namaFinal,
            'tipe_pengunjung' => $tipe,
            'identitas' => $identitasFinal !== '' ? $identitasFinal : null,
            'keperluan' => trim($request->input('keperluan')),
            'sumber' => 'mandiri',
            'visited_at' => now(),
        ]);

        return back()->with('success', "Terima kasih {$namaFinal}, kunjungan Anda telah tercatat di Buku Tamu Widya Mandala!");
    }

    /**
     * Halaman Baca Online (Wajib masuk sebagai Siswa atau Guru)
     */
    public function readBook(LibraryBook $book)
    {
        $reader = $this->getCurrentReader();
        if (! $reader) {
            return redirect()->route('perpus.landing', ['login' => 1, 'book' => $book->id])
                ->with('error', 'Silakan masuk terlebih dahulu sebagai Siswa (NIS) atau Guru (Nama Depan) untuk membaca buku secara online.');
        }

        if (! $book->has_digital) {
            return redirect()->route('perpus.landing')
                ->with('error', 'Buku ini belum memiliki versi digital / e-book untuk dibaca online. Silakan pinjam versi fisiknya di Perpustakaan Widya Mandala.');
        }

        $book->increment('dibaca');

        LibraryEbookRead::create([
            'library_book_id' => $book->id,
            'user_id' => $reader->id,
            'nama_pembaca' => $reader->nama_lengkap,
            'tipe_pembaca' => $reader->isGuru() ? 'guru' : ($reader->isSiswa() ? 'siswa' : 'staff'),
            'identitas' => $reader->isGuru()
                ? ($reader->nip ?: $reader->username)
                : trim(($reader->nis ?: $reader->username).' '.($reader->kelas ? '('.$reader->kelas.')' : '')),
            'read_at' => now(),
        ]);

        return view('perpustakaan.read', compact('book', 'reader'));
    }
}
