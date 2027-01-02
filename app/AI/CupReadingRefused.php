<?php

namespace App\AI;

use Symfony\Component\HttpKernel\Exception\HttpException;

/** A cup reading that was turned down before any cost. The message is translated and safe to show. */
class CupReadingRefused extends HttpException
{
    public function __construct(string $message, int $status)
    {
        parent::__construct($status, $message);
    }
}
