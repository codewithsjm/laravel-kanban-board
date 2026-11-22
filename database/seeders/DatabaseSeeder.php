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
        // Pamoja Digital, a small agency in Dar es Salaam. Everyone's password is "password".
        $team = [
            'Neema Mushi' => 'neema@ubao.test',
            'Daudi Kweka' => 'daudi@ubao.test',
            'Halima Said' => 'halima@ubao.test',
            'Joseph Massawe' => 'joseph@ubao.test',
            'Rehema Mbwana' => 'rehema@ubao.test',
            'Salma Ngowi' => 'salma@ubao.test',
            'Elia Mrisho' => 'elia@ubao.test',
        ];

        foreach ($team as $name => $email) {
            User::factory()->create(['name' => $name, 'email' => $email]);
        }
    }
}
