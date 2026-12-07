@extends('layouts.admin')

@section('title', 'Backup & Restore')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Backup & Restore Sistem</h1>
            <p class="text-sm text-slate-500 mt-1">Cadangkan seluruh basis data SQL dan aset publik dalam satu arsip ZIP sekali unduh, atau pulihkan sistem dari file cadangan.</p>
        </div>
    </div>

    <!-- Flash Messages -->
    @if (session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-start gap-3">
            <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5"></i>
            <div class="text-sm font-medium">{{ session('success') }}</div>
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-start gap-3">
            <i class="fa-solid fa-circle-exclamation text-rose-600 mt-0.5"></i>
            <div class="text-sm font-medium">{{ session('error') }}</div>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-start gap-3">
            <i class="fa-solid fa-triangle-exclamation text-rose-600 mt-0.5"></i>
            <div class="text-sm">
                <p class="font-semibold mb-1">Gagal memproses permintaan:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <!-- Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tabel Database</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1">{{ $tableCount }}</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center">
                    <i class="fa-solid fa-table text-lg"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">File Aset Publik</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($assetStats['files']) }}</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center">
                    <i class="fa-solid fa-images text-lg"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Ukuran Aset</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($assetStats['size_mb'], 2) }} MB</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="fa-solid fa-hard-drive text-lg"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Batas Upload PHP</p>
                    <p class="text-lg font-bold text-slate-900 mt-1">{{ $maxUpload }} <span class="text-xs font-normal text-slate-500">(POST: {{ $maxPost }})</span></p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center">
                    <i class="fa-solid fa-sliders text-lg"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Panels -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Panel Backup -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
            <div class="px-6 py-5 border-b border-slate-100 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-cloud-arrow-down"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Buat & Unduh Backup</h2>
                    <p class="text-xs text-slate-500">Arsip otomatis dihapus dari server setelah diunduh</p>
                </div>
            </div>

            <div class="p-6 space-y-4 flex-1 flex flex-col justify-between">
                <div class="space-y-3 text-sm text-slate-600">
                    <p>Proses ini akan membuat satu file arsip <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 font-mono text-xs">.zip</code> yang berisi:</p>
                    <ul class="space-y-2">
                        <li class="flex items-start gap-2.5">
                            <i class="fa-solid fa-check text-emerald-600 mt-1"></i>
                            <span>Seluruh struktur dan isi tabel database dalam format SQL (<code class="font-mono text-xs text-slate-800">database.sql</code>).</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <i class="fa-solid fa-check text-emerald-600 mt-1"></i>
                            <span>Seluruh file aset publik di folder <code class="font-mono text-xs text-slate-800">uploads</code> dan <code class="font-mono text-xs text-slate-800">assets</code>.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <i class="fa-solid fa-shield-halved text-brand-600 mt-1"></i>
                            <span><strong>Sekali Unduh & Hapus Otomatis:</strong> File backup tidak disimpan permanen di server agar tidak membebani kapasitas penyimpanan.</span>
                        </li>
                    </ul>
                </div>

                <form id="backupForm" action="{{ route('admin.backup.download') }}" method="POST" class="pt-4 border-t border-slate-100">
                    @csrf
                    <button type="submit" id="btnBackupSubmit" class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-sm transition-colors shadow-sm cursor-pointer">
                        <i class="fa-solid fa-download"></i>
                        <span>Buat & Unduh Backup Sekarang (.zip)</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Panel Restore -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
            <div class="px-6 py-5 border-b border-slate-100 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Restore dari File Backup</h2>
                    <p class="text-xs text-slate-500">Pulihkan database & aset publik dari arsip ZIP</p>
                </div>
            </div>

            <form id="restoreForm" action="{{ route('admin.backup.restore') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 flex-1 flex flex-col justify-between">
                @csrf
                <div class="space-y-4">
                    <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs leading-relaxed flex items-start gap-2.5">
                        <i class="fa-solid fa-triangle-exclamation text-amber-600 mt-0.5 text-sm"></i>
                        <div>
                            <strong>Peringatan:</strong> Proses restore akan menimpa seluruh data database saat ini dan mengganti/memulihkan file pada folder aset publik sesuai isi file backup.
                        </div>
                    </div>

                    <div>
                        <label for="backup_file" class="block text-sm font-semibold text-slate-700 mb-2">Pilih File Backup (.zip)</label>
                        <input
                            type="file"
                            id="backup_file"
                            name="backup_file"
                            accept=".zip"
                            required
                            class="block w-full text-sm text-slate-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 border border-slate-200 rounded-xl cursor-pointer bg-slate-50"
                        >
                        <p class="text-xs text-slate-500 mt-1.5">Gunakan file <code class="font-mono">Backup_ESPEGA_*.zip</code> yang sebelumnya diunduh dari halaman ini.</p>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <button type="button" id="btnRestoreSubmit" class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-sm transition-colors shadow-sm cursor-pointer">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span>Pulihkan Sistem (Restore)</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Progress Bar (Backup & Restore) -->
