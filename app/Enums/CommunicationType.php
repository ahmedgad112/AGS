<?php

namespace App\Enums;

enum CommunicationType: string
{
    case Call = 'call';
    case Meeting = 'meeting';
    case Email = 'email';
    case Note = 'note';
}
