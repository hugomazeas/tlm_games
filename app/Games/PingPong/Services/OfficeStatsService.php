<?php

namespace App\Games\PingPong\Services;

use App\Games\PingPong\Models\PingPongMatch;
use App\Games\PingPong\Models\PingPongSeason;
use App\Models\Player;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The whole office's ping pong, for the stats page: how much is played and when, the all-time
 * records and every season's podium. Completed official games only (no tournaments); records
 * leave out free play, and anything timed leaves out games logged after the fact.
 * Cached for a few minutes: it reads every game and every point.
 */
class OfficeStatsService
{
    public const CACHE_KEY = 'pingpong.office-stats';

    public const CACHE_SECONDS = 600;

    /** Weeks of the games-per-week chart, this one included. */
    public const WEEKS = 26;

    /** Days the weekday × hour heatmap looks back. */
    public const HEATMAP_DAYS = 180;

    /** A game "lasting" longer than this was left open, not played. */
    private const MAX_REAL_GAME_SECONDS = 1800;

    public function summary(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, fn () => $this->build());
    }

    public function build(): array
    {
        $timezone = (string) config('pingpong.offices_timezone', 'UTC');
        $games = PingPongMatch::whereNotNull('ended_at')->orderBy('ended_at')->orderBy('id')->get();
        $players = Player::all()->keyBy('id');
        $names = $players->map(fn (Player $player) => $player->name);

        return [
            'timezone' => $timezone,
            'totals' => $this->totals($games),
            'season' => $this->season($games),
            'weeks' => $this->weeks($games, $timezone),
            'heatmap' => $this->heatmap($games, $timezone),
            'records' => $this->records($games->where('free_play', false)->values(), $names),
            'seasons' => $this->seasons($players),
        ];
    }

    /** @param Collection<int, PingPongMatch> $games */
    private function totals(Collection $games): array
    {
        $players = $games->flatMap(fn (PingPongMatch $m) => [$m->player_left_id, $m->player_right_id, $m->team_left_player2_id, $m->team_right_player2_id])
            ->filter()->unique();

        $timed = $games->map(fn (PingPongMatch $m) => $this->playedSeconds($m))->filter(fn (?int $s) => $s !== null);

        return [
            'games' => $games->count(),
            'points' => (int) $games->sum(fn (PingPongMatch $m) => $m->player_left_score + $m->player_right_score),
            'seconds' => (int) $timed->sum(),
            'timed_games' => $timed->count(),
            'players' => $players->count(),
            'since' => $games->first()?->ended_at?->toIso8601String(),
        ];
    }

    /** @param Collection<int, PingPongMatch> $games */
    private function season(Collection $games): ?array
    {
        $season = PingPongSeason::whereNull('ended_at')->latest('started_at')->first();
        if (! $season) {
            return null;
        }

        return [
            'name' => $season->name,
            'started_at' => $season->started_at?->toIso8601String(),
            'games' => $games->filter(fn (PingPongMatch $m) => ! $season->started_at || $m->ended_at->gte($season->started_at))->count(),
        ];
    }

    /**
     * Games per week (Monday first, in the offices' time), oldest first.
     *
     * @param  Collection<int, PingPongMatch>  $games
     * @return list<array{week_start: string, games: int}>
     */
    private function weeks(Collection $games, string $timezone): array
    {
        $thisWeek = Carbon::now($timezone)->startOfWeek();
        $counts = [];
        for ($i = self::WEEKS - 1; $i >= 0; $i--) {
            $counts[$thisWeek->copy()->subWeeks($i)->toDateString()] = 0;
        }

        foreach ($games as $match) {
            $key = $match->ended_at->copy()->setTimezone($timezone)->startOfWeek()->toDateString();
            if (isset($counts[$key])) {
                $counts[$key]++;
            }
        }

        return collect($counts)->map(fn (int $count, string $week) => ['week_start' => $week, 'games' => $count])->values()->all();
    }

    /**
     * Games by weekday (0 Monday … 6 Sunday) and hour (offices' time), over the last HEATMAP_DAYS.
     * Logged games are left out: their time is when someone typed them in.
     *
     * @param  Collection<int, PingPongMatch>  $games
     * @return list<list<int>>
     */
    private function heatmap(Collection $games, string $timezone): array
    {
        $grid = array_fill(0, 7, array_fill(0, 24, 0));
        $since = Carbon::now()->subDays(self::HEATMAP_DAYS);

        foreach ($games as $match) {
            if ($match->isLogged() || $match->ended_at->lt($since)) {
                continue;
            }
            $local = ($match->started_at ?? $match->ended_at)->copy()->setTimezone($timezone);
            $grid[$local->dayOfWeekIso - 1][$local->hour]++;
        }

        return $grid;
    }

    /**
     * @param  Collection<int, PingPongMatch>  $games  completed, not free play, oldest first
     * @param  Collection<int, string>  $names
     */
    private function records(Collection $games, Collection $names): array
    {
        $singles = $games->where('mode', '1v1')->values();
        $label = fn (PingPongMatch $m) => [
            'match_id' => $m->id,
            'date' => $m->ended_at->toIso8601String(),
            'left' => $this->sideName($m, 'left', $names),
            'right' => $this->sideName($m, 'right', $names),
            'score' => $m->player_left_score.'–'.$m->player_right_score,
        ];

        $longest = $games->filter(fn (PingPongMatch $m) => $this->playedSeconds($m) !== null)
            ->sortByDesc(fn (PingPongMatch $m) => $this->playedSeconds($m))->first();
        $marathon = $games->sortByDesc(fn (PingPongMatch $m) => [$m->player_left_score + $m->player_right_score, -$m->id])->first();

        $upset = $singles->filter(fn (PingPongMatch $m) => $m->winner_id && $m->player_left_elo_before !== null && $m->player_right_elo_before !== null)
            ->map(function (PingPongMatch $m) {
                $leftWon = $m->winner_id === $m->player_left_id;
                $gap = $leftWon ? $m->player_right_elo_before - $m->player_left_elo_before : $m->player_left_elo_before - $m->player_right_elo_before;

                return ['match' => $m, 'gap' => $gap, 'left_won' => $leftWon];
            })
            ->filter(fn (array $u) => $u['gap'] > 0)
            ->sortByDesc('gap')->first();

        $peak = $singles->flatMap(fn (PingPongMatch $m) => [
            ['match' => $m, 'player_id' => $m->player_left_id, 'elo' => $m->player_left_elo_after],
            ['match' => $m, 'player_id' => $m->player_right_id, 'elo' => $m->player_right_elo_after],
        ])->filter(fn (array $p) => $p['elo'] !== null)->sortByDesc('elo')->first();

        $busiest = $games->groupBy(fn (PingPongMatch $m) => $m->ended_at->copy()->setTimezone((string) config('pingpong.offices_timezone', 'UTC'))->toDateString())
            ->map->count()->sortDesc();

        return [
            'longest_game' => $longest ? [...$label($longest), 'seconds' => $this->playedSeconds($longest)] : null,
            'most_points' => $marathon ? [...$label($marathon), 'points' => $marathon->player_left_score + $marathon->player_right_score] : null,
            'biggest_upset' => $upset ? [
                ...$label($upset['match']),
                'gap' => $upset['gap'],
                'winner' => $names[$upset['match']->winner_id] ?? null,
            ] : null,
            'highest_elo' => $peak ? [
                'player_id' => $peak['player_id'],
                'player' => $names[$peak['player_id']] ?? null,
                'elo' => $peak['elo'],
                'match_id' => $peak['match']->id,
                'date' => $peak['match']->ended_at->toIso8601String(),
            ] : null,
            'longest_streak' => $this->longestStreak($singles, $names),
            'biggest_comeback' => $this->biggestComeback($singles, $names, $label),
            'busiest_day' => $busiest->isEmpty() ? null : ['date' => $busiest->keys()->first(), 'games' => $busiest->first()],
        ];
    }

    /**
     * The most 1v1 games won in a row by anyone, ever.
     *
     * @param  Collection<int, PingPongMatch>  $singles  oldest first
     * @param  Collection<int, string>  $names
     */
    private function longestStreak(Collection $singles, Collection $names): ?array
    {
        $running = [];
        $best = null;

        foreach ($singles as $match) {
            if (! $match->winner_id) {
                continue;
            }
            $loser = $match->winner_id === $match->player_left_id ? $match->player_right_id : $match->player_left_id;
            $running[$loser] = 0;
            $running[$match->winner_id] = ($running[$match->winner_id] ?? 0) + 1;

            if ($best === null || $running[$match->winner_id] > $best['length']) {
                $best = [
                    'player_id' => $match->winner_id,
                    'player' => $names[$match->winner_id] ?? null,
                    'length' => $running[$match->winner_id],
                    'date' => $match->ended_at->toIso8601String(),
                ];
            }
        }

        return $best;
    }

    /**
     * The most points a 1v1 winner was ever down in a game, from the point rows.
     *
     * @param  Collection<int, PingPongMatch>  $singles
     * @param  Collection<int, string>  $names
     */
    private function biggestComeback(Collection $singles, Collection $names, callable $label): ?array
    {
        $byId = $singles->filter(fn (PingPongMatch $m) => $m->winner_id)->keyBy('id');
        if ($byId->isEmpty()) {
            return null;
        }

        $worst = DB::table('ping_pong_points')
            ->whereIn('match_id', $byId->keys())
            ->selectRaw('match_id, MAX(right_score_after - left_score_after) AS left_down, MAX(left_score_after - right_score_after) AS right_down')
            ->groupBy('match_id')
            ->get();

        $best = null;
        foreach ($worst as $row) {
            $match = $byId[$row->match_id];
            $deficit = (int) ($match->winner_id === $match->player_left_id ? $row->left_down : $row->right_down);
            if ($deficit > 0 && ($best === null || $deficit > $best['deficit'])) {
                $best = ['match' => $match, 'deficit' => $deficit];
            }
        }

        return $best ? [...$label($best['match']), 'deficit' => $best['deficit'], 'winner' => $names[$best['match']->winner_id] ?? null] : null;
    }

    /**
     * Every ended season with its podium (its ranking's top three), newest first.
     *
     * @param  Collection<int, Player>  $players
     */
    private function seasons(Collection $players): array
    {
        return PingPongSeason::whereNotNull('ended_at')->latest('ended_at')->get()
            ->map(fn (PingPongSeason $season) => [
                'id' => $season->id,
                'name' => $season->name,
                'started_at' => $season->started_at?->toIso8601String(),
                'ended_at' => $season->ended_at->toIso8601String(),
                'podium' => $season->ranking()->sortBy('rank')->take(3)->map(fn (array $r) => [
                    'rank' => $r['rank'],
                    'player_id' => $r['player_id'],
                    'player' => $players->get($r['player_id'])?->name,
                    'avatar_url' => $players->get($r['player_id'])?->avatar_url,
                    'elo' => $r['elo_rating'],
                ])->values()->all(),
                'players' => $season->ranking()->count(),
            ])->values()->all();
    }

    /** How long a game was played, or null when unknown (logged after the fact, or left open). */
    private function playedSeconds(PingPongMatch $match): ?int
    {
        if ($match->isLogged() || ! $match->started_at || ! $match->ended_at) {
            return null;
        }
        $seconds = (int) $match->started_at->diffInSeconds($match->ended_at, true);

        return $seconds > 0 && $seconds <= self::MAX_REAL_GAME_SECONDS ? $seconds : null;
    }

    /** @param Collection<int, string> $names */
    private function sideName(PingPongMatch $match, string $side, Collection $names): ?string
    {
        $one = $names[$match->{'player_'.$side.'_id'}] ?? null;
        $two = $match->{'team_'.$side.'_player2_id'} ? ($names[$match->{'team_'.$side.'_player2_id'}] ?? null) : null;

        return $two ? $one.' & '.$two : $one;
    }
}
