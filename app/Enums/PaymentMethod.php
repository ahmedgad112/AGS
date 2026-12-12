<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case BankTransfer = 'bank_transfer';
    case VodafoneCash = 'vodafone_cash';
    case InstaPay = 'instapay';
    case Other = 'other';
}
