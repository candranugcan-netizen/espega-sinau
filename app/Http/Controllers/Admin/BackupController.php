<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use ZipArchive;

class BackupController extends Controller
{
    public function index()
    {
        // Bersihkan sisa file backup sementara, file progress, & chunk upload jika ada yang terputus (> 1 jam)
        foreach ([storage_path('app/backups'), storage_path('app/backup_progress'), storage_path('app/tmp_restore_uploads')] as $dir) {
            if (File::isDirectory($dir)) {
                foreach (File::files($dir) as $file) {
                    if (time() - $file->getMTime() > 3600) {
                        File::delete($file->getRealPath());
                    }
                }
            }
        }

        $assetStats = $this->getPublicAssetStats();
        $tableCount = count($this->getDatabaseTables());
        $maxUpload = ini_get('upload_max_filesize') ?: '2M';
        $maxPost = ini_get('post_max_size') ?: '8M';

        return view('admin.backup.index', compact(
            'assetStats',
            'tableCount',
            'maxUpload',
            'maxPost'
        ));
    }

    /**
     * Endpoint polling untuk membaca progres backup/restore secara real-time.
     */
    public function progress(string $token)
    {
        $safeToken = $this->sanitizeToken($token);
        if ($safeToken === '') {
            return response()->json(['percent' => 0, 'message' => 'Token tidak valid.', 'status' => 'error'], 400);
        }

        $progressFile = $this->getProgressFilePath($safeToken);
        if (! File::exists($progressFile)) {
            return response()->json([
                'percent' => 0,
                'message' => 'Menyiapkan proses...',
                'status' => 'pending',
            ]);
        }

        $data = json_decode((string) File::get($progressFile), true);
        if (! is_array($data)) {
            return response()->json([
                'percent' => 0,
                'message' => 'Memproses...',
                'status' => 'processing',
            ]);
        }

        return response()->json([
            'percent' => (int) ($data['percent'] ?? 0),
            'message' => (string) ($data['message'] ?? 'Memproses...'),
            'status' => (string) ($data['status'] ?? 'processing'),
        ]);
    }

    /**
     * Buat file backup (.zip) secara asinkron-friendly dengan pelaporan progres,
     * lalu kembalikan URL unduhan sekali pakai.
     */
    public function create(Request $request)
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        $token = $this->sanitizeToken((string) $request->input('progress_token', Str::random(24)));

        if (! class_exists('ZipArchive')) {
            $this->updateProgress($token, 0, 'Ekstensi PHP ZipArchive tidak aktif di server.', 'error');

            return response()->json(['ok' => false, 'message' => 'Ekstensi PHP ZipArchive tidak aktif di server.'], 500);
        }

