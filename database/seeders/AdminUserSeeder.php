<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = trim((string) env('ADMIN_EMAIL', ''));
        $password = (string) env('ADMIN_PASSWORD', '');

        // بدون مشخصات امن، حساب مدیریتی ساخته نمی‌شود.
        if ($email === '' || $password === '') {
            return;
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        if (! $user->exists) {
            $user->name = trim((string) env('ADMIN_NAME', 'مدیر فروشگاه'));
            $user->password = Hash::make($password);
        }

        $user->forceFill(['role' => 'admin'])->save();
    }
}
