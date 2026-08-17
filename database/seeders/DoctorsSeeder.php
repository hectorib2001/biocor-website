<?php

namespace Database\Seeders;

use App\Models\Doctor;
use Illuminate\Database\Seeder;

/**
 * Seeds the two doctors already listed on the public marketing page
 * (routes/web.php's $team array), for local dev/demo purposes.
 */
class DoctorsSeeder extends Seeder
{
    public function run(): void
    {
        $doctors = [
            [
                'first_names' => 'Arturo',
                'paternal_last_name' => 'Barrientos',
                'specialty' => 'Cirujano cardiovascular',
            ],
            [
                'first_names' => 'Luis',
                'paternal_last_name' => 'Renjel',
                'specialty' => 'Cardiólogo · Arritmias',
            ],
        ];

        foreach ($doctors as $doctor) {
            Doctor::firstOrCreate(
                [
                    'first_names' => $doctor['first_names'],
                    'paternal_last_name' => $doctor['paternal_last_name'],
                ],
                [
                    'specialty' => $doctor['specialty'],
                    'active' => true,
                ]
            );
        }
    }
}