        try {
            $archive = $this->buildBackupArchive($token);

            $this->updateProgress($token, 100, 'Arsip backup siap diunduh!', 'ready', [
                'zip_path' => $archive['zipPath'],
                'filename' => $archive['filename'],
            ]);

            return response()->json([
                'ok' => true,
                'filename' => $archive['filename'],
                'download_url' => route('admin.backup.download_file', ['token' => $token]),
            ]);
        } catch (\Throwable $e) {
            $this->updateProgress($token, 0, 'Gagal membuat backup: '.$e->getMessage(), 'error');

            return response()->json([
                'ok' => false,
                'message' => 'Gagal membuat arsip backup: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Unduh file backup hasil `create()` 1 kali dan langsung hapus dari server.
     */
    public function downloadFile(string $token)
    {
        $safeToken = $this->sanitizeToken($token);
        if ($safeToken === '') {
            abort(404);
        }

        $progressFile = $this->getProgressFilePath($safeToken);
        if (! File::exists($progressFile)) {
            return redirect()->route('admin.backup.index')->with('error', 'File backup sudah kedaluwarsa atau telah diunduh.');
        }

        $data = json_decode((string) File::get($progressFile), true);
        $zipPath = (string) ($data['zip_path'] ?? '');
        $filename = (string) ($data['filename'] ?? 'Backup_ESPEGA.zip');

        $backupsRoot = realpath(storage_path('app/backups'));
        $resolvedZip = $zipPath !== '' ? realpath($zipPath) : false;

        File::delete($progressFile);

        if (! $resolvedZip || ! $backupsRoot || ! Str::startsWith($resolvedZip, $backupsRoot) || ! File::exists($resolvedZip)) {
            return redirect()->route('admin.backup.index')->with('error', 'File backup tidak ditemukan atau sudah terhapus.');
        }

        return response()->download($resolvedZip, $filename, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Fallback unduhan langsung: buat file backup (.zip) lalu kirim untuk didownload 1 kali dan hapus.
     */
    public function download()
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        if (! class_exists('ZipArchive')) {
            return back()->with('error', 'Ekstensi PHP ZipArchive tidak aktif di server.');
        }

        try {
            $archive = $this->buildBackupArchive(null);

            return response()->download($archive['zipPath'], $archive['filename'], [
                'Content-Type' => 'application/zip',
            ])->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Terima potongan file backup (.zip) secara bertahap (chunked upload)
     * agar tidak terkena batas 413 Content Too Large / upload_max_filesize / post_max_size.
     */
    public function restoreChunk(Request $request)
    {
        @set_time_limit(0);

        $request->validate([
            'progress_token' => 'required|string|max:64',
            'chunk_index' => 'required|integer|min:0',
            'total_chunks' => 'required|integer|min:1',
            'chunk' => 'required|file',
        ]);

        $token = $this->sanitizeToken((string) $request->input('progress_token'));
        if ($token === '') {
            return response()->json(['ok' => false, 'message' => 'Token upload tidak valid.'], 400);
        }

        $chunkIndex = (int) $request->input('chunk_index');
        $totalChunks = (int) $request->input('total_chunks');

        $uploadDir = storage_path('app/tmp_restore_uploads');
        if (! File::isDirectory($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true);
        }

        $partPath = $uploadDir.DIRECTORY_SEPARATOR.$token.'.zip.part';
        $finalPath = $uploadDir.DIRECTORY_SEPARATOR.$token.'.zip';

        if ($chunkIndex === 0) {
            if (File::exists($partPath)) {
                File::delete($partPath);
            }
            if (File::exists($finalPath)) {
                File::delete($finalPath);
            }
        }

        $chunkStream = fopen($request->file('chunk')->getRealPath(), 'rb');
        $outStream = fopen($partPath, $chunkIndex === 0 ? 'wb' : 'ab');

        if ($chunkStream === false || $outStream === false) {
            if (is_resource($chunkStream)) {
                fclose($chunkStream);
            }
            if (is_resource($outStream)) {
                fclose($outStream);
            }

            return response()->json(['ok' => false, 'message' => 'Gagal menulis potongan file ke server.'], 500);
        }

        stream_copy_to_stream($chunkStream, $outStream);
        fclose($chunkStream);
        fclose($outStream);

        if ($chunkIndex + 1 >= $totalChunks) {
            File::move($partPath, $finalPath);
        }

        return response()->json([
            'ok' => true,
            'received' => $chunkIndex + 1,
            'total' => $totalChunks,
        ]);
    }

    /**
     * Eksekusi restore dari file .zip yang sudah selesai diunggah via chunk.
     */
    public function restoreExecute(Request $request)
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        $token = $this->sanitizeToken((string) $request->input('progress_token', ''));
        if ($token === '') {
            return response()->json(['ok' => false, 'message' => 'Token restore tidak valid.'], 400);
        }

        if (! class_exists('ZipArchive')) {
            $msg = 'Ekstensi PHP ZipArchive tidak aktif di server.';
            $this->updateProgress($token, 0, $msg, 'error');

            return response()->json(['ok' => false, 'message' => $msg], 500);
        }

        $zipPath = storage_path('app/tmp_restore_uploads'.DIRECTORY_SEPARATOR.$token.'.zip');
        if (! File::exists($zipPath)) {
            $msg = 'File backup hasil unggahan tidak ditemukan di server.';
            $this->updateProgress($token, 0, $msg, 'error');

            return response()->json(['ok' => false, 'message' => $msg], 404);
        }

        try {
            $successMessage = $this->performRestoreFromZip($zipPath, $token);

            return response()->json(['ok' => true, 'message' => $successMessage]);
        } catch (\Throwable $e) {
            $this->updateProgress($token, 0, 'Gagal melakukan restore: '.$e->getMessage(), 'error');

            return response()->json(['ok' => false, 'message' => 'Gagal melakukan restore: '.$e->getMessage()], 422);
        } finally {
            if (File::exists($zipPath)) {
                File::delete($zipPath);
            }
            $this->cleanupProgressIfFinished($token);
        }
    }

    /**
     * Restore database SQL dan seluruh aset publik dari file backup (.zip)
     */
    public function restore(Request $request)
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        $token = $this->sanitizeToken((string) $request->input('progress_token', ''));

        $request->validate([
            'backup_file' => 'required|file|mimes:zip',
        ], [
            'backup_file.required' => 'Pilih file backup (.zip) terlebih dahulu.',
            'backup_file.mimes' => 'File backup harus berformat .zip hasil unduhan fitur Backup.',
        ]);

        if (! class_exists('ZipArchive')) {
            $msg = 'Ekstensi PHP ZipArchive tidak aktif di server.';
            $this->updateProgress($token, 0, $msg, 'error');

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $msg], 500)
                : back()->with('error', $msg);
        }

        try {
            $successMessage = $this->performRestoreFromZip($request->file('backup_file')->getRealPath(), $token);

            return $request->expectsJson()
                ? response()->json(['ok' => true, 'message' => $successMessage])
                : back()->with('success', $successMessage);
        } catch (\Throwable $e) {
            $this->updateProgress($token, 0, 'Gagal melakukan restore: '.$e->getMessage(), 'error');

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => 'Gagal melakukan restore: '.$e->getMessage()], 422)
                : back()->with('error', 'Gagal melakukan restore: '.$e->getMessage());
        } finally {
            $this->cleanupProgressIfFinished($token);
        }
    }

