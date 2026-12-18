<?php

use App\Games\PingPong\Services\EloService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ponytail: a run missed while the container is down is skipped, `pingpong:new-season` does it by hand.
Schedule::call(fn (EloService $eloService) => $eloService->startNewSeason())
    ->name('pingpong:monthly-season')
    ->monthlyOn(1, '00:00')
    ->timezone(config('pingpong.offices_timezone'));
