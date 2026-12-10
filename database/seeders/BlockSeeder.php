<?php

namespace Database\Seeders;

use App\Models\Block;
use Illuminate\Database\Seeder;

class BlockSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tracksByYearAndSemester = [
            1 => [1 => [null], 2 => [null]],
            2 => [1 => [null], 2 => [null]],
            3 => [1 => ['BA', 'NT'], 2 => ['BA', 'NT'], 3 => ['BA', 'NT']],
            4 => [1 => ['BA', 'NT'], 2 => ['BA']],
        ];

        foreach ($tracksByYearAndSemester as $yearLevel => $semesters) {
            foreach ($semesters as $semester => $tracks) {
                foreach ($tracks as $track) {
                    foreach (range(1, 5) as $blockNumber) {
                        Block::firstOrCreate([
                            'program' => 'BSIT',
                            'section' => sprintf('%d%d%02d', $yearLevel, $semester, $blockNumber),
                            'year_level' => $yearLevel,
                            'semester' => $semester,
                            'track' => $track,
                        ]);
                    }
                }
            }
        }
    }
}