    private function performRestoreFromZip(string $zipPath, ?string $token): string
    {
        $tempDir = storage_path('app/tmp_restore_'.Str::random(10));
        File::makeDirectory($tempDir, 0755, true);

        try {
            $this->updateProgress($token, 42, 'Membuka dan mengekstrak arsip ZIP...');

            $zip = new ZipArchive;
            if ($zip->open($zipPath) !== true) {
                throw new \RuntimeException('File ZIP tidak dapat dibuka atau rusak.');
            }

            $zip->extractTo($tempDir);
            $zip->close();

            $sqlFile = $tempDir.DIRECTORY_SEPARATOR.'database.sql';
            if (! File::exists($sqlFile)) {
                throw new \RuntimeException('File backup tidak valid: database.sql tidak ditemukan di dalam arsip.');
            }

            $this->updateProgress($token, 48, 'Membaca file database.sql...');

            // 1. Restore Database SQL (50% - 80%)
            $sqlContent = File::get($sqlFile);
            $executedStatements = $this->executeSqlDump($sqlContent, function (int $done, int $total) use ($token) {
                if ($total > 0 && ($done === $total || $done % 10 === 0)) {
                    $pct = 50 + (int) round(($done / $total) * 30);
                    $this->updateProgress($token, $pct, "Memulihkan database SQL ({$done}/{$total} perintah)...");
                }
            });

            // 2. Restore Aset Publik (80% - 98%)
            $restoredFiles = 0;
            $assetsExtractDir = $tempDir.DIRECTORY_SEPARATOR.'public_assets';
            if (File::isDirectory($assetsExtractDir)) {
                $assetFiles = File::allFiles($assetsExtractDir);
                $totalAssetFiles = count($assetFiles);
                foreach ($assetFiles as $idx => $file) {
                    $relative = ltrim(str_replace('\\', '/', $file->getRelativePathname()), '/');
                    // Pastikan hanya menulis ke dalam folder public/uploads atau public/assets
                    if (! Str::startsWith($relative, ['uploads/', 'assets/'])) {
                        continue;
                    }
                    $targetPath = public_path($relative);
                    $targetDir = dirname($targetPath);
                    if (! File::isDirectory($targetDir)) {
                        File::makeDirectory($targetDir, 0755, true);
                    }
                    File::copy($file->getRealPath(), $targetPath);
                    $restoredFiles++;

                    if ($totalAssetFiles > 0 && ($restoredFiles === $totalAssetFiles || ($idx + 1) % 10 === 0)) {
                        $pct = 80 + (int) round((($idx + 1) / $totalAssetFiles) * 18);
                        $this->updateProgress($token, $pct, "Memulihkan aset publik ({$restoredFiles}/{$totalAssetFiles} file)...");
                    }
                }
            }

            $successMessage = "Restore berhasil! Sebanyak {$executedStatements} perintah SQL dan {$restoredFiles} file aset publik berhasil dipulihkan.";
            $this->updateProgress($token, 100, $successMessage, 'done');

            return $successMessage;
        } finally {
            if (File::isDirectory($tempDir)) {
                File::deleteDirectory($tempDir);
            }
        }
    }

