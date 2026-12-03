<?php

namespace App\Games\PingPong\Models;

use App\Models\Player;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * A ping pong season. ELO starts at 1200 in each; when one ends its final
 * leaderboard is kept in `standings` (EloService::startNewSeason).
 */
class PingPongSeason extends Model
{
    protected $table = 'ping_pong_seasons';

    protected $fillable = ['name', 'started_at', 'ended_at', 'standings'];

    /** Fewer ranked 1v1 games than this in a season and a player isn't ranked in it. */
    public const MIN_GAMES = 2;

    /** @var Collection<int, array{player_id: int, rank: int, elo_rating: int, games: int}>|null */
    private ?Collection $ranking = null;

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
     * Who finished 1st, 2nd or 3rd in last season's ranking(), by name (names are unique):
     * their avatars wear a medal border across the ping pong pages. Ties share a rank, so
     * there can be more than three. Read once per request, since every avatar asks.
     *
     * @return array<string, int>
     */
    public static function podium(): array
    {
        $attributes = request()->attributes;

        if (! $attributes->has('ping_pong_podium')) {
            $season = static::whereNotNull('ended_at')->latest('ended_at')->first();
            $ranks = collect($season?->ranking())->where('rank', '<=', 3)->pluck('rank', 'player_id');

            $attributes->set('ping_pong_podium', Player::whereIn('id', $ranks->keys())->pluck('name', 'id')
                ->mapWithKeys(fn (string $name, int $id) => [$name => $ranks[$id]])
                ->all());
        }

        return $attributes->get('ping_pong_podium');
    }

    /**
     * This (ended) season's 1v1 ranking, what the archive, the podium borders and profiles
     * show: the saved final ELOs of players with at least MIN_GAMES ranked games in it,
     * ranked again among themselves (ties share a rank). Games are counted from the rating
     * changes since the previous reset, so the rule holds for seasons that ended before it.
     *
     * @return Collection<int, array{player_id: int, rank: int, elo_rating: int, games: int}>
     */
    public function ranking(): Collection
    {
        if ($this->ranking === null) {
            $games = PingPongRatingChange::where('mode', '1v1')
                ->where('type', '!=', 'season_reset')
                ->whereNotNull('match_id')
                // The same window startNewSeason ranked: since the season before ended (ELO's last reset).
                ->when($this->previousEndedAt(), fn (Builder $query, Carbon $since) => $query->where('created_at', '>=', $since))
                ->where('created_at', '<=', $this->ended_at)
                ->selectRaw('player_id, COUNT(DISTINCT match_id) AS games')
                ->groupBy('player_id')
                ->pluck('games', 'player_id');

            $eligible = collect($this->standings['1v1'] ?? [])
                ->filter(fn (array $standing) => ($games[$standing['player_id']] ?? 0) >= self::MIN_GAMES);

            $this->ranking = $eligible->map(fn (array $standing) => [
                'player_id' => $standing['player_id'],
                'rank' => $eligible->where('elo_rating', '>', $standing['elo_rating'])->count() + 1,
                'elo_rating' => $standing['elo_rating'],
                'games' => (int) $games[$standing['player_id']],
            ])->values();
        }

        return $this->ranking;
    }

    /**
     * When the season before this one ended: null for the first, which goes back to the first match.
     */
    private function previousEndedAt(): ?Carbon
    {
        return static::where('ended_at', '<', $this->ended_at)->latest('ended_at')->value('ended_at');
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
