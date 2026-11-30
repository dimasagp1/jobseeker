<?php

namespace Database\Seeders;

use App\Models\ReferenceType;
use Illuminate\Database\Seeder;

class ReferenceTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'name' => 'Atasan Sebelumnya',
                'slug' => 'atasan-sebelumnya',
                'description' => 'Atasan langsung atau pimpinan dari tempat kerja sebelumnya.',
                'is_active' => true,
            ],
        ];

        foreach ($types as $type) {
            ReferenceType::firstOrCreate(
                ['slug' => $type['slug']],
                $type
            );
        }
    }
}