    private function cleanupProgressIfFinished(?string $token): void
    {
        if (! $token) {
            return;
        }

        $progressFile = $this->getProgressFilePath($token);
        if (File::exists($progressFile)) {
            $data = json_decode((string) File::get($progressFile), true);
            if (is_array($data) && in_array($data['status'] ?? '', ['done', 'error'], true)) {
                File::delete($progressFile);
            }
        }
    }

    private function buildBackupArchive(?string $token): array
    {
        $this->updateProgress($token, 2, 'Menyiapkan direktori backup...');

        $backupDir = storage_path('app/backups');
        if (! File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $filename = 'Backup_ESPEGA_'.now()->format('Ymd_His').'.zip';
        $zipPath = $backupDir.DIRECTORY_SEPARATOR.$filename;

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat arsip backup ZIP di server.');
        }

        // 1. Dump seluruh database ke database.sql (5% - 45%)
        $this->updateProgress($token, 5, 'Mengekspor basis data SQL...');
        $sqlDump = $this->generateSqlDump(function (int $done, int $total, string $table) use ($token) {
            if ($total > 0) {
                $pct = 5 + (int) round(($done / $total) * 40);
                $this->updateProgress($token, $pct, "Mengekspor tabel {$table} ({$done}/{$total})...");
            }
        });
        $zip->addFromString('database.sql', $sqlDump);

        // 2. Kumpulkan dan masukkan seluruh aset publik (45% - 88%)
        $this->updateProgress($token, 46, 'Memindai file aset publik...');
        $assetEntries = [];
        foreach (['uploads', 'assets'] as $folder) {
            $dirPath = public_path($folder);
            if (File::isDirectory($dirPath)) {
                foreach (File::allFiles($dirPath) as $file) {
                    $relative = str_replace('\\', '/', $file->getRelativePathname());
                    $assetEntries[] = [
                        'realPath' => $file->getRealPath(),
                        'zipEntry' => 'public_assets/'.$folder.'/'.$relative,
                    ];
                }
            }
        }

        $totalAssets = count($assetEntries);
        foreach ($assetEntries as $idx => $entry) {
            $zip->addFile($entry['realPath'], $entry['zipEntry']);
            $done = $idx + 1;
            if ($totalAssets > 0 && ($done === $totalAssets || $done % 10 === 0)) {
                $pct = 46 + (int) round(($done / $totalAssets) * 42);
                $this->updateProgress($token, $pct, "Mengompresi aset publik ({$done}/{$totalAssets} file)...");
            }
        }

        // 3. Tambahkan manifest.json & tutup arsip (88% - 98%)
        $this->updateProgress($token, 90, 'Menyelesaikan & mengompresi arsip ZIP...');
        $manifest = json_encode([
            'app' => 'ESPEGA SINAU - SMP Negeri 3 Ngawen',
            'created_at' => now()->toIso8601String(),
            'created_by' => auth()->user()?->username ?? 'admin',
            'db_driver' => DB::getDriverName(),
            'tables' => count($this->getDatabaseTables()),
            'public_files' => $totalAssets,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $zip->addFromString('manifest.json', $manifest);

        $zip->close();

        return [
            'zipPath' => $zipPath,
            'filename' => $filename,
        ];
    }

    private function sanitizeToken(string $token): string
    {
        return preg_replace('/[^a-zA-Z0-9_-]/', '', substr($token, 0, 64)) ?: '';
    }

    private function getProgressFilePath(string $token): string
    {
        return storage_path('app/backup_progress/'.$token.'.json');
    }

    private function updateProgress(?string $token, int $percent, string $message, string $status = 'processing', array $extra = []): void
    {
        if (! $token) {
            return;
        }

        $safeToken = $this->sanitizeToken($token);
        if ($safeToken === '') {
            return;
        }

        $dir = storage_path('app/backup_progress');
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $payload = array_merge([
            'percent' => max(0, min(100, $percent)),
            'message' => $message,
            'status' => $status,
            'updated_at' => time(),
        ], $extra);

        @file_put_contents(
            $this->getProgressFilePath($safeToken),
            json_encode($payload, JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );
    }

    private function getPublicAssetStats(): array
    {
        $totalFiles = 0;
        $totalBytes = 0;

        foreach (['uploads', 'assets'] as $folder) {
            $dirPath = public_path($folder);
            if (File::isDirectory($dirPath)) {
                foreach (File::allFiles($dirPath) as $file) {
                    $totalFiles++;
                    $totalBytes += $file->getSize();
                }
            }
        }

        $sizeMb = round($totalBytes / 1048576, 2);

        return [
            'files' => $totalFiles,
            'size_mb' => $sizeMb,
        ];
    }

    private function getDatabaseTables(): array
    {
        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            $rows = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name");

            return array_map(fn ($r) => $r->name, $rows);
        }

        $rows = DB::select('SHOW TABLES');

        return array_map(function ($r) {
            $arr = (array) $r;

            return reset($arr);
        }, $rows);
    }

    private function generateSqlDump(?callable $onTableProgress = null): string
    {
        $driver = DB::getDriverName();
        $pdo = DB::connection()->getPdo();
        $tables = $this->getDatabaseTables();
        $totalTables = count($tables);

        $sql = "-- ESPEGA SINAU Database Backup\n";
        $sql .= '-- Generated at: '.now()->toDateTimeString()."\n";
        $sql .= "-- Driver: {$driver}\n\n";

        if ($driver === 'sqlite') {
            $sql .= "PRAGMA foreign_keys = OFF;\n\n";
        } else {
            $sql .= "SET FOREIGN_KEY_CHECKS = 0;\n";
            $sql .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n\n";
        }

        foreach ($tables as $index => $table) {
            if ($onTableProgress) {
                $onTableProgress($index + 1, $totalTables, $table);
            }
            $escapedTable = $driver === 'sqlite' ? "\"{$table}\"" : "`{$table}`";
            $sql .= "-- --------------------------------------------------------\n";
            $sql .= "-- Struktur tabel {$table}\n";
            $sql .= "-- --------------------------------------------------------\n\n";
            $sql .= "DROP TABLE IF EXISTS {$escapedTable};\n";

            if ($driver === 'sqlite') {
                $createRow = DB::selectOne("SELECT sql FROM sqlite_master WHERE type='table' AND name = ?", [$table]);
                if ($createRow && ! empty($createRow->sql)) {
                    $sql .= $createRow->sql.";\n\n";
                }
            } else {
                $createRow = (array) DB::selectOne("SHOW CREATE TABLE `{$table}`");
                $createSql = $createRow['Create Table'] ?? '';
                if ($createSql !== '') {
                    $sql .= $createSql.";\n\n";
                }
            }

            // Data rows
            $rows = DB::table($table)->get();
            if ($rows->isNotEmpty()) {
                $firstRow = (array) $rows->first();
                $columns = array_keys($firstRow);
                $colList = implode(', ', array_map(fn ($c) => $driver === 'sqlite' ? "\"{$c}\"" : "`{$c}`", $columns));

                foreach ($rows->chunk(100) as $chunk) {
                    $valuesList = [];
                    foreach ($chunk as $row) {
                        $rowArr = (array) $row;
                        $vals = [];
                        foreach ($columns as $col) {
                            $val = $rowArr[$col] ?? null;
                            if ($val === null) {
                                $vals[] = 'NULL';
                            } elseif (is_int($val) || is_float($val)) {
                                $vals[] = (string) $val;
                            } else {
                                $vals[] = $pdo->quote((string) $val);
                            }
                        }
                        $valuesList[] = '('.implode(', ', $vals).')';
                    }
                    $sql .= "INSERT INTO {$escapedTable} ({$colList}) VALUES\n".implode(",\n", $valuesList).";\n\n";
                }
            }
        }

        if ($driver === 'sqlite') {
            $sql .= "PRAGMA foreign_keys = ON;\n";
        } else {
            $sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";
        }

        return $sql;
    }

    private function executeSqlDump(string $sqlContent, ?callable $onProgress = null): int
    {
        $pdo = DB::connection()->getPdo();
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            $pdo->exec('PRAGMA foreign_keys = OFF;');
        } else {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0;');
        }

        $statements = array_values(array_filter(
            $this->splitSqlStatements($sqlContent),
            fn ($stmt) => trim($stmt) !== ''
        ));
        $total = count($statements);
        $count = 0;

        foreach ($statements as $stmt) {
            $pdo->exec(trim($stmt));
            $count++;
            if ($onProgress) {
                $onProgress($count, $total);
            }
        }

        if ($driver === 'sqlite') {
            $pdo->exec('PRAGMA foreign_keys = ON;');
        } else {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1;');
        }

        return $count;
    }

    /**
     * Memecah string SQL menjadi statement individual dengan aman
     * (mengabaikan titik koma di dalam string kutip atau komentar).
     */
    private function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $inSingleQuote = false;
        $inDoubleQuote = false;
        $escaped = false;
        $len = strlen($sql);

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

            // Abaikan komentar baris (-- ...) di luar kutip
            if (! $inSingleQuote && ! $inDoubleQuote && $ch === '-' && $next === '-') {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }

                continue;
            }

            if ($escaped) {
                $current .= $ch;
                $escaped = false;

                continue;
            }

            if ($ch === '\\' && ($inSingleQuote || $inDoubleQuote)) {
                $current .= $ch;
                $escaped = true;

                continue;
            }

            if ($ch === "'" && ! $inDoubleQuote) {
                // Handle SQLite '' escaped single quote
                if ($inSingleQuote && $next === "'") {
                    $current .= "''";
                    $i++;

                    continue;
                }
                $inSingleQuote = ! $inSingleQuote;
                $current .= $ch;

                continue;
            }

            if ($ch === '"' && ! $inSingleQuote) {
                $inDoubleQuote = ! $inDoubleQuote;
                $current .= $ch;

                continue;
            }

            if ($ch === ';' && ! $inSingleQuote && ! $inDoubleQuote) {
                if (trim($current) !== '') {
                    $statements[] = $current;
                }
                $current = '';

                continue;
            }

            $current .= $ch;
        }

        if (trim($current) !== '') {
            $statements[] = $current;
        }

        return $statements;
    }
}
