<?php

namespace App\Enums;

enum ErpStatus: string
{
    case Pending   = 'pending';
    case Delivered = 'delivered';
    case Failed    = 'failed';
}
