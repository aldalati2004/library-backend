<?php

namespace App\Enums;

enum LoanStatus: string
{
    case Preparing = 'preparing';
    case Sent = 'sent';
    case Received = 'received';
    case Returned = 'returned';
}
