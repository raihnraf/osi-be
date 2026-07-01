<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate([
            'email' => 'admin@ptouji.co.id',
        ], [
            'name' => 'Budi Santoso',
            'role' => User::ROLE_ADMIN,
            'password' => 'password',
            'email_verified_at' => now(),
        ]);

        $this->call([
            DepartmentSeeder::class,
            EmployeeSeeder::class,
        ]);
    }
}
