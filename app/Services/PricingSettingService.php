<?php

namespace App\Services;

use App\Enums\ExpressPremiumType;
use App\Enums\OrderPriority;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

class PricingSettingService
{
    public const KEY_EXPRESS_PREMIUM_TYPE = 'express_premium_type';

    public const KEY_EXPRESS_PREMIUM_VALUE = 'express_premium_value';

    /**
     * Retrieve the configured Express queue premium settings.
     *
     * @return array{type: ExpressPremiumType, value: float}
     */
    public function getExpressPremiumConfig(): array
    {
        $storedType = Setting::getValue(
            self::KEY_EXPRESS_PREMIUM_TYPE,
            config('washtrack.express_premium_type', ExpressPremiumType::Percentage->value)
        );

        $type = ExpressPremiumType::tryFrom((string) $storedType) ?? ExpressPremiumType::Percentage;

        $storedValue = Setting::getValue(
            self::KEY_EXPRESS_PREMIUM_VALUE,
            config('washtrack.express_premium_value', 25.00)
        );

        $value = max(0.0, round((float) $storedValue, 2));

        return [
            'type' => $type,
            'value' => $value,
        ];
    }

    /**
     * Persist updated Express queue premium settings.
     */
    public function updateExpressPremiumConfig(ExpressPremiumType $type, float $value): void
    {
        $sanitizedValue = max(0.0, round($value, 2));

        DB::transaction(function () use ($type, $sanitizedValue): void {
            Setting::setValue(self::KEY_EXPRESS_PREMIUM_TYPE, $type->value);
            Setting::setValue(self::KEY_EXPRESS_PREMIUM_VALUE, number_format($sanitizedValue, 2, '.', ''));
        });
    }

    /**
     * Calculate the Express queue premium snapshot for a given order priority.
     *
     * @return array{type: ?ExpressPremiumType, rate: float, amount: float}
     */
    public function calculateExpressPremium(OrderPriority $priority, float $baseSubtotal, float $weightKg): array
    {
        if ($priority !== OrderPriority::Express) {
            return [
                'type' => null,
                'rate' => 0.0,
                'amount' => 0.0,
            ];
        }

        $config = $this->getExpressPremiumConfig();
        $amount = $config['type']->calculateAmount($baseSubtotal, $weightKg, $config['value']);

        return [
            'type' => $config['type'],
            'rate' => $config['value'],
            'amount' => $amount,
        ];
    }
}
