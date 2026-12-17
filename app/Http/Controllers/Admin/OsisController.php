<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\OsisCandidate;
use App\Models\OsisElection;
use App\Models\OsisVote;
use App\Models\User;
use App\Services\ImageOptimizerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class OsisController extends Controller
{
    public function index(Request $request)
    {
        $elections = OsisElection::with('academicYear')
            ->withCount(['candidates', 'votes'])
            ->orderBy('is_active', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $selectedElection = null;
        if ($request->filled('election_id')) {
            $selectedElection = OsisElection::with(['academicYear', 'candidates' => function ($q) {
                $q->withCount('votes')->orderBy('nomor_urut');
            }])->find($request->input('election_id'));
        }

        if (! $selectedElection) {
            $selectedElection = OsisElection::with(['academicYear', 'candidates' => function ($q) {
                $q->withCount('votes')->orderBy('nomor_urut');
            }])->where('is_active', true)->first()
                ?? OsisElection::with(['academicYear', 'candidates' => function ($q) {
                    $q->withCount('votes')->orderBy('nomor_urut');
                }])->orderBy('id', 'desc')->first();
        }

        $academicYears = AcademicYear::orderBy('nama', 'desc')->get();

        $siswaDpt = User::where('role_id', 3)
            ->where(function ($q) {
                $q->whereNull('status_siswa')
                    ->orWhereNotIn('status_siswa', ['alumni', 'mutasi', 'keluar']);
            })
            ->where(function ($q) {
                $q->whereNull('kelas')
                    ->orWhere('kelas', '!=', 'Alumni');
            })
            ->count();

        $staffDpt = User::where('role_id', '!=', 3)->count();
        $totalDpt = $siswaDpt + $staffDpt;

        $totalSuara = $selectedElection ? $selectedElection->votes()->count() : 0;
        $belumMemilih = max(0, $totalDpt - $totalSuara);
        $partisipasi = $totalDpt > 0 ? round(($totalSuara / $totalDpt) * 100, 1) : 0;

        $recentVoters = $selectedElection
            ? OsisVote::with(['voter', 'candidate'])
                ->where('osis_election_id', $selectedElection->id)
                ->orderBy('voted_at', 'desc')
                ->paginate(15)
                ->withQueryString()
            : collect();

        return view('admin.osis.index', compact(
            'elections',
            'selectedElection',
            'academicYears',
            'totalDpt',
            'totalSuara',
            'belumMemilih',
            'partisipasi',
            'recentVoters'
        ));
    }

    public function storeElection(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:200',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'deskripsi' => 'nullable|string',
            'status' => 'required|in:draft,berlangsung,selesai',
            'waktu_mulai' => 'nullable|date',
            'waktu_selesai' => 'nullable|date',
        ]);

        $isActive = $request->boolean('is_active') || OsisElection::count() === 0;
        if ($isActive) {
            OsisElection::query()->update(['is_active' => false]);
        }

        $activeYear = AcademicYear::getActive();

        $election = OsisElection::create([
            'academic_year_id' => $request->input('academic_year_id') ?: $activeYear?->id,
            'judul' => trim($request->input('judul')),
            'deskripsi' => $request->input('deskripsi'),
            'status' => $request->input('status'),
            'is_active' => $isActive,
            'tampilkan_hasil' => $request->boolean('tampilkan_hasil'),
            'waktu_mulai' => $request->input('waktu_mulai') ?: null,
            'waktu_selesai' => $request->input('waktu_selesai') ?: null,
        ]);

        return redirect()->route('admin.osis.index', ['election_id' => $election->id])
            ->with('success', "Periode pemilihan '{$election->judul}' berhasil dibuat.");
    }

    public function updateElection(Request $request, OsisElection $election)
    {
        $request->validate([
            'judul' => 'required|string|max:200',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'deskripsi' => 'nullable|string',
            'status' => 'required|in:draft,berlangsung,selesai',
            'waktu_mulai' => 'nullable|date',
            'waktu_selesai' => 'nullable|date',
        ]);

        $isActive = $request->boolean('is_active');
        if ($isActive) {
            OsisElection::where('id', '!=', $election->id)->update(['is_active' => false]);
        }

        $election->update([
            'academic_year_id' => $request->input('academic_year_id'),
            'judul' => trim($request->input('judul')),
            'deskripsi' => $request->input('deskripsi'),
            'status' => $request->input('status'),
            'is_active' => $isActive,
            'tampilkan_hasil' => $request->boolean('tampilkan_hasil'),
            'waktu_mulai' => $request->input('waktu_mulai') ?: null,
            'waktu_selesai' => $request->input('waktu_selesai') ?: null,
        ]);

        return redirect()->route('admin.osis.index', ['election_id' => $election->id])
            ->with('success', "Pengaturan pemilihan '{$election->judul}' berhasil diperbarui.");
    }

    public function setActiveElection(OsisElection $election)
    {
        OsisElection::query()->update(['is_active' => false]);
        $election->update(['is_active' => true]);

        return redirect()->route('admin.osis.index', ['election_id' => $election->id])
            ->with('success', "'{$election->judul}' sekarang menjadi Pemilihan OSIS Aktif.");
    }

    public function destroyElection(OsisElection $election)
    {
        foreach ($election->candidates as $cand) {
            if ($cand->foto && File::exists(public_path($cand->foto))) {
                File::delete(public_path($cand->foto));
            }
        }

        OsisVote::where('osis_election_id', $election->id)->delete();
        OsisCandidate::where('osis_election_id', $election->id)->delete();
        $judul = $election->judul;
        $election->delete();

        return redirect()->route('admin.osis.index')
            ->with('success', "Periode pemilihan '{$judul}' beserta kandidat dan suaranya berhasil dihapus.");
    }

    public function resetVotes(OsisElection $election)
    {
        $deleted = OsisVote::where('osis_election_id', $election->id)->delete();

        return redirect()->route('admin.osis.index', ['election_id' => $election->id])
            ->with('success', "Sebanyak {$deleted} data suara pada '{$election->judul}' berhasil di-reset.");
    }

    public function storeCandidate(Request $request)
    {
        $request->validate([
            'osis_election_id' => 'required|exists:osis_elections,id',
            'nomor_urut' => 'required|integer|min:1|max:99',
            'nama_ketua' => 'required|string|max:120',
            'kelas_ketua' => 'nullable|string|max:50',
            'nama_wakil' => 'nullable|string|max:120',
            'kelas_wakil' => 'nullable|string|max:50',
            'slogan' => 'nullable|string|max:200',
            'visi' => 'nullable|string',
            'misi' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $dest = public_path('uploads/osis');
            $filename = ImageOptimizerService::uploadAndConvertToWebp($request->file('foto'), $dest, 1200, 82, 'paslon_');
            $fotoPath = 'uploads/osis/'.$filename;
        }

        $candidate = OsisCandidate::create([
            'osis_election_id' => $request->input('osis_election_id'),
            'nomor_urut' => $request->input('nomor_urut'),
            'nama_ketua' => trim($request->input('nama_ketua')),
            'kelas_ketua' => $request->input('kelas_ketua'),
            'nama_wakil' => $request->input('nama_wakil') ? trim($request->input('nama_wakil')) : null,
            'kelas_wakil' => $request->input('kelas_wakil'),
            'foto' => $fotoPath,
            'slogan' => $request->input('slogan'),
            'visi' => $request->input('visi'),
            'misi' => $request->input('misi'),
        ]);

        return redirect()->route('admin.osis.index', ['election_id' => $candidate->osis_election_id])
            ->with('success', "Paslon Nomor Urut {$candidate->nomor_urut} ({$candidate->display_name}) berhasil ditambahkan.");
    }

    public function updateCandidate(Request $request, OsisCandidate $candidate)
    {
        $request->validate([
            'nomor_urut' => 'required|integer|min:1|max:99',
            'nama_ketua' => 'required|string|max:120',
            'kelas_ketua' => 'nullable|string|max:50',
            'nama_wakil' => 'nullable|string|max:120',
            'kelas_wakil' => 'nullable|string|max:50',
            'slogan' => 'nullable|string|max:200',
            'visi' => 'nullable|string',
            'misi' => 'nullable|string',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
        ]);

        $fotoPath = $candidate->foto;
        if ($request->hasFile('foto')) {
            if ($candidate->foto && File::exists(public_path($candidate->foto))) {
                File::delete(public_path($candidate->foto));
            }
            $dest = public_path('uploads/osis');
            $filename = ImageOptimizerService::uploadAndConvertToWebp($request->file('foto'), $dest, 1200, 82, 'paslon_');
            $fotoPath = 'uploads/osis/'.$filename;
        }

        $candidate->update([
            'nomor_urut' => $request->input('nomor_urut'),
            'nama_ketua' => trim($request->input('nama_ketua')),
            'kelas_ketua' => $request->input('kelas_ketua'),
            'nama_wakil' => $request->input('nama_wakil') ? trim($request->input('nama_wakil')) : null,
            'kelas_wakil' => $request->input('kelas_wakil'),
            'foto' => $fotoPath,
            'slogan' => $request->input('slogan'),
            'visi' => $request->input('visi'),
            'misi' => $request->input('misi'),
        ]);

        return redirect()->route('admin.osis.index', ['election_id' => $candidate->osis_election_id])
            ->with('success', "Data Paslon Nomor Urut {$candidate->nomor_urut} berhasil diperbarui.");
    }

    public function destroyCandidate(OsisCandidate $candidate)
    {
        $electionId = $candidate->osis_election_id;
        if ($candidate->foto && File::exists(public_path($candidate->foto))) {
            File::delete(public_path($candidate->foto));
        }

        OsisVote::where('osis_candidate_id', $candidate->id)->delete();
        $candidate->delete();

        return redirect()->route('admin.osis.index', ['election_id' => $electionId])
            ->with('success', 'Pasangan calon berhasil dihapus.');
    }
}
