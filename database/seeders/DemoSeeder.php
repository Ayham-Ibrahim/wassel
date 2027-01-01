<?php

namespace Database\Seeders;

use App\Enums\AccountType;
use App\Enums\CategoryFieldType;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Enums\WalletTransactionType;
use App\Models\Admin;
use App\Models\Area;
use App\Models\Category;
use App\Models\CategoryFee;
use App\Models\CategoryField;
use App\Models\City;
use App\Models\MerchantProfile;
use App\Models\OfferDurationOption;
use App\Models\ServiceRequest;
use App\Models\ServiceType;
use App\Models\User;
use App\Services\Offers\OfferService;
use App\Services\ServiceRequests\ServiceRequestService;
use App\Services\TopUps\TopUpService;
use App\Services\Wallet\WalletService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

/**
 * Demo accounts, request form fields and service requests for testing the mobile apps.
 *
 * Not part of DatabaseSeeder: run it explicitly with `php artisan db:seed --class=DemoSeeder`.
 * It is safe to run again (nothing is duplicated) and it refuses to run on a production server
 * unless that server is a testing one (OTP_EXPOSE_CODE=true), so it can never reach live data.
 */
class DemoSeeder extends Seeder
{
    public const CUSTOMER_PHONE = '+963990000001';

    public const SECOND_CUSTOMER_PHONE = '+963990000002';

    public const SUSPENDED_CUSTOMER_PHONE = '+963990000009';

    public const VERIFIED_MERCHANT_PHONE = '+963990000011';

    public const MERCHANT_PHONE = '+963990000012';

    public const NEW_MERCHANT_PHONE = '+963990000013';

    public function __construct(
        private readonly ServiceRequestService $serviceRequestService,
        private readonly WalletService $walletService,
        private readonly OfferService $offerService,
        private readonly TopUpService $topUpService,
    ) {}

    public function run(): void
    {
        if (app()->isProduction() && ! config('munaqasa.otp.expose_code')) {
            $this->command?->error('Demo data is only for testing servers (set OTP_EXPOSE_CODE=true). Nothing was seeded.');

            return;
        }

        $this->call([LocationSeeder::class, CategorySeeder::class, OfferDurationOptionSeeder::class]);

        $this->seedCategoryFields();
        $customers = $this->seedCustomers();
        $merchants = $this->seedMerchants();
        $this->seedServiceRequests($customers['sara'], $customers['mohammad']);
        $this->seedWalletsAndOffers($merchants['khaled'], $merchants['omar']);

        $this->command?->table(['account_type', 'phone', 'الحالة'], [
            ['customer', self::CUSTOMER_PHONE, 'سارة: لديها طلبات مفتوحة ومنتهية وملغاة، وعرض على طلب المكيفات'],
            ['customer', self::SECOND_CUSTOMER_PHONE, 'محمد: لديه طلبات مفتوحة، وعرض على طلب نقل الأثاث'],
            ['customer', self::SUSPENDED_CUSTOMER_PHONE, 'حساب معطل (لاختبار 403)'],
            ['merchant', self::VERIFIED_MERCHANT_PHONE, 'تاجر موثق (تكييف، كهرباء)، رصيده 100 نقطة قبل رسوم عرضه'],
            ['merchant', self::MERCHANT_PHONE, 'تاجر غير موثق (نقل أثاث)، رصيده 20 نقطة وطلب شحن قيد المراجعة'],
            ['merchant', self::NEW_MERCHANT_PHONE, 'تاجر جديد بدون ملف تجاري'],
        ]);
    }

