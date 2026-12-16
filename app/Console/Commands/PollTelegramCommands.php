<?php

namespace App\Console\Commands;

use App\Services\TelegramService;
use Illuminate\Console\Command;

class PollTelegramCommands extends Command
{
    protected $signature = 'telegram:poll-commands
                            {--loop : Keep polling continuously for Telegram commands}
                            {--interval=20 : Long-poll timeout in seconds}';

    protected $description = 'Periksa perintah masuk dari Telegram';

    public function handle(TelegramService $telegram): int
    {
        $timeout = max(1, min(30, (int) $this->option('interval')));

        do {
            $telegram->pollCommandUpdates($timeout);
        } while ($this->option('loop'));

        return self::SUCCESS;
    }
}