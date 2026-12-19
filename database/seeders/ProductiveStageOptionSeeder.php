<?php

namespace Database\Seeders;

use App\Models\ProductiveStageOption;
use Illuminate\Database\Seeder;

class ProductiveStageOptionSeeder extends Seeder
{
    public function run(): void
    {
        $options = [
            'APPRENTICESHIP_CONTRACT' => ['name' => 'Contrato de aprendizaje', 'requires_company' => true],
            'INTERNSHIP' => ['name' => 'Pasantía', 'requires_company' => true],
            'PRODUCTIVE_PROJECT' => ['name' => 'Proyecto productivo', 'requires_company' => false],
        ];

        foreach ($options as $code => $defaults) {
            ProductiveStageOption::firstOrCreate(['code' => $code], [...$defaults, 'is_active' => true]);
        }
    }
}
