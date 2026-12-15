<?php

namespace Database\Seeders;

use App\Models\NumberingRange;
use Illuminate\Database\Seeder;

class NumberingRangeSeeder extends Seeder
{
    public function run(): void
    {
        NumberingRange::firstOrCreate(
            [
                'document_type' => 'order',
                'prefix' => 'PED-',
            ],
            [
                'start_number' => 1,
                'end_number' => 999999,
                'current_number' => 0,
                'start_date' => now()->toDateString(),
                'end_date' => null,
                'is_active' => true,
            ]
        );

        NumberingRange::firstOrCreate(
            [
                'document_type' => 'invoice',
                'prefix' => 'FV-',
            ],
            [
                'start_number' => 1,
                'end_number' => 999999,
                'current_number' => 0,
                'start_date' => now()->toDateString(),
                'end_date' => null,
                'is_active' => true,
            ]
        );
    }
}