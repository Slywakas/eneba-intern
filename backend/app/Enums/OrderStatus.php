<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
    /** Never stored: a pending order whose reservation time has run out. */
    case Expired = 'expired';
}
