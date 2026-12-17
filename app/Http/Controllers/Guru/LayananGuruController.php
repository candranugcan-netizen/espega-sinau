<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\LayananGuru;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class LayananGuruController extends Controller
{
    public function index(Request $request)
    {
        $userId = Auth::id();

        $query = LayananGuru::with('petugas')
            ->where('user_id', $userId);

        if ($request->filled('jenis')) {
            $query->where('jenis_layanan', $request->input('jenis'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $layanans = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        $stats = [
            'total' => LayananGuru::where('user_id', $userId)->count(),
            'pending' => LayananGuru::where('user_id', $userId)->where('status', 'pending')->count(),
            'diproses' => LayananGuru::where('user_id', $userId)->where('status', 'diproses')->count(),
            'selesai' => LayananGuru::where('user_id', $userId)->where('status', 'selesai')->count(),
        ];

        return view('guru.layanan.index', compact('layanans', 'stats'));
    }

    public function store(Request $request)
    {
        $jenis = $request->input('jenis_layanan');

        $rules = [
            'jenis_layanan' => 'required|in:cetak,surat,informasi',
            'judul' => 'required|string|max:180',
            'deskripsi' => 'nullable|string',
        ];

        if ($jenis === 'cetak') {
            $rules['file_lampiran'] = 'required|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp|max:20480';
            $rules['jumlah_cetak'] = 'nullable|integer|min:1|max:5000';
        } elseif ($jenis === 'surat') {
            $rules['perihal_surat'] = 'required|string|max:180';
            $rules['waktu_surat'] = 'nullable|string|max:120';
            $rules['tempat_surat'] = 'nullable|string|max:180';
            $rules['file_lampiran'] = 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png,webp|max:20480';
        } else {
            $rules['deskripsi'] = 'required|string';
            $rules['file_lampiran'] = 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp|max:20480';
        }

        $request->validate($rules, [
            'file_lampiran.required' => 'Untuk layanan cetak dokumen, unggah dokumen atau gambar terlebih dahulu.',
            'perihal_surat.required' => 'Hal / perihal surat wajib diisi.',
            'deskripsi.required' => 'Deskripsi keperluan layanan informasi wajib diisi.',
        ]);

        $filePath = null;
        $fileOriginalName = null;

        if ($request->hasFile('file_lampiran')) {
            $file = $request->file('file_lampiran');
            $dir = storage_path('app/layanan_guru/lampiran');
            if (! File::isDirectory($dir)) {
                File::makeDirectory($dir, 0755, true);
            }
            $fileOriginalName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
            $storedName = 'lampiran_'.time().'_'.Str::random(8).'.'.$ext;
            $file->move($dir, $storedName);
            $filePath = 'layanan_guru/lampiran/'.$storedName;
        }

        $nomor = 'LG-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));

        LayananGuru::create([
            'nomor_layanan' => $nomor,
            'user_id' => Auth::id(),
            'jenis_layanan' => $jenis,
            'judul' => trim($request->input('judul')),
            'deskripsi' => $request->input('deskripsi'),
            'file_lampiran' => $filePath,
            'nama_file_lampiran' => $fileOriginalName,
            'jumlah_cetak' => $jenis === 'cetak' ? ($request->input('jumlah_cetak') ?: 1) : null,
            'perihal_surat' => $jenis === 'surat' ? trim((string) $request->input('perihal_surat')) : null,
            'waktu_surat' => $jenis === 'surat' ? trim((string) $request->input('waktu_surat')) : null,
            'tempat_surat' => $jenis === 'surat' ? trim((string) $request->input('tempat_surat')) : null,
            'status' => 'pending',
        ]);

        return back()->with('success', "Permintaan layanan ({$nomor}) berhasil dikirim ke Tata Usaha.");
    }

    public function downloadLampiran(LayananGuru $layanan)
    {
        if ((int) $layanan->user_id !== (int) Auth::id()) {
            abort(403);
        }

        $path = $layanan->file_lampiran ? storage_path('app/'.$layanan->file_lampiran) : null;
        if (! $path || ! File::exists($path)) {
            return back()->with('error', 'File lampiran tidak ditemukan.');
        }

        return response()->download($path, $layanan->nama_file_lampiran ?: basename($path));
    }

    public function downloadBalasan(LayananGuru $layanan)
    {
        if ((int) $layanan->user_id !== (int) Auth::id()) {
            abort(403);
        }

        $path = $layanan->file_balasan ? storage_path('app/'.$layanan->file_balasan) : null;
        if (! $path || ! File::exists($path)) {
            return back()->with('error', 'Dokumen dari Tata Usaha belum tersedia atau tidak ditemukan.');
        }

        return response()->download($path, $layanan->nama_file_balasan ?: basename($path));
    }

    public function destroy(LayananGuru $layanan)
    {
        if ((int) $layanan->user_id !== (int) Auth::id()) {
            abort(403);
        }

        if ($layanan->status !== 'pending') {
            return back()->with('error', 'Permintaan yang sudah diproses tidak dapat dibatalkan.');
        }

        foreach ([$layanan->file_lampiran, $layanan->file_balasan] as $relPath) {
            if ($relPath && File::exists(storage_path('app/'.$relPath))) {
                File::delete(storage_path('app/'.$relPath));
            }
        }

        $layanan->delete();

        return back()->with('success', 'Permintaan layanan berhasil dibatalkan dan dihapus.');
    }
}
