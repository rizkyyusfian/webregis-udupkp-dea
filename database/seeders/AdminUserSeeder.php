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
        $password = (string) env('ADMIN_INITIAL_PASSWORD', '');
        if ($password === '' && ! app()->environment('testing')) {
            throw new RuntimeException('ADMIN_INITIAL_PASSWORD wajib diisi sebelum menjalankan seeder.');
        }
        User::updateOrCreate(['username' => (string) env('ADMIN_INITIAL_USERNAME', 'admin_bkdd')], [
            'name' => (string) env('ADMIN_INITIAL_NAME', 'Administrator BKDD'), 'nip' => null,
            'password' => $password !== '' ? $password : 'Testing!12345', 'role' => UserRole::Admin,
            'is_active' => true, 'must_change_password' => true, 'password_changed_at' => null,
        ]);
    }
}