    /**
     * Dynamic questions covering every field type, including one tied to a single service type.
     */
    private function seedCategoryFields(): void
    {
        $definitions = [
            'تكييف وتبريد' => [
                ['key' => 'units_count', 'label' => 'عدد الأجهزة', 'type' => CategoryFieldType::Number, 'is_required' => true, 'validation_rules' => ['min' => 1, 'max' => 20], 'placeholder' => 'مثال: 2'],
                ['key' => 'ac_type', 'label' => 'نوع المكيف', 'type' => CategoryFieldType::Select, 'is_required' => true, 'options' => ['سبليت', 'شباك', 'مركزي']],
                ['key' => 'preferred_time', 'label' => 'الوقت المفضل للزيارة', 'type' => CategoryFieldType::Select, 'options' => ['صباحاً', 'ظهراً', 'مساءً']],
                ['key' => 'has_warranty', 'label' => 'هل الجهاز ضمن الكفالة؟', 'type' => CategoryFieldType::Checkbox, 'help_text' => 'فعّل الخيار إذا كان الجهاز ما زال ضمن فترة الضمان'],
            ],
            'سباكة' => [
                ['key' => 'problem_location', 'label' => 'مكان المشكلة', 'type' => CategoryFieldType::Select, 'is_required' => true, 'options' => ['مطبخ', 'حمام', 'سطح', 'أخرى']],
                ['key' => 'problem_details', 'label' => 'وصف إضافي للمشكلة', 'type' => CategoryFieldType::Textarea, 'validation_rules' => ['max' => 500]],
            ],
            'نقل أثاث' => [
                ['key' => 'moving_date', 'label' => 'تاريخ النقل', 'type' => CategoryFieldType::Date, 'is_required' => true],
                ['key' => 'rooms_count', 'label' => 'عدد الغرف', 'type' => CategoryFieldType::Number, 'is_required' => true, 'validation_rules' => ['min' => 1, 'max' => 15]],
                ['key' => 'from_floor', 'label' => 'الطابق الحالي', 'type' => CategoryFieldType::Number, 'validation_rules' => ['min' => 0, 'max' => 30]],
                ['key' => 'has_elevator', 'label' => 'يوجد مصعد', 'type' => CategoryFieldType::Checkbox],
                ['key' => 'destination_city', 'label' => 'المحافظة المقصودة', 'type' => CategoryFieldType::Text, 'is_required' => true, 'service_type' => 'نقل أثاث بين المحافظات', 'validation_rules' => ['max' => 100]],
            ],
            'دهان' => [
                ['key' => 'area_m2', 'label' => 'المساحة التقريبية (م²)', 'type' => CategoryFieldType::Number, 'is_required' => true, 'validation_rules' => ['min' => 5, 'max' => 2000]],
                ['key' => 'rooms', 'label' => 'الأماكن المطلوب دهانها', 'type' => CategoryFieldType::MultiSelect, 'options' => ['غرف نوم', 'صالون', 'مطبخ', 'حمامات', 'ممرات']],
                ['key' => 'paint_type', 'label' => 'نوع الدهان', 'type' => CategoryFieldType::Select, 'options' => ['زيتي', 'مائي', 'بلاستيك']],
            ],
        ];

        foreach ($definitions as $subcategoryName => $fields) {
            $subcategory = $this->subcategory($subcategoryName);

            foreach ($fields as $sortOrder => $field) {
                CategoryField::firstOrCreate(
                    ['category_id' => $subcategory->id, 'key' => $field['key']],
                    [
                        'service_type_id' => isset($field['service_type']) ? $this->serviceType($subcategory, $field['service_type'])->id : null,
                        'label' => $field['label'],
                        'type' => $field['type'],
                        'options' => $field['options'] ?? null,
                        'validation_rules' => $field['validation_rules'] ?? null,
                        'placeholder' => $field['placeholder'] ?? null,
                        'help_text' => $field['help_text'] ?? null,
                        'is_required' => $field['is_required'] ?? false,
                        'sort_order' => $sortOrder,
                        'is_active' => true,
                    ],
                );
            }
        }
    }

    /**
     * @return array{sara: User, mohammad: User}
     */
    private function seedCustomers(): array
    {
        $suspended = $this->account(AccountType::Customer, self::SUSPENDED_CUSTOMER_PHONE, 'حساب معطل للتجربة');

        if ($suspended->isActive()) {
            $suspended->forceFill([
                'status' => UserStatus::Suspended,
                'suspended_at' => now(),
                'suspension_reason' => 'حساب تجريبي معطل لاختبار رسالة تعطيل الحساب',
            ])->save();
        }

        return [
            'sara' => $this->account(AccountType::Customer, self::CUSTOMER_PHONE, 'سارة الخطيب'),
            'mohammad' => $this->account(AccountType::Customer, self::SECOND_CUSTOMER_PHONE, 'محمد العلي'),
        ];
    }

