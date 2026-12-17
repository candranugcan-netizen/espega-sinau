<?php

namespace App\Http\Controllers\Admin;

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
        $query = LayananGuru::with(['guru', 'petugas']);

        if ($request->filled('jenis')) {
            $query->where('jenis_layanan', $request->input('jenis'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where(function ($sq) use ($q) {
                $sq->where('nomor_layanan', 'LIKE', "%{$q}%")
                    ->orWhere('judul', 'LIKE', "%{$q}%")
                    ->orWhere('perihal_surat', 'LIKE', "%{$q}%")
                    ->orWhereHas('guru', fn ($gq) => $gq->where('nama_lengkap', 'LIKE', "%{$q}%"));
            });
        }

        $layanans = $query
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'diproses' THEN 1 ELSE 2 END ASC")
            ->orderBy('id', 'desc')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'total' => LayananGuru::count(),
            'pending' => LayananGuru::where('status', 'pending')->count(),
            'diproses' => LayananGuru::where('status', 'diproses')->count(),
            'selesai' => LayananGuru::where('status', 'selesai')->count(),
        ];

        return view('tu.layanan.index', compact('layanans', 'stats'));
    }

    public function update(Request $request, LayananGuru $layanan)
    {
        $request->validate([
            'status' => 'required|in:pending,diproses,selesai,ditolak',
            'tanggapan_tu' => 'nullable|string',
            'file_balasan' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp,zip|max:20480',
        ]);

        $data = [
            'status' => $request->input('status'),
            'tanggapan_tu' => $request->input('tanggapan_tu'),
            'petugas_id' => Auth::id(),
            'tanggal_tanggapan' => now(),
        ];

        if ($request->hasFile('file_balasan')) {
            if ($layanan->file_balasan && File::exists(storage_path('app/'.$layanan->file_balasan))) {
                File::delete(storage_path('app/'.$layanan->file_balasan));
            }

            $file = $request->file('file_balasan');
            $dir = storage_path('app/layanan_guru/balasan');
            if (! File::isDirectory($dir)) {
                File::makeDirectory($dir, 0755, true);
            }
            $originalName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
            $storedName = 'balasan_'.time().'_'.Str::random(8).'.'.$ext;
            $file->move($dir, $storedName);

            $data['file_balasan'] = 'layanan_guru/balasan/'.$storedName;
            $data['nama_file_balasan'] = $originalName;
        }

        $layanan->update($data);

        return back()->with('success', "Layanan {$layanan->nomor_layanan} berhasil diperbarui.");
    }

    public function downloadLampiran(LayananGuru $layanan)
    {
        $path = $layanan->file_lampiran ? storage_path('app/'.$layanan->file_lampiran) : null;
        if (! $path || ! File::exists($path)) {
            return back()->with('error', 'File lampiran dari guru tidak ditemukan.');
        }

        return response()->download($path, $layanan->nama_file_lampiran ?: basename($path));
    }

    public function downloadBalasan(LayananGuru $layanan)
    {
        $path = $layanan->file_balasan ? storage_path('app/'.$layanan->file_balasan) : null;
        if (! $path || ! File::exists($path)) {
            return back()->with('error', 'File balasan TU tidak ditemukan.');
        }

        return response()->download($path, $layanan->nama_file_balasan ?: basename($path));
    }

    public function destroy(LayananGuru $layanan)
    {
        foreach ([$layanan->file_lampiran, $layanan->file_balasan] as $relPath) {
            if ($relPath && File::exists(storage_path('app/'.$relPath))) {
                File::delete(storage_path('app/'.$relPath));
            }
        }

        $layanan->delete();

        return back()->with('success', 'Data layanan guru berhasil dihapus.');
    }
}
