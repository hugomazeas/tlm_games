<?php

namespace App\Games\PingPong\Console\Commands;

use App\Games\PingPong\Models\PingPongSeason;
use App\Games\PingPong\Services\EloService;
use Illuminate\Console\Command;

/**
 * Ends the ping pong season (its final leaderboard is saved) and starts the
 * next one with every ELO back at 1200. Asks first: there's no going back.
 */
class NewSeasonCommand extends Command
{
    protected $signature = 'pingpong:new-season {name? : The new season\'s name (default "Season N")}';

    protected $description = 'End the ping pong season, save its standings and reset every ELO to 1200';

    public function handle(EloService $eloService): int
    {
        $current = PingPongSeason::current();

        if (! $this->confirm("End {$current->name}, save its standings and reset every ELO to 1200?", false)) {
            return self::SUCCESS;
        }

        $season = $eloService->startNewSeason($this->argument('name'));

        $this->info("{$current->name} is over. {$season->name} has started.");

        return self::SUCCESS;
    }
}
