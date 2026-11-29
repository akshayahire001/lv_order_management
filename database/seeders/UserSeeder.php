<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        User::factory()->customer()->create([
            'name' => 'Customer One',
            'email' => 'customer1@example.com',
            'password' => 'password',
        ]);

        User::factory()->customer()->create([
            'name' => 'Customer Two',
            'email' => 'customer2@example.com',
            'password' => 'password',
        ]);
    }
}
