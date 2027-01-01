<?php

namespace App\Services\Settings;

use App\Http\Requests\ApiFormRequest;
use App\Models\Admin;
use App\Models\SystemSetting;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Reads and updates the admin-editable platform settings (AD-22).
 *
 * Every editable key is declared in DEFINITIONS with its validation rules and whether the apps may read it.
 */
class SettingService
{
    private const CACHE_KEY = 'system_settings';

    /**
     * @var array<string, array{rules: array<int, string>, public: bool, group: string, description: string}>
     */
    public const DEFINITIONS = [
        'support.phone' => [
            'rules' => ['nullable', 'string', 'regex:'.ApiFormRequest::PHONE_REGEX],
            'public' => true,
            'group' => 'support',
            'description' => 'رقم هاتف الدعم الفني',
        ],
        'support.whatsapp' => [
            'rules' => ['nullable', 'string', 'regex:'.ApiFormRequest::PHONE_REGEX],
            'public' => true,
            'group' => 'support',
            'description' => 'رقم واتساب الدعم الفني',
        ],
        'support.email' => [
            'rules' => ['nullable', 'string', 'email', 'max:255'],
            'public' => true,
            'group' => 'support',
            'description' => 'البريد الإلكتروني للدعم الفني',
        ],
        'fees.default_offer_fee_points' => [
            'rules' => ['required', 'integer', 'between:0,100000'],
            'public' => false,
            'group' => 'fees',
            'description' => 'رسوم تقديم العرض الافتراضية بالنقاط (للتصنيفات بلا رسوم مخصصة)',
        ],
        'fees.default_selection_fee_points' => [
            'rules' => ['required', 'integer', 'between:0,100000'],
            'public' => false,
            'group' => 'fees',
            'description' => 'رسوم اختيار العرض الافتراضية بالنقاط (للتصنيفات بلا رسوم مخصصة)',
        ],
        'top_up.shamcash_account' => [
            'rules' => ['nullable', 'string', 'max:100'],
            'public' => true,
            'group' => 'top_up',
            'description' => 'رقم أو معرف حساب ShamCash لاستقبال دفعات الشحن',
        ],
        'top_up.instructions' => [
            'rules' => ['nullable', 'string', 'max:2000'],
            'public' => true,
            'group' => 'top_up',
            'description' => 'تعليمات الدفع التي تظهر للتاجر قبل طلب الشحن',
        ],
        'requests.max_attachments' => [
            'rules' => ['required', 'integer', 'between:1,10'],
            'public' => true,
            'group' => 'requests',
            'description' => 'الحد الأقصى لعدد صور ومرفقات الطلب',
        ],
    ];

    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => SystemSetting::pluck('value', 'key')->all());
    }

    /**
     * Settings the customer and merchant apps may read.
     *
     * @return array<string, mixed>
     */
    public function publicSettings(): array
    {
        $publicKeys = array_keys(array_filter(self::DEFINITIONS, fn (array $definition) => $definition['public']));

        return array_intersect_key($this->all(), array_flip($publicKeys));
    }

    /**
     * Update the given settings, auditing each value that actually changed.
     *
     * @param  array<string, mixed>  $values  Flat array keyed by setting key.
     */
    public function update(Admin $admin, array $values): void
    {
        DB::transaction(function () use ($admin, $values): void {
            foreach (array_intersect_key($values, self::DEFINITIONS) as $key => $value) {
                $setting = SystemSetting::firstOrNew(['key' => $key], [
                    'group' => self::DEFINITIONS[$key]['group'],
                    'description' => self::DEFINITIONS[$key]['description'],
                ]);

                if ($setting->exists && $setting->value === $value) {
                    continue;
                }

                $oldValue = $setting->value;
                $setting->fill(['value' => $value, 'updated_by_admin_id' => $admin->id])->save();

                $this->auditLogger->record($admin, 'system_setting.updated', $setting, ['value' => $oldValue], ['value' => $value]);
            }
        });

        Cache::forget(self::CACHE_KEY);
    }
}
