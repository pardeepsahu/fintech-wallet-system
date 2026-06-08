<?php
namespace App\Enums;

enum WithdrawalStatus:string
{
    case PENDING = 'PENDING';
    case PROCESSING = 'PROCESSING';
    case PROCESSED = 'PROCESSED';
    case FAILED = 'FAILED';
    case REJECTED = 'REJECTED';
}