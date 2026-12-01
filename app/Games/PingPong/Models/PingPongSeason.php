<?php

namespace App\Games\PingPong\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A ping pong season. ELO starts at 1200 in each; when one ends its final
 * leaderboard is kept in `standings` (EloService::startNewSeason).
 */
class PingPongSeason extends Model
{
    protected $table = 'ping_pong_seasons';

    protected $fillable = ['name', 'started_at', 'ended_at', 'standings'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'standings' => 'array',
        ];
    }

    /**
     * The season being played. There always is one: the migration opens season 1.
     */
    public static function current(): self
    {
        return static::whereNull('ended_at')->latest('started_at')->firstOrFail();
    }

    /**
     * When ELO last started over at 1200: the end of the last season. Null in the
     * first season, which goes back to the first match ever played.
     */
    public static function lastResetAt(): ?Carbon
    {
        return static::whereNotNull('ended_at')->latest('ended_at')->value('ended_at');
    }

    /**
     * Where the player finished in this (ended) season, or null if they didn't play the mode.
     *
     * @return array{player_id: int, rank: int, elo_rating: int}|null
     */
    public function standingOf(int $playerId, string $mode): ?array
    {
        return collect($this->standings[$mode] ?? [])->firstWhere('player_id', $playerId);
    }
}
