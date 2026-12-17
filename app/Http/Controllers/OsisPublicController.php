<?php

namespace App\Http\Controllers;

use App\Models\OsisCandidate;
use App\Models\OsisElection;
use App\Models\OsisVote;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OsisPublicController extends Controller
{
    private function getCurrentElection(): ?OsisElection
    {
        return OsisElection::with(['academicYear', 'candidates' => function ($q) {
            $q->withCount('votes')->orderBy('nomor_urut');
        }])
            ->where('is_active', true)
            ->first()
            ?? OsisElection::with(['academicYear', 'candidates' => function ($q) {
                $q->withCount('votes')->orderBy('nomor_urut');
            }])
                ->orderBy('id', 'desc')
                ->first();
    }

    private function getActiveVoter(): ?User
    {
        $voterId = session('osis_voter_id');
        if (! $voterId) {
            return null;
        }

        return User::with('role')->find($voterId);
    }

    private function totalEligibleVotersCount(): int
    {
        $siswaCount = User::where('role_id', 3)
            ->where(function ($q) {
                $q->whereNull('status_siswa')
                    ->orWhereNotIn('status_siswa', ['alumni', 'mutasi', 'keluar']);
            })
            ->where(function ($q) {
                $q->whereNull('kelas')
                    ->orWhere('kelas', '!=', 'Alumni');
            })
            ->count();

        $staffCount = User::where('role_id', '!=', 3)->count();

        return $siswaCount + $staffCount;
    }

    /**
     * Halaman Landing Pemilihan OSIS
     */
    public function landing()
    {
        $election = $this->getCurrentElection();
        $candidates = $election ? $election->candidates : collect();
        $totalDpt = $this->totalEligibleVotersCount();
        $totalSuara = $election ? $election->votes()->count() : 0;
        $partisipasi = $totalDpt > 0 ? round(($totalSuara / $totalDpt) * 100, 1) : 0;
        $voter = $this->getActiveVoter();

        return view('osis.landing', compact(
            'election',
            'candidates',
            'totalDpt',
            'totalSuara',
            'partisipasi',
            'voter'
        ));
    }

    /**
     * Halaman Login Khusus Pemilihan OSIS (Menggunakan NIS Saja)
     */
    public function showLogin()
    {
        if ($this->getActiveVoter()) {
            return redirect()->route('osis.vote');
        }

        $election = $this->getCurrentElection();

        return view('osis.login', compact('election'));
    }

    /**
     * Proses Login Siswa (NIS) atau Guru (Nama Depan / Username)
     */
    public function login(Request $request)
    {
        $request->validate([
            'identitas' => 'required_without:nis|nullable|string|max:80',
            'nis' => 'nullable|string|max:80',
        ], [
            'identitas.required_without' => 'NIS (Siswa) atau Nama Depan (Guru) wajib diisi.',
        ]);

        $identitas = trim((string) ($request->input('identitas') ?? $request->input('nis')));
        if ($identitas === '') {
            return back()->withInput()->with('error', 'NIS (Siswa) atau Nama Depan (Guru) wajib diisi.');
        }

        // 1. Cari siswa aktif berdasarkan NIS atau username
        $voter = User::where('role_id', 3)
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

        // 2. Jika bukan siswa, cari guru/pegawai (role selain siswa) berdasarkan username atau kata pertama nama_lengkap
        if (! $voter) {
            $inputLower = mb_strtolower($identitas);
            $voter = User::where('role_id', '!=', 3)
                ->whereRaw('LOWER(username) = ?', [$inputLower])
                ->first();

            if (! $voter) {
                $voter = User::where('role_id', '!=', 3)->get()->first(function ($g) use ($inputLower) {
                    $firstName = mb_strtolower(explode(' ', trim((string) $g->nama_lengkap))[0] ?? '');

                    return $firstName !== '' && $firstName === $inputLower;
                });
            }
        }

        if (! $voter) {
            return back()
                ->withInput()
                ->with('error', 'NIS siswa atau nama depan guru tidak ditemukan dalam sistem.');
        }

        session(['osis_voter_id' => $voter->id]);

        return redirect()->route('osis.vote')->with('success', 'Selamat datang di Bilik Suara, '.$voter->nama_lengkap.'!');
    }

    /**
     * Halaman Bilik Suara Pemilihan OSIS
     */
    public function votePage()
    {
        $voter = $this->getActiveVoter();
        if (! $voter) {
            return redirect()->route('osis.login')->with('error', 'Silakan masuk menggunakan NIS terlebih dahulu untuk mengakses bilik suara.');
        }

        $election = $this->getCurrentElection();
        $candidates = $election ? $election->candidates : collect();

        $existingVote = null;
        if ($election) {
            $existingVote = OsisVote::where('osis_election_id', $election->id)
                ->where('user_id', $voter->id)
                ->with('candidate')
                ->first();
        }

        return view('osis.vote', compact(
            'voter',
            'election',
            'candidates',
            'existingVote'
        ));
    }

    /**
     * Simpan Pilihan Suara Siswa
     */
    public function submitVote(Request $request)
    {
        $voter = $this->getActiveVoter();
        if (! $voter) {
            return redirect()->route('osis.login')->with('error', 'Sesi bilik suara berakhir. Silakan masukkan NIS Anda kembali.');
        }

        $request->validate([
            'osis_candidate_id' => 'required|integer',
        ]);

        $election = $this->getCurrentElection();
        if (! $election) {
            return back()->with('error', 'Belum ada periode pemilihan OSIS yang aktif saat ini.');
        }

        if (! $election->isOpenForVoting()) {
            return back()->with('error', 'Pemungutan suara saat ini sedang tidak dibuka (status: '.$election->status_label.').');
        }

        $candidate = OsisCandidate::where('id', $request->input('osis_candidate_id'))
            ->where('osis_election_id', $election->id)
            ->first();

        if (! $candidate) {
            return back()->with('error', 'Pasangan calon yang dipilih tidak valid untuk pemilihan ini.');
        }

        $saved = DB::transaction(function () use ($election, $candidate, $voter) {
            $already = OsisVote::where('osis_election_id', $election->id)
                ->where('user_id', $voter->id)
                ->lockForUpdate()
                ->exists();

            if ($already) {
                return false;
            }

            $roleLabel = match (true) {
                $voter->isKepalaSekolah() => 'Kepala Sekolah',
                $voter->isTataUsaha() => 'Tata Usaha',
                $voter->isPerpustakaan() => 'Perpustakaan',
                $voter->isAdmin() => 'Administrator',
                $voter->isGuru() => 'Guru',
                default => ucwords(str_replace('_', ' ', (string) ($voter->role?->nama_role ?? 'Pegawai'))),
            };

            OsisVote::create([
                'osis_election_id' => $election->id,
                'osis_candidate_id' => $candidate->id,
                'user_id' => $voter->id,
                'nis_pemilih' => $voter->isSiswa() ? ($voter->nis ?: $voter->username) : ($voter->nip ?: $voter->username),
                'kelas_pemilih' => $voter->isSiswa() ? $voter->kelas : $roleLabel,
                'voted_at' => now(),
            ]);

            return true;
        });

        if (! $saved) {
            return redirect()->route('osis.vote')->with('error', 'Anda sudah menggunakan hak suara pada pemilihan ini.');
        }

        session()->forget('osis_voter_id');

        return redirect()->route('osis.login')->with('success', 'Terima kasih! Suara Anda untuk Paslon Nomor Urut '.$candidate->nomor_urut.' telah berhasil dicatat.');
    }

    /**
     * Keluar dari Bilik Suara OSIS
     */
    public function logout()
    {
        session()->forget('osis_voter_id');

        return redirect()->route('osis.login')->with('success', 'Anda telah keluar dari Bilik Suara Pemilihan OSIS.');
    }
}
