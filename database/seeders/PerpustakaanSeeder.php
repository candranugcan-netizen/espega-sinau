<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PerpustakaanSeeder extends Seeder
{
    /**
     * Seeder akun khusus pengelola Perpustakaan Widya Mandala.
     */
    public function run(): void
    {
        $role = Role::firstOrCreate(['nama_role' => 'perpustakaan']);

        if (User::where('username', 'widyamandala')->exists()) {
            $this->command?->info('Akun widyamandala sudah ada, melewati pembuatan ulang.');

            return;
        }

        $configuredPassword = env('PERPUS_DEFAULT_PASSWORD');
        $isGenerated = empty($configuredPassword);
        $password = $isGenerated ? Str::random(16) : (string) $configuredPassword;

        User::create([
            'username' => 'widyamandala',
            'name' => 'Pengelola Perpustakaan Widya Mandala',
            'nama_lengkap' => 'Pengelola Perpustakaan Widya Mandala',
            'email' => 'widyamandala@smpn3ngawen.sch.id',
            'password' => $password,
            'token' => null,
            'role_id' => $role->id,
            'status_blokir' => '0',
        ]);

        if ($isGenerated && $this->command) {
            $this->command->warn("Password acak dibuat untuk widyamandala: {$password} (segera ubah setelah login atau atur PERPUS_DEFAULT_PASSWORD di .env).");
        }
    }
}
