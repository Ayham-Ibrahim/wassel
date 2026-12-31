<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    /**
     * Seed the initial cities and areas. The admin manages these afterwards.
     */
    public function run(): void
    {
        $locations = [
            'دمشق' => ['المزة', 'المالكي', 'أبو رمانة', 'كفرسوسة', 'المهاجرين', 'باب توما', 'الميدان', 'ركن الدين', 'البرامكة', 'القصاع'],
            'ريف دمشق' => ['جرمانا', 'صحنايا', 'قدسيا', 'دمر', 'التل', 'المعضمية'],
            'حلب' => ['الفرقان', 'الشهباء', 'الجميلية', 'السبيل', 'الموكامبو'],
            'حمص' => ['الإنشاءات', 'الوعر', 'الحمراء', 'عكرمة'],
            'حماة' => [],
            'اللاذقية' => ['الزراعة', 'المشروع العاشر', 'الشيخ ضاهر'],
            'طرطوس' => [],
            'السويداء' => [],
            'درعا' => [],
            'دير الزور' => [],
            'الحسكة' => [],
            'الرقة' => [],
            'إدلب' => [],
            'القنيطرة' => [],
        ];

        $citySortOrder = 0;

        foreach ($locations as $cityName => $areaNames) {
            $city = City::firstOrCreate(['name' => $cityName], ['sort_order' => $citySortOrder++]);

            foreach ($areaNames as $areaSortOrder => $areaName) {
                $city->areas()->firstOrCreate(['name' => $areaName], ['sort_order' => $areaSortOrder]);
            }
        }
    }
}
