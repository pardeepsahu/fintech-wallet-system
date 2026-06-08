<?php
namespace App\Enums;

enum OrderStatus:string
{
    case CREATED = 'CREATED';
    case PAID = 'PAID';
    case FAILED = 'FAILED';
    case CANCELLED = 'CANCELLED';
}