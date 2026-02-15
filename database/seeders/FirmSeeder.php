<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FirmSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        \App\Models\Firm::create([
            'name' => 'Constructii Alpha SRL',
            'cui' => '12345678',
            'location' => 'Strada Victoriei 10, Bucharest',
            'has_website' => false,
            'contacts_json' => ['email' => true, 'phone' => false],
            'score' => 8,
            'fetched_at' => now(),
        ]);

        \App\Models\Firm::create([
            'name' => 'Soft Web Tech SRL',
            'cui' => '87654321',
            'location' => 'Bulevardul Unirii 5, Cluj-Napoca',
            'has_website' => true,
            'website_url' => 'https://softweb.ro',
            'website_age' => 5,
            'contacts_json' => ['email' => true, 'phone' => true],
            'score' => 2,
            'fetched_at' => now(),
        ]);
    }
}
