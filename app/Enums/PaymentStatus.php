<?php

namespace App\Enums;

enum PaymentStatus : string
{
    case Pending   = 'pending';
    case Success = 'succeeded';
    case Failed     = 'failed';
}
