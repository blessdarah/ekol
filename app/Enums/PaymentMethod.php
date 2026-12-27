<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case BankTransfer = 'bank_transfer';
    case MobileMoney = 'mobile_money';
    case Cheque = 'cheque';
    case MinistryPortal = 'ministry_portal';

    /**
     * What a bursar can take fees by at the school. Mobile money stays a
     * case for the payments made before it was dropped, and for staff pay.
     *
     * @var list<self>
     */
    public const array AT_SCHOOL = [self::Cash, self::BankTransfer];

    public function label(): string
    {
        return match ($this) {
            self::Cash => __('Cash'),
            self::BankTransfer => __('Bank'),
            self::MobileMoney => __('Mobile Money'),
            self::Cheque => __('Cheque'),
            self::MinistryPortal => __('Ministry portal'),
        };
    }
}
