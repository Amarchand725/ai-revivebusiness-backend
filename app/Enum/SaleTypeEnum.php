<?php

namespace App\Enum;

enum SaleTypeEnum: string
{
    case FRONT_SALE = 'front-sale';
    case UP_SALE = 'up-sale';
    case FRONT_SALE_REFERRAL = 'front-sale-referral';
    case UP_SALE_REFERRAL = 'up-sale-referral';
    case DOWN_SELL = 'down-sell';


    public function label(): string
    {
        return match ($this) {
            self::FRONT_SALE => 'Front Sale',
            self::UP_SALE => 'Up Sale',
            self::FRONT_SALE_REFERRAL => 'Front Sale (Referral)',
            self::UP_SALE_REFERRAL => 'Up Sale (Referral)',
            self::DOWN_SELL => 'Down Sell',
        };
    }

    /** Every type that counts as a front sale, referral variant included. */
    public static function frontSaleValues(): array
    {
        return [self::FRONT_SALE->value, self::FRONT_SALE_REFERRAL->value];
    }

    /** Every type that counts as an up sale, referral variant included. */
    public static function upSaleValues(): array
    {
        return [self::UP_SALE->value, self::UP_SALE_REFERRAL->value];
    }

    /** Referral-sourced sales, whichever kind they are. */
    public static function referralValues(): array
    {
        return [self::FRONT_SALE_REFERRAL->value, self::UP_SALE_REFERRAL->value];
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
