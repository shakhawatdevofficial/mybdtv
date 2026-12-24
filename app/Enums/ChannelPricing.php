<?php

namespace App\Enums;

enum ChannelPricing: string
{
    case Free = 'free';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Free => 'Free',
            self::Paid => 'Paid',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $pricing): array => ['value' => $pricing->value, 'label' => $pricing->label()],
            self::cases(),
        );
    }
}
