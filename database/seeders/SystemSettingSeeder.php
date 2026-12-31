<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use App\Services\Settings\SettingService;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    /**
     * Default values for the settings declared in SettingService::DEFINITIONS.
     *
     * @var array<string, mixed>
     */
    private const DEFAULTS = [
        'requests.max_attachments' => 5,
    ];

    /**
     * Seed every declared setting, keeping values an admin has already changed.
     */
    public function run(): void
    {
        foreach (SettingService::DEFINITIONS as $key => $definition) {
            SystemSetting::firstOrCreate(['key' => $key], [
                'value' => self::DEFAULTS[$key] ?? null,
                'group' => $definition['group'],
                'description' => $definition['description'],
            ]);
        }
    }
}
