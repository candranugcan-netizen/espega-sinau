<?php

namespace App\Providers;

use App\Models\AcademicYear;
use App\Models\BankSoal;
use App\Models\Berita;
use App\Models\Exam;
use App\Models\Role;
use App\Models\Rombel;
use App\Models\StudentClassHistory;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->isProduction()) {
            URL::forceScheme('https');
        }

        try {
            // Sinkronisasi logo resmi SMPN 3 Ngawen ke folder public
            $uploadedLogo = 'C:/Users/PC-ESPEGA CANDRA/.gemini/antigravity/brain/a1c0231b-f73a-4f48-848f-82565028b109/.user_uploaded/media_1794463450830_9c7c4028.jpg';
            $publicImgDir = public_path('assets/img');
            $logoTarget = $publicImgDir.'/logo-espega.png';
            if (! File::exists($logoTarget) && File::exists($uploadedLogo)) {
                if (! File::isDirectory($publicImgDir)) {
                    File::makeDirectory($publicImgDir, 0755, true);
                }
                File::copy($uploadedLogo, $logoTarget);
            }

            if (Schema::hasTable('exam_sessions') && ! Schema::hasColumn('exam_sessions', 'jumlah_blokir')) {
                Schema::table('exam_sessions', function (Blueprint $table) {
                    $table->unsignedInteger('jumlah_blokir')->default(0)->after('status_siswa');
                });
            }

            if (Schema::hasTable('exams') && ! Schema::hasColumn('exams', 'bank_soal_id')) {
                Schema::table('exams', function (Blueprint $table) {
                    $table->unsignedBigInteger('bank_soal_id')->nullable()->after('subject_id');
                });
            }

            // 1. Skema Tabel Academic Years (Tahun Ajaran)
            if (! Schema::hasTable('academic_years')) {
                Schema::create('academic_years', function (Blueprint $table) {
                    $table->id();
                    $table->string('nama', 50); // e.g. "2026/2027"
                    $table->string('semester', 20)->default('ganjil'); // 'ganjil' | 'genap'
                    $table->boolean('is_active')->default(false)->index();
                    $table->date('tanggal_mulai')->nullable();
                    $table->date('tanggal_selesai')->nullable();
                    $table->text('keterangan')->nullable();
                    $table->timestamps();
                });
            }

            // 2. Skema Tabel Student Class Histories (Rekam Jejak Kenaikan Kelas & Alumni)
            if (! Schema::hasTable('student_class_histories')) {
                Schema::create('student_class_histories', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('user_id')->index();
                    $table->unsignedBigInteger('academic_year_id')->index();
                    $table->string('kelas', 50);
                    $table->string('status', 30)->default('aktif'); // aktif, naik_kelas, tinggal_kelas, lulus, mutasi
                    $table->text('catatan')->nullable();
                    $table->timestamps();
                });
            }

            // 3. Tambahkan kolom pendukung SIAKAD di tabel users
            if (Schema::hasTable('users')) {
                Schema::table('users', function (Blueprint $table) {
                    if (! Schema::hasColumn('users', 'nip')) {
                        $table->string('nip', 50)->nullable()->after('nama_lengkap');
                    }
                    if (! Schema::hasColumn('users', 'nisn')) {
                        $table->string('nisn', 30)->nullable()->after('kelas');
                    }
                    if (! Schema::hasColumn('users', 'nis')) {
                        $table->string('nis', 30)->nullable()->after('nisn');
                    }
                    if (! Schema::hasColumn('users', 'jenis_kelamin')) {
                        $table->enum('jenis_kelamin', ['L', 'P'])->nullable()->after('nis');
                    }
                    if (! Schema::hasColumn('users', 'status_siswa')) {
                        $table->string('status_siswa', 30)->default('aktif')->after('jenis_kelamin');
                    }
                    if (! Schema::hasColumn('users', 'academic_year_id')) {
                        $table->unsignedBigInteger('academic_year_id')->nullable()->after('status_siswa');
                    }
                    if (! Schema::hasColumn('users', 'tahun_masuk_id')) {
                        $table->unsignedBigInteger('tahun_masuk_id')->nullable()->after('academic_year_id');
                    }
                    if (! Schema::hasColumn('users', 'tahun_lulus_id')) {
                        $table->unsignedBigInteger('tahun_lulus_id')->nullable()->after('tahun_masuk_id');
                    }
                    if (! Schema::hasColumn('users', 'telepon')) {
                        $table->string('telepon', 30)->nullable()->after('tahun_lulus_id');
                    }
                    if (! Schema::hasColumn('users', 'alamat')) {
                        $table->text('alamat')->nullable()->after('telepon');
                    }
                });

                // Auto-Hash seluruh password dalam database (Admin, Guru, Siswa) jika belum berupa Hash Bcrypt
                $unhashedUsers = User::whereNotNull('password')
                    ->where('password', '!=', '')
                    ->where(function ($q) {
                        $q->where('password', 'not like', '$2y$%')
                            ->where('password', 'not like', '$2a$%')
                            ->where('password', 'not like', '$argon%');
                    })
                    ->get();

                foreach ($unhashedUsers as $u) {
                    DB::table('users')
                        ->where('id', $u->id)
                        ->update(['password' => Hash::make($u->password)]);
                }

                // Jika ada user yang password-nya masih null/kosong, isi dengan hash dari token atau username
                $nullPasswordUsers = User::where(function ($q) {
                    $q->whereNull('password')->orWhere('password', '');
                })->get();

                foreach ($nullPasswordUsers as $u) {
                    $secret = ! empty($u->token) ? $u->token : Str::random(16);
                    DB::table('users')
                        ->where('id', $u->id)
                        ->update(['password' => Hash::make($secret)]);
                }

                // Pulihkan akun siswa yang sempat terblokir akibat bug navigasi setelah selesai ujian
                if (Schema::hasTable('exam_sessions')) {
                    $accidentallyBlockedUsers = User::where('role_id', 3)
                        ->where('status_blokir', '1')
                        ->whereDoesntHave('examSessions', function ($q) {
                            $q->where('status_siswa', 'terblokir');
                        })
                        ->get();

                    foreach ($accidentallyBlockedUsers as $abu) {
                        DB::table('users')
                            ->where('id', $abu->id)
                            ->update(['status_blokir' => '0']);
                    }
                }
            }

            // 4. Hubungkan Ujian & Bank Soal ke Tahun Ajaran
            if (Schema::hasTable('exams') && ! Schema::hasColumn('exams', 'academic_year_id')) {
                Schema::table('exams', function (Blueprint $table) {
                    $table->unsignedBigInteger('academic_year_id')->nullable()->after('id');
                });
            }

            if (Schema::hasTable('bank_soal') && ! Schema::hasColumn('bank_soal', 'academic_year_id')) {
                Schema::table('bank_soal', function (Blueprint $table) {
                    $table->unsignedBigInteger('academic_year_id')->nullable()->after('id');
                });
            }

            // 5. Inisialisasi Tahun Ajaran Default jika belum ada data
            if (Schema::hasTable('academic_years')) {
                $activeAY = AcademicYear::where('is_active', true)->first();
                if (! $activeAY) {
                    $activeAY = AcademicYear::firstOrCreate(
                        ['nama' => '2026/2027', 'semester' => 'ganjil'],
                        [
                            'is_active' => true,
                            'tanggal_mulai' => now()->startOfYear()->toDateString(),
                            'tanggal_selesai' => now()->endOfYear()->toDateString(),
                            'keterangan' => 'Tahun Ajaran Baru (Sistem Informasi Terpadu SMPN 3 Ngawen)',
                        ]
                    );
                    $activeAY->update(['is_active' => true]);
                }

                // Sinkronkan data siswa lama yang belum terikat tahun ajaran
                if (Schema::hasTable('users') && $activeAY) {
                    User::where('role_id', 3)
                        ->whereNull('academic_year_id')
                        ->update(['academic_year_id' => $activeAY->id, 'status_siswa' => 'aktif']);

                    // Buat initial class history jika belum pernah ada
                    if (Schema::hasTable('student_class_histories')) {
                        $studentsWithoutHistory = User::where('role_id', 3)
                            ->whereNotNull('kelas')
                            ->where('kelas', '!=', '')
                            ->where('kelas', '!=', 'Alumni')
                            ->whereDoesntHave('classHistories')
                            ->get();

                        foreach ($studentsWithoutHistory as $stu) {
                            StudentClassHistory::create([
                                'user_id' => $stu->id,
                                'academic_year_id' => $activeAY->id,
                                'kelas' => $stu->kelas,
                                'status' => 'aktif',
                                'catatan' => 'Sinkronisasi Awal Sistem',
                            ]);
                        }
                    }
                }

                // Sinkronkan ujian & bank soal lama
                if (Schema::hasTable('exams') && $activeAY) {
                    Exam::whereNull('academic_year_id')->update(['academic_year_id' => $activeAY->id]);
                }
                if (Schema::hasTable('bank_soal') && $activeAY) {
                    BankSoal::whereNull('academic_year_id')->update(['academic_year_id' => $activeAY->id]);
                }

                // Bagikan data tahun ajaran aktif secara global ke seluruh Blade views
                View::share('activeAcademicYear', $activeAY);
            }

            // 6. Skema Tabel Berita Harian & Buku Harian Guru
            if (! Schema::hasTable('berita')) {
                Schema::create('berita', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('academic_year_id')->nullable()->index();
                    $table->unsignedBigInteger('user_id')->index();
                    $table->string('kategori', 50)->default('berita'); // 'berita', 'buku_harian', 'pengumuman', 'prestasi'
                    $table->string('judul', 255);
                    $table->string('slug', 255)->unique();
                    $table->text('ringkasan')->nullable();
                    $table->longText('konten');
                    $table->string('gambar', 255)->nullable();
                    $table->date('tanggal');
                    $table->boolean('tampil_di_web')->default(true)->index();
                    $table->unsignedInteger('dibaca')->default(0);
                    $table->timestamps();
                });
            }

            // Pastikan folder uploads/berita tersedia
            $uploadBeritaDir = public_path('uploads/berita');
            if (! File::isDirectory($uploadBeritaDir)) {
                File::makeDirectory($uploadBeritaDir, 0755, true);
            }

            // Seed sampel berita harian jika tabel berita masih kosong
            if (Schema::hasTable('berita') && Berita::count() === 0) {
                $author = User::where('role_id', 1)->first() ?: User::first();
                $curAY = AcademicYear::getActive();

                if ($author) {
                    Berita::create([
                        'academic_year_id' => $curAY?->id,
                        'user_id' => $author->id,
                        'kategori' => 'berita',
                        'judul' => 'Pelaksanaan Asesmen Sumatif Tengah Semester (ASTS) Berbasis Digital',
                        'slug' => 'pelaksanaan-asesmen-sumatif-tengah-semester-asts-berbasis-digital',
                        'ringkasan' => 'SMP Negeri 3 Ngawen menyelenggarakan asesmen terintegrasi menggunakan platform Espega Sinau guna mendukung kejujuran dan kemandirian siswa.',
                        'konten' => '<p>SMP Negeri 3 Ngawen sukses melaksanakan Asesmen Sumatif Tengah Semester (ASTS) berbasis komputer dan gawai digital. Pelaksanaan asesmen memanfaatkan sistem CBT Espega Sinau dengan pemantauan integritas secara langsung, pengacakan butir soal, dan perlindungan keamanan layar.</p><p>Kepala Sekolah dan para guru mengapresiasi antusiasme dan kedisiplinan para siswa dalam mengikuti asesmen ini secara mandiri, jujur, dan berintegritas tinggi.</p>',
                        'tanggal' => now()->toDateString(),
                        'tampil_di_web' => true,
                        'dibaca' => 124,
                    ]);

                    Berita::create([
                        'academic_year_id' => $curAY?->id,
                        'user_id' => $author->id,
                        'kategori' => 'prestasi',
                        'judul' => 'Prestasi Gemilang Kontingen Espega dalam Ajang FLS2N & O2SN Tingkat Kabupaten',
                        'slug' => 'prestasi-gemilang-kontingen-espega-dalam-ajang-fls2n-o2sn',
                        'ringkasan' => 'Siswa-siswi SMP Negeri 3 Ngawen kembali menorehkan prestasi membanggakan pada perlombaan seni budaya dan olahraga.',
                        'konten' => '<p>Selamat dan sukses kepada kontingen siswa SMP Negeri 3 Ngawen yang berhasil meraih kejuaraan pada Festival dan Lomba Seni Siswa Nasional (FLS2N) serta Olimpiade Olahraga Siswa Nasional (O2SN) tingkat kabupaten.</p><p>Pencapaian ini mencerminkan komitmen kuat sekolah dalam memfasilitasi bakat dan minat pelajar sesuai dengan pilar Profil Pelajar Pancasila yang religius, berprestasi, dan berbudaya.</p>',
                        'tanggal' => now()->subDays(5)->toDateString(),
                        'tampil_di_web' => true,
                        'dibaca' => 98,
                    ]);

                    Berita::create([
                        'academic_year_id' => $curAY?->id,
                        'user_id' => $author->id,
                        'kategori' => 'buku_harian',
                        'judul' => 'Jurnal Guru: Pembelajaran Interaktif Berbasis Eksperimen Sains di Kelas 7',
                        'slug' => 'jurnal-guru-pembelajaran-interaktif-berbasis-eksperimen-sains',
                        'ringkasan' => 'Catatan harian guru mengenai penerapan model project-based learning pada materi ekosistem lingkungan sekitar sekolah.',
                        'konten' => '<p>Hari ini pembelajaran IPA di kelas 7 berlangsung sangat menarik. Siswa diajak melakukan observasi biotik dan abiotik secara langsung di area taman hijau sekolah. Antusiasme siswa sangat tinggi saat mendokumentasikan interaksi makhluk hidup dan mempresentasikannya di depan kelas.</p><p>Metode ini terbukti meningkatkan daya nalar kritis dan kolaborasi antar-siswa secara menyenangkan.</p>',
                        'tanggal' => now()->subDays(2)->toDateString(),
                        'tampil_di_web' => true,
                        'dibaca' => 65,
                    ]);
                }
            }

            // 7. Skema Tabel Rombongan Belajar (Rombel / Kelas)
            if (! Schema::hasTable('rombels')) {
                Schema::create('rombels', function (Blueprint $table) {
                    $table->id();
                    $table->string('nama_rombel', 50)->unique();
                    $table->string('tingkat', 10)->default('7'); // 7, 8, 9
                    $table->unsignedBigInteger('wali_kelas_id')->nullable()->index();
                    $table->unsignedBigInteger('academic_year_id')->nullable()->index();
                    $table->string('ruang', 50)->nullable();
                    $table->text('keterangan')->nullable();
                    $table->timestamps();
                });
            }

            // Sinkronisasi Rombel otomatis dari data siswa yang sudah ada
            if (Schema::hasTable('rombels') && Schema::hasTable('users')) {
                $activeAY = AcademicYear::getActive();
                $existingClasses = User::where('role_id', 3)
                    ->whereNotNull('kelas')
                    ->where('kelas', '!=', '')
                    ->where('kelas', '!=', 'Alumni')
                    ->distinct()
                    ->pluck('kelas');

                foreach ($existingClasses as $cls) {
                    $tingkat = preg_replace('/[^0-9]/', '', $cls) ?: substr($cls, 0, 1);
                    Rombel::firstOrCreate(
                        ['nama_rombel' => $cls],
                        [
                            'tingkat' => $tingkat ?: '7',
                            'academic_year_id' => $activeAY?->id,
                            'keterangan' => 'Rombel '.$cls.' SMPN 3 Ngawen',
                        ]
                    );
                }
            }

            // 8. Kolom tambahan pada tabel subjects (Mata Pelajaran)
            if (Schema::hasTable('subjects')) {
                Schema::table('subjects', function (Blueprint $table) {
                    if (! Schema::hasColumn('subjects', 'kode_mapel')) {
                        $table->string('kode_mapel', 20)->nullable()->after('nama_mapel');
                    }
                    if (! Schema::hasColumn('subjects', 'kelompok')) {
                        $table->string('kelompok', 50)->default('Umum (A)')->after('kode_mapel');
                    }
                    if (! Schema::hasColumn('subjects', 'kkm')) {
                        $table->unsignedInteger('kkm')->default(75)->after('kelompok');
                    }
                    if (! Schema::hasColumn('subjects', 'keterangan')) {
                        $table->text('keterangan')->nullable()->after('kkm');
                    }
                });

                // Auto generate kode mapel jika masih kosong
                $subjectsWithoutCode = Subject::whereNull('kode_mapel')->orWhere('kode_mapel', '')->get();
                foreach ($subjectsWithoutCode as $sub) {
                    $words = explode(' ', trim($sub->nama_mapel));
                    $code = '';
                    if (count($words) === 1) {
                        $code = strtoupper(substr($words[0], 0, 4));
                    } else {
                        foreach ($words as $w) {
                            $code .= strtoupper(substr($w, 0, 1));
                        }
                    }
                    $sub->update(['kode_mapel' => substr($code, 0, 10)]);
                }
            }

            // 9. Skema Tabel Permohonan Informasi & Pengaduan Publik
            if (! Schema::hasTable('permohonan_informasi')) {
                Schema::create('permohonan_informasi', function (Blueprint $table) {
                    $table->id();
                    $table->string('nomor_laporan', 35)->unique()->index();
                    $table->string('nama_lengkap', 100);
                    $table->string('kontak', 100);
                    $table->string('subjek', 150);
                    $table->text('pesan');
                    $table->string('status', 30)->default('pending')->index(); // pending, proses, selesai, ditolak
                    $table->text('tanggapan')->nullable();
                    $table->timestamp('tanggal_tanggapan')->nullable();
                    $table->unsignedBigInteger('petugas_id')->nullable()->index();
                    $table->timestamps();
                });
            }

            // 10. Skema Tabel Pemilihan OSIS (Pilketos)
            if (! Schema::hasTable('osis_elections')) {
                Schema::create('osis_elections', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('academic_year_id')->nullable()->index();
                    $table->string('judul', 200);
                    $table->text('deskripsi')->nullable();
                    $table->string('status', 20)->default('draft')->index(); // draft, berlangsung, selesai
                    $table->boolean('is_active')->default(false)->index();
                    $table->boolean('tampilkan_hasil')->default(false);
                    $table->dateTime('waktu_mulai')->nullable();
                    $table->dateTime('waktu_selesai')->nullable();
                    $table->timestamps();
                });
            }

            if (! Schema::hasTable('osis_candidates')) {
                Schema::create('osis_candidates', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('osis_election_id')->index();
                    $table->unsignedInteger('nomor_urut')->default(1);
                    $table->string('nama_ketua', 120);
                    $table->string('kelas_ketua', 50)->nullable();
                    $table->string('nama_wakil', 120)->nullable();
                    $table->string('kelas_wakil', 50)->nullable();
                    $table->string('foto', 255)->nullable();
                    $table->string('slogan', 200)->nullable();
                    $table->text('visi')->nullable();
                    $table->text('misi')->nullable();
                    $table->timestamps();
                });
            }

            if (! Schema::hasTable('osis_votes')) {
                Schema::create('osis_votes', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('osis_election_id')->index();
                    $table->unsignedBigInteger('osis_candidate_id')->index();
                    $table->unsignedBigInteger('user_id')->index();
                    $table->string('nis_pemilih', 50)->nullable();
                    $table->string('kelas_pemilih', 50)->nullable();
                    $table->timestamp('voted_at')->nullable();
                    $table->timestamps();

                    $table->unique(['osis_election_id', 'user_id'], 'osis_votes_election_user_unique');
                });
            }

            // 11. Skema Tabel Perpustakaan Widya Mandala (Bibliografi, Anggota, Sirkulasi)
            if (! Schema::hasTable('library_books')) {
                Schema::create('library_books', function (Blueprint $table) {
                    $table->id();
                    $table->string('kode_buku', 50)->nullable()->index();
                    $table->string('isbn', 40)->nullable();
                    $table->string('judul', 255);
                    $table->string('pengarang', 150)->nullable();
                    $table->string('penerbit', 150)->nullable();
                    $table->string('tahun_terbit', 10)->nullable();
                    $table->string('kategori', 80)->default('Umum')->index();
                    $table->string('rak', 80)->default('Rak Utama')->index();
                    $table->unsignedInteger('stok')->default(1);
                    $table->string('cover', 255)->nullable();
                    $table->string('file_pdf', 255)->nullable();
                    $table->longText('konten_online')->nullable();
                    $table->text('deskripsi')->nullable();
                    $table->unsignedInteger('dibaca')->default(0);
                    $table->timestamps();
                });
            }

            if (! Schema::hasTable('library_members')) {
                Schema::create('library_members', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('user_id')->unique();
                    $table->string('nomor_anggota', 50)->unique();
                    $table->string('tipe_anggota', 20)->default('siswa')->index(); // siswa | guru
                    $table->string('status', 20)->default('aktif')->index(); // aktif | nonaktif
                    $table->date('tanggal_daftar')->nullable();
                    $table->timestamps();
                });
            }

            if (! Schema::hasTable('library_loans')) {
                Schema::create('library_loans', function (Blueprint $table) {
                    $table->id();
                    $table->string('kode_transaksi', 40)->unique();
                    $table->unsignedBigInteger('library_book_id')->index();
                    $table->unsignedBigInteger('library_member_id')->index();
                    $table->unsignedBigInteger('user_id')->index();
                    $table->date('tanggal_pinjam');
                    $table->date('tanggal_jatuh_tempo');
                    $table->date('tanggal_kembali')->nullable();
                    $table->string('status', 20)->default('dipinjam')->index(); // dipinjam | dikembalikan
                    $table->text('catatan')->nullable();
                    $table->unsignedBigInteger('petugas_id')->nullable();
                    $table->timestamps();
                });
            }

            if (! Schema::hasTable('library_visits')) {
                Schema::create('library_visits', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('user_id')->nullable()->index();
                    $table->string('nama_pengunjung', 150);
                    $table->string('tipe_pengunjung', 30)->default('siswa')->index(); // siswa | guru | tamu
                    $table->string('identitas', 80)->nullable(); // NIS / Kelas / NIP / Instansi
                    $table->string('keperluan', 150)->default('Membaca di Tempat');
                    $table->string('sumber', 20)->default('mandiri'); // mandiri | manual
                    $table->timestamp('visited_at')->nullable()->index();
                    $table->timestamps();
                });
            }

            if (! Schema::hasTable('library_ebook_reads')) {
                Schema::create('library_ebook_reads', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('library_book_id')->index();
                    $table->unsignedBigInteger('user_id')->nullable()->index();
                    $table->string('nama_pembaca', 150);
                    $table->string('tipe_pembaca', 20)->default('siswa')->index(); // siswa | guru | staff
                    $table->string('identitas', 80)->nullable();
                    $table->timestamp('read_at')->nullable()->index();
                    $table->timestamps();
                });
            }

            // Auto-seed Role & Akun Pengelola Perpustakaan Widya Mandala
            if (Schema::hasTable('roles') && Schema::hasTable('users')) {
                $perpusRole = Role::firstOrCreate(['nama_role' => 'perpustakaan']);
                if (! User::where('username', 'widyamandala')->exists()) {
                    $perpusPassword = env('PERPUS_DEFAULT_PASSWORD') ?: Str::random(16);
                    User::create([
                        'username' => 'widyamandala',
                        'name' => 'Pengelola Perpustakaan Widya Mandala',
                        'nama_lengkap' => 'Pengelola Perpustakaan Widya Mandala',
                        'email' => 'widyamandala@smpn3ngawen.sch.id',
                        'password' => $perpusPassword,
                        'token' => null,
                        'role_id' => $perpusRole->id,
                        'status_blokir' => '0',
                    ]);
                }
            }

            // 12. Skema Tabel Layanan Guru (Permintaan Cetak, Persuratan, Informasi TU)
            if (! Schema::hasTable('layanan_guru')) {
                Schema::create('layanan_guru', function (Blueprint $table) {
                    $table->id();
                    $table->string('nomor_layanan', 35)->unique()->index();
                    $table->unsignedBigInteger('user_id')->index();
                    $table->string('jenis_layanan', 30)->index();
                    $table->string('judul', 180);
                    $table->text('deskripsi')->nullable();
                    $table->string('file_lampiran', 255)->nullable();
                    $table->string('nama_file_lampiran', 255)->nullable();
                    $table->unsignedInteger('jumlah_cetak')->nullable();
                    $table->string('perihal_surat', 180)->nullable();
                    $table->string('waktu_surat', 120)->nullable();
                    $table->string('tempat_surat', 180)->nullable();
                    $table->string('status', 30)->default('pending')->index();
                    $table->text('tanggapan_tu')->nullable();
                    $table->string('file_balasan', 255)->nullable();
                    $table->string('nama_file_balasan', 255)->nullable();
                    $table->unsignedBigInteger('petugas_id')->nullable()->index();
                    $table->timestamp('tanggal_tanggapan')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {
            // Abaikan jika database belum siap
        }
    }
}
