<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['kepala_sekolah', 'tata_usaha'] as $roleName) {
            if (! DB::table('roles')->where('nama_role', $roleName)->exists()) {
                DB::table('roles')->insert(['nama_role' => $roleName]);
            }
        }
    }

    public function down(): void
    {
        DB::table('roles')->whereIn('nama_role', ['kepala_sekolah', 'tata_usaha'])->delete();
    }
};
