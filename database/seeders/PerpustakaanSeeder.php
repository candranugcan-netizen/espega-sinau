<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class PerpustakaanSeeder extends Seeder
{
    /**
     * Seeder akun khusus pengelola Perpustakaan Widya Mandala.
     */
    public function run(): void
    {
        $role = Role::firstOrCreate(['nama_role' => 'perpustakaan']);

        User::updateOrCreate(
            ['username' => 'widyamandala'],
            [
                'name' => 'Pengelola Perpustakaan Widya Mandala',
                'nama_lengkap' => 'Pengelola Perpustakaan Widya Mandala',
                'email' => 'widyamandala@smpn3ngawen.sch.id',
                'password' => 'espega2025',
                'token' => 'espega2025',
                'role_id' => $role->id,
                'status_blokir' => '0',
            ]
        );
    }
}
