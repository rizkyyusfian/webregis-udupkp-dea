<?php

namespace Database\Seeders;

use App\Domain\Accounts\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $username = (string) env('ADMIN_INITIAL_USERNAME', 'admin_bkdd');
        if (User::where('username', $username)->exists()) {
            return;
        }

        $password = (string) env('ADMIN_INITIAL_PASSWORD', '');
        if ($password === '' && ! app()->environment('testing')) {
            throw new RuntimeException('ADMIN_INITIAL_PASSWORD wajib diisi sebelum menjalankan seeder.');
        }
        User::firstOrCreate(['username' => $username], [
            'name' => (string) env('ADMIN_INITIAL_NAME', 'Administrator BKDD'), 'nip' => null,
            'password' => $password !== '' ? $password : 'Testing!12345', 'peran' => UserRole::Admin,
            'aktif' => true, 'wajib_ganti_password' => true, 'password_diubah_pada' => null,
        ]);
    }
}
