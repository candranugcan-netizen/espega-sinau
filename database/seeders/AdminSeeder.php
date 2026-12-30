<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * Seeder akun khusus Admin.
     */
    public function run(): void
    {
        $role = Role::firstOrCreate(['nama_role' => 'admin']);

        if (User::where('username', 'admin@smpn3ngawen.web.id')->exists()) {
            $this->command?->info('Akun admin sudah ada, melewati pembuatan ulang.');

            return;
        }

        $configuredPassword = env('ADMIN_DEFAULT_PASSWORD');
        $isGenerated = empty($configuredPassword);
        $password = $isGenerated ? Str::random(16) : (string) $configuredPassword;

        User::create([
            'username' => 'admin@smpn3ngawen.web.id',
            'name' => 'Admin Espega Ngawen',
            'nama_lengkap' => 'Super Admin SMP N 3 Ngawen',
            'email' => 'admin@smpn3ngawen.web.id',
            'password' => $password,
            'token' => null,
            'role_id' => $role->id,
            'status_blokir' => '0',
        ]);

        if ($isGenerated && $this->command) {
            $this->command->warn("Password acak dibuat untuk admin: {$password} (segera ubah setelah login atau atur ADMIN_DEFAULT_PASSWORD di .env).");
        }
    }
}
