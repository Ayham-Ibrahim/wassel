<?php

namespace Database\Seeders;

use App\Models\OfferDurationOption;
use Illuminate\Database\Seeder;

class OfferDurationOptionSeeder extends Seeder
{
    /**
     * Seed placeholder offer windows. Final values are pending client confirmation (SRS §19)
     * and are editable from the dashboard.
     */
    public function run(): void
    {
        $options = [
            ['label' => '24 ساعة', 'hours' => 24, 'is_default' => false],
            ['label' => '48 ساعة', 'hours' => 48, 'is_default' => true],
            ['label' => '3 أيام', 'hours' => 72, 'is_default' => false],
            ['label' => 'أسبوع', 'hours' => 168, 'is_default' => false],
        ];

        foreach ($options as $sortOrder => $option) {
            OfferDurationOption::firstOrCreate(
                ['hours' => $option['hours']],
                [...$option, 'sort_order' => $sortOrder],
            );
        }
    }
}
