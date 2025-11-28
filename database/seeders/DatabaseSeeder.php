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
        User::factory()->create([
            'name' => 'Jahir',
            'email' => 'jahir@gmail.com',
            'id_user_moodle' => 'moodle_001',
            'ap_paterno' => 'Gómez',
            'ap_materno' => 'Martínez',
            'celular' => '0999999999',
            'cedula' => '1100000000',
        ]);
    }
}
