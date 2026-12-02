<?php

namespace Database\Seeders;

use App\Models\Field;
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
        User::factory()->admin()->create([
            'name' => 'Admin Futsal',
            'email' => 'admin@futsal.test',
            'password' => 'password',
        ]);

        User::factory()->customer()->create([
            'name' => 'Customer Futsal',
            'email' => 'customer@futsal.test',
            'password' => 'password',
        ]);

        $fields = [
            [
                'name' => 'Lapangan Futsal A',
                'type' => 'Sintetis',
                'price_per_hour' => 100000,
            ],
            [
                'name' => 'Lapangan Futsal B',
                'type' => 'Vinyl',
                'price_per_hour' => 150000,
            ],
            [
                'name' => 'Lapangan Futsal C',
                'type' => 'Rumput Sintetis',
                'price_per_hour' => 125000,
            ],
        ];

        foreach ($fields as $field) {
            Field::factory()->create($field);
        }
    }
}
