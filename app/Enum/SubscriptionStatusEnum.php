<?php

namespace App\Enum;


enum SubscriptionStatusEnum: string
{
    case PENDING = 'pending';
    case ACTIVE = 'active';
    case CANCELLED = 'cancelled';
    case PAUSED = 'paused';
    case EXPIRED = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pending',
            self::ACTIVE => 'Active',
            self::CANCELLED => 'Cancelled',
            self::PAUSED => 'Paused',
            self::EXPIRED => 'Expired',
        };
    }


    public static function toArray(): array
    {
        $data = [];

        foreach (self::cases() as $case) {
            $data[$case->value] = $case->label();
        }

        return $data;
    }
}
