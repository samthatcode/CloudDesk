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
        User::factory()->create([
            'name' => 'Platform Admin',
            'email' => 'version.control.dev@gmail.com',
            'password' => Hash::make('12345'),
            'is_platform_admin' => true,
        ]);

        $this->call([
            ModuleSeeder::class,
            OrganizationSeeder::class
        ]);
    }
}
