<?php
namespace App\Enums;

enum WalletDirection:string
{
    case CREDIT = 'credit';
    case DEBIT = 'debit';
}