    /**
     * @return array{khaled: User, omar: User}
     */
    private function seedMerchants(): array
    {
        $damascus = $this->city('دمشق');
        $rifDimashq = $this->city('ريف دمشق');

        $khaled = $this->account(AccountType::Merchant, self::VERIFIED_MERCHANT_PHONE, 'خالد يوسف');
        $this->merchantProfile(
            $khaled,
            [
                'business_name' => 'مؤسسة النسيم للتكييف',
                'owner_name' => 'خالد يوسف',
                'business_type' => 'صيانة وتركيب',
                'description' => 'صيانة وتركيب جميع أنواع المكيفات والتمديدات الكهربائية مع كفالة على العمل.',
                'city_id' => $damascus->id,
                'area_id' => $this->area($damascus, 'المزة')->id,
                'address' => 'المزة، شارع الفيلات الغربية',
                'contact_phone' => self::VERIFIED_MERCHANT_PHONE,
                'whatsapp' => self::VERIFIED_MERCHANT_PHONE,
            ],
            ['تكييف وتبريد', 'كهرباء'],
            VerificationStatus::Verified,
        );

        $omar = $this->account(AccountType::Merchant, self::MERCHANT_PHONE, 'عمر حداد');
        $this->merchantProfile(
            $omar,
            [
                'business_name' => 'شركة الأمانة لنقل الأثاث',
                'owner_name' => 'عمر حداد',
                'business_type' => 'نقل وشحن',
                'description' => 'نقل أثاث داخل دمشق وبين المحافظات مع الفك والتركيب والتغليف.',
                'city_id' => $rifDimashq->id,
                'area_id' => $this->area($rifDimashq, 'جرمانا')->id,
                'address' => 'جرمانا، الساحة الرئيسية',
                'contact_phone' => self::MERCHANT_PHONE,
                'whatsapp' => null,
            ],
            ['نقل أثاث'],
            VerificationStatus::NotVerified,
        );

        $this->account(AccountType::Merchant, self::NEW_MERCHANT_PHONE, 'تاجر جديد');

        return ['khaled' => $khaled, 'omar' => $omar];
    }

    /**
     * Opening balances, a custom fee on air conditioning, one offer from each merchant and a pending top-up.
     * Balances use idempotency keys and offers are skipped when they exist, so re-running changes nothing.
     */
    private function seedWalletsAndOffers(User $khaled, User $omar): void
    {
        CategoryFee::firstOrCreate(
            ['category_id' => $this->subcategory('تكييف وتبريد')->id],
            ['offer_fee_points' => 2, 'selection_fee_points' => 10, 'is_active' => true],
        );

        $this->walletService->credit($khaled, 100, WalletTransactionType::AdminCredit, description: 'رصيد افتتاحي تجريبي', idempotencyKey: "demo:opening_balance:{$khaled->id}");
        $this->walletService->credit($omar, 20, WalletTransactionType::AdminCredit, description: 'رصيد افتتاحي تجريبي', idempotencyKey: "demo:opening_balance:{$omar->id}");

        $this->offerOn($khaled, 'صيانة مكيفين سبليت لا يبردان', [
            'amount' => 350000,
            'execution_days' => 1,
            'description' => 'تنظيف كامل للمكيفين مع فحص التسريب وتعبئة الغاز، وكفالة شهر على العمل.',
            'terms' => 'قطع التبديل إن وجدت على حساب العميل بعد موافقته.',
        ]);

        $this->offerOn($omar, 'نقل أثاث منزل من جرمانا إلى حمص', [
            'amount' => 2500000,
            'execution_days' => 1,
            'description' => 'نقل بسيارة مغلقة مع 4 عمال، يشمل الفك والتركيب والتغليف بالنايلون والكرتون.',
        ]);

        if (! $omar->topUpRequests()->exists() && $proof = $this->demoImages(1)[0] ?? null) {
            $this->topUpService->submit($omar, ['amount_paid' => 100000, 'payment_reference' => 'SC-DEMO-0001', 'notes' => 'طلب شحن تجريبي'], $proof);
        }
    }

    /**
     * @param  array{amount: int, execution_days: int, description: string, terms?: string}  $data
     */
    private function offerOn(User $merchant, string $requestTitle, array $data): void
    {
        $serviceRequest = ServiceRequest::openForOffers()->where('title', $requestTitle)->first();

        if (! $serviceRequest || $merchant->offers()->where('service_request_id', $serviceRequest->id)->exists()) {
            return;
        }

        $this->offerService->submit($merchant, $serviceRequest, $data);
    }

