<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Reseller = 'reseller';
    case Isp = 'isp';
    case User = 'user';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Reseller => 'Reseller',
            self::Isp => 'ISP',
            self::User => 'User',
        };
    }

    /**
     * Get the name of the route this role lands on after signing in. Viewers go straight to the player.
     */
    public function dashboardRoute(): string
    {
        return $this === self::User ? 'user.live' : $this->value.'.dashboard';
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $role): array => ['value' => $role->value, 'label' => $role->label()],
            self::cases(),
        );
    }
}
