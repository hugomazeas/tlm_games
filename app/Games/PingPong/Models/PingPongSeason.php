<?php

namespace App\Games\PingPong\Models;

use App\Models\Player;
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
     * Who finished 1st, 2nd or 3rd in 1v1 last season, by name (names are unique): their
     * avatars wear a medal border across the ping pong pages. Ties share a rank, so there
     * can be more than three. Read once per request, since every avatar asks.
     *
     * @return array<string, int>
     */
    public static function podium(): array
    {
        $attributes = request()->attributes;

        if (! $attributes->has('ping_pong_podium')) {
            $season = static::whereNotNull('ended_at')->latest('ended_at')->first();
            $ranks = collect($season?->standings['1v1'] ?? [])->where('rank', '<=', 3)->pluck('rank', 'player_id');

            $attributes->set('ping_pong_podium', Player::whereIn('id', $ranks->keys())->pluck('name', 'id')
                ->mapWithKeys(fn (string $name, int $id) => [$name => $ranks[$id]])
                ->all());
        }

        return $attributes->get('ping_pong_podium');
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
