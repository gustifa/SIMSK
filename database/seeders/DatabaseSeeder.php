<?php

namespace Database\Seeders;

use App\Models\{AcademicYear, Major, Program, Role, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles SMK
        $roles = ['admin', 'wakil', 'guru', 'siswa', 'piket', 'alumni', 'ortu', 'dudi'];
        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        // 2. Super Admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@smk.sch.id'],
            ['name' => 'Administrator SIMS', 'phone' => '6281200000001', 'password' => Hash::make('password')]
        );
        $admin->assignRole('admin');

        // 3. Tahun Ajaran Aktif
        AcademicYear::firstOrCreate(
            ['name' => '2026/2027', 'semester' => 'ganjil'],
            ['is_active' => true]
        );

        // 4. Program Keahlian & Konsentrasi Keahlian (Jurusan)
        $tik = Program::firstOrCreate(['code' => 'TIK'], ['name' => 'Pengembangan Perangkat Lunak dan Gim']);
        $otomotif = Program::firstOrCreate(['code' => 'OTO'], ['name' => 'Teknik Otomotif']);

        Major::firstOrCreate(['code' => 'RPL'], ['program_id' => $tik->id, 'name' => 'Rekayasa Perangkat Lunak']);
        Major::firstOrCreate(['code' => 'TKJ'], ['program_id' => $tik->id, 'name' => 'Teknik Komputer dan Jaringan']);
        Major::firstOrCreate(['code' => 'TKR'], ['program_id' => $otomotif->id, 'name' => 'Teknik Kendaraan Ringan']);
    }
}