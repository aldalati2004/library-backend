<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        DB::transaction(function () {

            $admin = User::where('phone', '0990000001')->first();

            if ($admin) {
                if (! $admin->hasRole('admin')) {
                    throw new \RuntimeException(
                        'Admin phone is already in use.'
                    );
                }

                return;
            }

            $password = config('app.library_admin_password');

            if (! $password) {
                throw new \RuntimeException(
                    'Set LIBRARY_ADMIN_PASSWORD first.'
                );
            }

            $admin = User::create([
                'first_name' => 'System',
                'last_name' => 'Admin',
                'phone' => '0990000001',
                'email' => 'admin@admin.com',
                'password' => $password,
                'preferred_language' => 'ar',
            ]);

            $admin->assignRole('admin');
        });
    }
}
