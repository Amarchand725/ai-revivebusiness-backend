<?php

namespace App\Enum;


enum TransactionTypeEnum: string
{
    case CREDIT = 'credit'; // money received
    case DEBIT = 'debit';   // money given/refunded
}