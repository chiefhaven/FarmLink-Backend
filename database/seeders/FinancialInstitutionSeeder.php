<?php

namespace Database\Seeders;

use App\Models\financialInstitution;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FinancialInstitutionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $institutions = [
            [
                'name' => 'National Bank of Malawi',
                'logo_image' => 'financial-institutions/nbm.png',
            ],
            [
                'name' => 'Standard Bank Malawi',
                'logo_image' => 'financial-institutions/standard-bank.png',
            ],
            [
                'name' => 'FDH Bank',
                'logo_image' => 'financial-institutions/fdh.png',
            ],
            [
                'name' => 'NBS Bank',
                'logo_image' => 'financial-institutions/nbs.png',
            ],
        ];

        foreach ($institutions as $institution) {
            \App\Models\FinancialInstitution::create($institution);
        }
    }
}
