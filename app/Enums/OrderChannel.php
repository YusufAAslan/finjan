<?php

namespace App\Enums;

enum OrderChannel: string
{
    /** Rung up by a cashier in the café. */
    case Pos = 'pos';

    /** Placed by a member on the website. */
    case Online = 'online';
}
