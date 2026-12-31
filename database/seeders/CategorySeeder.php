<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed sample main categories, subcategories and service types.
     * The final catalogue is managed by the admin from the dashboard.
     */
    public function run(): void
    {
        $catalogue = [
            'صيانة منزلية' => [
                'كهرباء' => ['تمديد شقة', 'تركيب إنارة', 'صيانة لوحة كهرباء'],
                'سباكة' => ['تركيب سخان', 'كشف تسريب مياه', 'تركيب أدوات صحية'],
                'تكييف وتبريد' => ['تركيب مكيف', 'صيانة مكيف', 'شحن غاز مكيف'],
            ],
            'نقل وشحن' => [
                'نقل أثاث' => ['نقلة سوزوكي داخل دمشق', 'نقل أثاث بين المحافظات', 'فك وتركيب أثاث'],
            ],
            'إكساء وديكور' => [
                'دهان' => ['دهان شقة كاملة', 'دهان غرفة'],
                'بلاط وسيراميك' => ['تبليط أرضيات', 'تركيب سيراميك جدران'],
            ],
            'تنظيف' => [
                'تنظيف منازل' => ['تنظيف شقة', 'تنظيف بعد الإكساء'],
                'تنظيف سجاد وكنب' => ['غسيل سجاد', 'تنظيف كنب'],
            ],
        ];

        $mainSortOrder = 0;

        foreach ($catalogue as $mainName => $subcategories) {
            $main = Category::firstOrCreate(
                ['name' => $mainName, 'parent_id' => null],
                ['sort_order' => $mainSortOrder++],
            );

            $subSortOrder = 0;

            foreach ($subcategories as $subName => $serviceTypes) {
                $sub = $main->children()->firstOrCreate(['name' => $subName], ['sort_order' => $subSortOrder++]);

                foreach ($serviceTypes as $serviceSortOrder => $serviceName) {
                    $sub->serviceTypes()->firstOrCreate(['name' => $serviceName], ['sort_order' => $serviceSortOrder]);
                }
            }
        }
    }
}
