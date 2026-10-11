<?php

namespace Tests\Fixtures\Queue;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class QueueProbeJob implements ShouldQueue
{
    use Queueable;

    public static int $handled = 0;

    public function handle(): void
    {
        static::$handled++;
    }
}
