<?php

namespace App\Enums;

enum CupReadingStatus: string
{
    case Pending = 'pending';
    case Done = 'done';
    case NotACup = 'not_a_cup';
    case Failed = 'failed';
}
