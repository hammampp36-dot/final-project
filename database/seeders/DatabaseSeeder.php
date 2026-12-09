<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(CropSeeder::class);

        // Administrator Agrismart
        $admin = User::firstOrNew(['email' => 'admin@agrismart.id']);
        $admin->fill([
            'name' => 'Administrator Agrismart',
            'password' => bcrypt('password'),
        ]);
        $admin->role = User::ROLE_ADMIN;
        $admin->email_verified_at = now();
        $admin->save();

        // Petani Mitra (User)
        $farmer = User::firstOrNew(['email' => 'petani@agrismart.id']);
        $farmer->fill([
            'name' => 'Petani Pintar',
            'password' => bcrypt('password'),
        ]);
        $farmer->role = User::ROLE_USER;
        $farmer->email_verified_at = now();
        $farmer->save();
    }
}