<div id="progressModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-6 space-y-5">
        <div class="flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-spinner fa-spin text-xl"></i>
            </div>
            <div class="min-w-0">
                <h3 id="progressTitle" class="text-base font-bold text-slate-900">Memproses...</h3>
                <p id="progressMessage" class="text-xs text-slate-500 mt-0.5 truncate">Menyiapkan proses...</p>
            </div>
        </div>

        <div class="space-y-2">
            <div class="flex items-center justify-between text-xs font-semibold">
                <span class="text-slate-600">Progres</span>
                <span id="progressPercent" class="text-brand-600 tabular-nums">0%</span>
            </div>
            <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden border border-slate-200/70">
                <div id="progressBar" class="h-full bg-brand-600 rounded-full transition-all duration-300 ease-out" style="width: 0%"></div>
            </div>
        </div>

        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-[11px] text-slate-500 flex items-center gap-2">
            <i class="fa-solid fa-circle-info text-slate-400"></i>
            <span>Mohon jangan menutup atau memuat ulang halaman ini hingga proses selesai.</span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

    const progressModal = document.getElementById('progressModal');
    const progressTitle = document.getElementById('progressTitle');
    const progressMessage = document.getElementById('progressMessage');
    const progressPercent = document.getElementById('progressPercent');
    const progressBar = document.getElementById('progressBar');

    let pollTimer = null;

    function generateToken() {
        return 'tok_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 10);
    }

    function openProgressModal(title, initialMessage) {
        progressTitle.textContent = title;
        updateProgressUI(0, initialMessage || 'Menyiapkan proses...');
        progressModal.classList.remove('hidden');
        progressModal.classList.add('flex');
    }

    function closeProgressModal() {
        stopPolling();
        progressModal.classList.add('hidden');
        progressModal.classList.remove('flex');
    }

    function updateProgressUI(percent, message) {
        const clamped = Math.max(0, Math.min(100, Math.round(percent)));
        progressPercent.textContent = clamped + '%';
        progressBar.style.width = clamped + '%';
        if (message) {
            progressMessage.textContent = message;
        }
    }

    function startPolling(token, minPercent = 0) {
        stopPolling();
        const progressUrl = "{{ route('admin.backup.progress', ['token' => '__TOKEN__']) }}".replace('__TOKEN__', encodeURIComponent(token));

        pollTimer = setInterval(async () => {
            try {
                const res = await fetch(progressUrl, {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store'
                });
                if (!res.ok) return;
                const data = await res.json();
                const pct = Math.max(minPercent, Number(data.percent || 0));
                updateProgressUI(pct, data.message || 'Memproses...');
                if (data.status === 'ready' || data.status === 'done' || data.status === 'error') {
                    stopPolling();
                }
            } catch (_) {
                // Abaikan error jaringan sesaat saat polling
            }
        }, 350);
    }

    function stopPolling() {
        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    // 1. Penanganan Proses Backup dengan Progress Bar
    const backupForm = document.getElementById('backupForm');
    const btnBackup = document.getElementById('btnBackupSubmit');

    if (backupForm && btnBackup) {
        backupForm.addEventListener('submit', async function (e) {
            e.preventDefault();

            const token = generateToken();
            btnBackup.disabled = true;
            openProgressModal('Membuat File Backup', 'Menghubungkan ke server...');
            startPolling(token, 1);

            try {
                const formData = new FormData();
                formData.append('_token', csrfToken);
                formData.append('progress_token', token);

                const response = await fetch("{{ route('admin.backup.create') }}", {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: formData
                });

                const result = await response.json();
                stopPolling();

                if (!response.ok || !result.ok) {
                    throw new Error(result.message || 'Terjadi kesalahan saat membuat file backup.');
                }

                updateProgressUI(100, 'Arsip backup siap! Memulai unduhan...');

                // Picu unduhan sekali pakai
                const link = document.createElement('a');
                link.href = result.download_url;
                link.download = result.filename || 'Backup_ESPEGA.zip';
                document.body.appendChild(link);
                link.click();
                link.remove();

                setTimeout(() => {
                    closeProgressModal();
                    Swal.fire({
                        icon: 'success',
                        title: 'Backup Berhasil Dibuat',
                        text: `File ${result.filename} sedang diunduh dan akan otomatis terhapus dari server.`,
                        confirmButtonColor: '#2563eb'
                    });
                }, 900);
            } catch (err) {
                closeProgressModal();
                Swal.fire({
                    icon: 'error',
                    title: 'Backup Gagal',
                    text: err.message || 'Gagal membuat file backup.',
                    confirmButtonColor: '#2563eb'
                });
            } finally {
                btnBackup.disabled = false;
            }
        });
    }

    // 2. Penanganan Proses Restore dengan Progress Bar (Upload + Ekstrak/SQL/Aset)
    const restoreForm = document.getElementById('restoreForm');
    const fileInput = document.getElementById('backup_file');
    const btnRestore = document.getElementById('btnRestoreSubmit');

    if (restoreForm && btnRestore) {
        btnRestore.addEventListener('click', function () {
            if (!fileInput.files || fileInput.files.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'File Belum Dipilih',
                    text: 'Silakan pilih file backup (.zip) terlebih dahulu.',
                    confirmButtonColor: '#2563eb'
                });
                return;
            }

            const selectedFile = fileInput.files[0];

            Swal.fire({
                icon: 'warning',
                title: 'Konfirmasi Restore Sistem',
                html: `Seluruh data database dan aset publik akan dipulihkan dari file <b>${selectedFile.name}</b>.<br><br>Data yang ada saat ini akan tertimpa. Lanjutkan?`,
                showCancelButton: true,
                confirmButtonText: 'Ya, Pulihkan Sekarang',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#0f172a',
                cancelButtonColor: '#64748b',
                reverseButtons: true
            }).then(async (result) => {
                if (!result.isConfirmed) return;

                const token = generateToken();
                btnRestore.disabled = true;
                openProgressModal('Memulihkan Sistem (Restore)', 'Menyiapkan pengunggahan file backup...');

                try {
                    // Fase 1 (0% - 40%): Upload bertahap (chunk 512 KB) agar tidak terkena 413 Content Too Large
                    const chunkSize = 512 * 1024;
                    const totalChunks = Math.max(1, Math.ceil(selectedFile.size / chunkSize));
                    const totalMb = (selectedFile.size / 1048576).toFixed(2);

                    for (let i = 0; i < totalChunks; i++) {
                        const start = i * chunkSize;
                        const end = Math.min(selectedFile.size, start + chunkSize);
                        const chunkBlob = selectedFile.slice(start, end);

                        const chunkForm = new FormData();
                        chunkForm.append('_token', csrfToken);
                        chunkForm.append('progress_token', token);
                        chunkForm.append('chunk_index', String(i));
                        chunkForm.append('total_chunks', String(totalChunks));
                        chunkForm.append('chunk', chunkBlob, 'chunk.bin');

                        const chunkRes = await fetch("{{ route('admin.backup.restore_chunk') }}", {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: chunkForm
                        });

                        const chunkData = await chunkRes.json().catch(() => ({}));
                        if (!chunkRes.ok || !chunkData.ok) {
                            throw new Error(chunkData.message || `Gagal mengunggah potongan file (${chunkRes.status}).`);
                        }

                        const pct = Math.round(((i + 1) / totalChunks) * 40);
                        const uploadedMb = (end / 1048576).toFixed(2);
                        updateProgressUI(pct, `Mengunggah file (${uploadedMb} MB / ${totalMb} MB)...`);
                    }

                    // Fase 2 (41% - 100%): Ekstrak ZIP, restore SQL, & pulihkan aset publik di server
                    updateProgressUI(41, 'File diterima. Memproses restore di server...');
                    startPolling(token, 41);

                    const execForm = new FormData();
                    execForm.append('_token', csrfToken);
                    execForm.append('progress_token', token);

                    const execRes = await fetch("{{ route('admin.backup.restore_execute') }}", {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: execForm
                    });

                    stopPolling();
                    const execData = await execRes.json().catch(() => ({}));

                    if (!execRes.ok || !execData.ok) {
                        throw new Error(execData.message || 'Gagal melakukan restore sistem.');
                    }

                    updateProgressUI(100, 'Restore selesai!');
                    setTimeout(() => {
                        closeProgressModal();
                        Swal.fire({
                            icon: 'success',
                            title: 'Restore Berhasil',
                            text: execData.message || 'Database dan aset publik berhasil dipulihkan.',
                            confirmButtonColor: '#2563eb'
                        }).then(() => {
                            window.location.reload();
                        });
                    }, 500);
                } catch (err) {
                    closeProgressModal();
                    Swal.fire({
                        icon: 'error',
                        title: 'Restore Gagal',
                        text: err.message || 'Terjadi kesalahan saat melakukan restore.',
                        confirmButtonColor: '#2563eb'
                    });
                } finally {
                    btnRestore.disabled = false;
                }
            });
        });
    }
});
</script>
@endpush
