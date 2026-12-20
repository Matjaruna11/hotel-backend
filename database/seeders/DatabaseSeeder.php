<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@aljabri.com'],
            [
                'name'      => 'مدير النظام - فندق الجابري',
                'password'  => Hash::make('Admin@12345'),
                'role'      => 'admin',
                'is_active' => true,
            ]
        );

        $this->call([
            ServiceSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
            RoomSeeder::class,
        ]);
    }
}
