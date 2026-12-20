<?php

namespace Database\Seeders;

use App\Models\ProductiveStageOption;
use Illuminate\Database\Seeder;

class ProductiveStageOptionSeeder extends Seeder
{
    public const array INITIAL_OPTIONS = [
        'APPRENTICESHIP_CONTRACT' => ['name' => 'Contrato de aprendizaje', 'requires_company' => true],
        'INTERNSHIP' => ['name' => 'Pasantía', 'requires_company' => true],
        'PRODUCTIVE_PROJECT' => ['name' => 'Proyecto productivo', 'requires_company' => false],
    ];

    public function run(): void
    {
        foreach (self::INITIAL_OPTIONS as $code => $defaults) {
            ProductiveStageOption::firstOrCreate(['code' => $code], [...$defaults, 'is_active' => true]);
        }
    }
}
