<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // تحقق إنو الأدمن مو موجود مسبقًا
        if (!User::where('role', 'admin')->exists()) {
            User::create([
                'first_name' => 'Admin',
                'last_name' => 'System',
                'phone' => '0999999999',
                'email' => 'admin@admin.com',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'status' => 'approved',
                'date_of_birth' => '1990-01-01',
                'profile_photo' => 'default.png',
                'id_photo' => 'default.png',
                'id_photo2' => 'default.png',
            ]);
        }
    }
}
