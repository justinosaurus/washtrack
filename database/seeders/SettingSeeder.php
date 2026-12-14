<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\PricingSettingService;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Seed default shop pricing settings without overwriting admin changes.
     */
    public function run(): void
    {
        Setting::query()->firstOrCreate(
            ['key' => PricingSettingService::KEY_EXPRESS_PREMIUM_TYPE],
            ['value' => (string) config('washtrack.express_premium_type', 'percentage')]
        );

        Setting::query()->firstOrCreate(
            ['key' => PricingSettingService::KEY_EXPRESS_PREMIUM_VALUE],
            ['value' => number_format((float) config('washtrack.express_premium_value', 25.00), 2, '.', '')]
        );
    }
}
