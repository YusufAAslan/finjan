<?php

namespace App\Console\Commands;

use App\Bot\NLP\Knowledge;
use Illuminate\Console\Command;

class RebuildBotCacheCommand extends Command
{
    protected $signature = 'bot:rebuild-cache';

    protected $description = 'Rebuild the chat bot keyword/alias cache from the database';

    public function handle(Knowledge $knowledge): int
    {
        $knowledge->flush();
        $snapshot = $knowledge->snapshot();

        $this->info(sprintf(
            'Bot cache rebuilt: %d intents, %d keywords, %d product/category names and aliases.',
            count($snapshot['intents']), count($snapshot['keywords']), count($snapshot['index']),
        ));

        return self::SUCCESS;
    }
}