    /**
     * Open requests across categories and cities for the merchant feed, plus closed ones for "my requests".
     * Requests are created once per customer, through the same service the API uses.
     */
    private function seedServiceRequests(User $sara, User $mohammad): void
    {
        $admin = Admin::query()->orderBy('id')->first();
        $damascus = $this->city('دمشق');
        $rifDimashq = $this->city('ريف دمشق');
        $aleppo = $this->city('حلب');
        $homs = $this->city('حمص');

        if (! $sara->serviceRequests()->exists()) {
            $this->publish($sara, 'تكييف وتبريد', 'صيانة مكيف', $damascus, 'المزة', hoursAgo: 1, durationHours: 48, images: 2, attributes: [
                'title' => 'صيانة مكيفين سبليت لا يبردان',
                'description' => 'المكيفان يعملان لكن التبريد ضعيف جداً، أعتقد أنهما بحاجة تنظيف وتعبئة غاز.',
                'address_details' => 'شارع الشيخ سعد، بناء 12، الطابق الثالث',
                'latitude' => 33.5011, 'longitude' => 36.2489, 'is_urgent' => true,
                'answers' => ['units_count' => 2, 'ac_type' => 'سبليت', 'preferred_time' => 'مساءً', 'has_warranty' => false],
            ]);

            $this->publish($sara, 'سباكة', 'كشف تسريب مياه', $damascus, 'المالكي', hoursAgo: 5, durationHours: 72, images: 1, attributes: [
                'title' => 'تسريب مياه في سقف الحمام',
                'description' => 'يوجد بقعة رطوبة تكبر في سقف الحمام، الجيران في الطابق العلوي لا يعانون من مشكلة.',
                'answers' => ['problem_location' => 'حمام', 'problem_details' => 'ظهرت المشكلة منذ أسبوع تقريباً'],
            ]);

            $this->publish($sara, 'تنظيف منازل', 'تنظيف بعد الإكساء', $homs, 'الإنشاءات', hoursAgo: 23, durationHours: 24, attributes: [
                'title' => 'تنظيف شقة بعد الإكساء',
                'description' => 'شقة 120 متر انتهى إكساؤها، تحتاج تنظيف كامل للأرضيات والنوافذ والمطبخ.',
            ]);

            $expired = $this->publish($sara, 'تنظيف سجاد وكنب', 'غسيل سجاد', $damascus, 'البرامكة', hoursAgo: 30, durationHours: 24, attributes: [
                'title' => 'غسيل 4 سجادات',
                'description' => 'أربع سجادات بأحجام مختلفة، المطلوب استلامها وتسليمها من المنزل.',
            ]);
            $this->serviceRequestService->closeOffersWindow($expired);

            if ($admin) {
                $cancelled = $this->publish($sara, 'كهرباء', 'تركيب إنارة', $damascus, 'أبو رمانة', hoursAgo: 10, durationHours: 48, attributes: [
                    'title' => 'تركيب ثريا في الصالون',
                    'description' => 'ثريا كبيرة تحتاج تركيب على سقف ارتفاعه 3.5 متر.',
                ]);
                $this->serviceRequestService->cancelByAdmin($admin, $cancelled, 'طلب تجريبي ملغى من الإدارة لاختبار حالة الإلغاء');
            }
        }

        if (! $mohammad->serviceRequests()->exists()) {
            $this->publish($mohammad, 'نقل أثاث', 'نقل أثاث بين المحافظات', $rifDimashq, 'جرمانا', hoursAgo: 2, durationHours: 168, attributes: [
                'title' => 'نقل أثاث منزل من جرمانا إلى حمص',
                'description' => 'أثاث منزل كامل: غرفتي نوم وصالون ومطبخ، يحتاج فك وتركيب الخزائن.',
                'answers' => ['moving_date' => now()->addDays(10)->toDateString(), 'rooms_count' => 4, 'from_floor' => 3, 'has_elevator' => false, 'destination_city' => 'حمص'],
            ]);

            $this->publish($mohammad, 'دهان', 'دهان شقة كاملة', $damascus, 'كفرسوسة', hoursAgo: 8, durationHours: 72, images: 1, attributes: [
                'title' => 'دهان شقة 150 متر',
                'description' => 'دهان كامل للشقة مع معالجة بعض التشققات البسيطة في الجدران.',
                'answers' => ['area_m2' => 150, 'rooms' => ['غرف نوم', 'صالون', 'ممرات'], 'paint_type' => 'بلاستيك'],
            ]);

            $this->publish($mohammad, 'كهرباء', 'تمديد شقة', $aleppo, 'الفرقان', hoursAgo: 12, durationHours: 48, attributes: [
                'title' => 'تمديد كهرباء كامل لشقة على العظم',
                'description' => 'شقة 3 غرف تحتاج تمديد كامل مع اللوحة الرئيسية والمآخذ والإنارة.',
                'is_urgent' => true,
            ]);
        }
    }

