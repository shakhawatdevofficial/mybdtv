<?php

namespace App\Enums;

use App\Models\DgepaySetting;
use App\Models\MoneybagSetting;
use App\Support\DgepayClient;
use App\Support\MoneybagClient;
use App\Support\PaymentClient;
use RuntimeException;

/**
 * The companies that can take payments. Each has its own account and switch in the admin panel.
 */
enum PaymentGateway: string
{
    case Moneybag = 'moneybag';
    case Dgepay = 'dgepay';

    public function label(): string
    {
        return match ($this) {
            self::Moneybag => 'Moneybag',
            self::Dgepay => 'Dgepay',
        };
    }

    /**
     * Get the gateways that a customer can choose for this amount.
     *
     * @return list<self>
     */
    public static function availableFor(int $amount): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $gateway): bool => $amount >= $gateway->minimumAmount() && $gateway->setting()?->is_active === true,
        ));
    }

    /**
     * Get the client of the saved account. It also works while the gateway is off, because payments that have already
     * started must still be checked.
     *
     * @throws RuntimeException when no account is saved.
     */
    public function client(): PaymentClient
    {
        $setting = $this->setting() ?? throw new RuntimeException("The {$this->label()} settings are not saved.");

        return $setting instanceof MoneybagSetting ? new MoneybagClient($setting) : new DgepayClient($setting);
    }

    private function setting(): DgepaySetting|MoneybagSetting|null
    {
        return match ($this) {
            self::Moneybag => MoneybagSetting::current(),
            self::Dgepay => DgepaySetting::current(),
        };
    }

    private function minimumAmount(): int
    {
        return match ($this) {
            self::Moneybag => 10,
            self::Dgepay => 1,
        };
    }
}
