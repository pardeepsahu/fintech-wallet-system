<?php
namespace App\Enums;

enum LedgerStatus:string
{
    case PENDING = 'pending';
    case SUCCESS = 'success';
    case FAILED = 'failed';
    case REVERSED = 'reversed';
}