    /**
     * Publish a request as if it was created the given number of hours ago.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function publish(User $customer, string $subcategoryName, string $serviceTypeName, City $city, ?string $areaName, int $hoursAgo, int $durationHours, array $attributes, int $images = 0): ServiceRequest
    {
        $subcategory = $this->subcategory($subcategoryName);
        $durationOption = OfferDurationOption::firstOrCreate(['hours' => $durationHours], ['label' => "{$durationHours} ساعة", 'is_active' => true]);

        Carbon::setTestNow(now()->subHours($hoursAgo));

        try {
            return $this->serviceRequestService->createAndPublish($customer, [
                'category_id' => $subcategory->id,
                'service_type_id' => $this->serviceType($subcategory, $serviceTypeName)->id,
                'city_id' => $city->id,
                'area_id' => $areaName ? $this->area($city, $areaName)->id : null,
                'offer_duration_option_id' => $durationOption->id,
                ...$attributes,
            ], $this->demoImages($images));
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * Plain coloured placeholder pictures, generated locally so the seeder needs no network access.
     *
     * @return array<int, UploadedFile>
     */
    private function demoImages(int $count): array
    {
        if ($count === 0 || ! function_exists('imagecreatetruecolor')) {
            return [];
        }

        $palette = [[46, 134, 193], [39, 174, 96], [211, 84, 0], [142, 68, 173]];
        $images = [];

        for ($index = 0; $index < $count; $index++) {
            $image = imagecreatetruecolor(800, 600);
            [$red, $green, $blue] = $palette[$index % count($palette)];
            imagefill($image, 0, 0, imagecolorallocate($image, $red, $green, $blue));

            $path = tempnam(sys_get_temp_dir(), 'demo').'.jpg';
            imagejpeg($image, $path, 80);
            imagedestroy($image);

            $images[] = new UploadedFile($path, "demo-{$index}.jpg", 'image/jpeg', null, true);
        }

        return $images;
    }

    private function account(AccountType $accountType, string $phone, string $name): User
    {
        $user = User::withTrashed()->firstOrNew(['account_type' => $accountType, 'phone' => $phone]);

        if (! $user->exists || $user->trashed()) {
            $user->fill([
                'name' => $name,
                'phone_verified_at' => now(),
                'terms_accepted_at' => now(),
            ]);
            $user->deleted_at = null;
            $user->save();
        }

        return $user->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, string>  $categoryNames
     */
    private function merchantProfile(User $merchant, array $attributes, array $categoryNames, VerificationStatus $verificationStatus): void
    {
        $profile = MerchantProfile::firstOrCreate(['user_id' => $merchant->id], $attributes);

        if ($profile->wasRecentlyCreated) {
            $profile->forceFill([
                'verification_status' => $verificationStatus,
                'verified_at' => $verificationStatus === VerificationStatus::Verified ? now() : null,
            ])->save();

            $profile->categories()->sync(Category::sub()->whereIn('name', $categoryNames)->pluck('id'));
        }
    }

    private function subcategory(string $name): Category
    {
        return Category::sub()->where('name', $name)->firstOrFail();
    }

    private function serviceType(Category $subcategory, string $name): ServiceType
    {
        return ServiceType::where('category_id', $subcategory->id)->where('name', $name)->firstOrFail();
    }

    private function city(string $name): City
    {
        return City::where('name', $name)->firstOrFail();
    }

    private function area(City $city, string $name): Area
    {
        return Area::where('city_id', $city->id)->where('name', $name)->firstOrFail();
    }
}
