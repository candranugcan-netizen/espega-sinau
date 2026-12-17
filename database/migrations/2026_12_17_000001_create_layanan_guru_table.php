<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('layanan_guru')) {
            Schema::create('layanan_guru', function (Blueprint $table) {
                $table->id();
                $table->string('nomor_layanan', 35)->unique()->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('jenis_layanan', 30)->index(); // cetak | surat | informasi
                $table->string('judul', 180);
                $table->text('deskripsi')->nullable();

                // Khusus Cetak Dokumen
                $table->string('file_lampiran', 255)->nullable();
                $table->string('nama_file_lampiran', 255)->nullable();
                $table->unsignedInteger('jumlah_cetak')->nullable();

                // Khusus Persuratan
                $table->string('perihal_surat', 180)->nullable();
                $table->string('waktu_surat', 120)->nullable();
                $table->string('tempat_surat', 180)->nullable();

                // Tanggapan & File Balasan dari Tata Usaha
                $table->string('status', 30)->default('pending')->index(); // pending | diproses | selesai | ditolak
                $table->text('tanggapan_tu')->nullable();
                $table->string('file_balasan', 255)->nullable();
                $table->string('nama_file_balasan', 255)->nullable();
                $table->unsignedBigInteger('petugas_id')->nullable()->index();
                $table->timestamp('tanggal_tanggapan')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('layanan_guru');
    }
};
