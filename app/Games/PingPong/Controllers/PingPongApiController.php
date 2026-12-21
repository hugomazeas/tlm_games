<?php

namespace App\Games\PingPong\Controllers;

use App\Games\PingPong\Events\LiveMatchStarted;
use App\Games\PingPong\Events\MatchAbandoned;
use App\Games\PingPong\Events\MatchRematched;
use App\Games\PingPong\Events\MatchScoreUpdated;
use App\Games\PingPong\Lights\PingPongLights;
use App\Games\PingPong\Models\PingPongClip;
use App\Games\PingPong\Models\PingPongLightSettings;
use App\Games\PingPong\Models\PingPongLobby;
use App\Games\PingPong\Models\PingPongLobbyParticipant;
use App\Games\PingPong\Models\PingPongMatch;
use App\Games\PingPong\Models\PingPongPoint;
use App\Games\PingPong\Models\PingPongRating;
use App\Games\PingPong\Models\PingPongRatingChange;
use App\Games\PingPong\Models\PingPongRecording;
use App\Games\PingPong\Models\PingPongSeason;
use App\Games\PingPong\Services\ClipExtractionService;
use App\Games\PingPong\Services\EloService;
use App\Games\PingPong\Services\MatchupAnalysisService;
use App\Games\PingPong\Services\PlayerPointTagStatsService;
use App\Games\PingPong\Services\PointAwardsService;
use App\Games\PingPong\Services\PracticeInsightsService;
use App\Games\PingPong\Services\TournamentService;
use App\Games\PingPong\Services\VideoRecordingService;
use App\Games\PingPong\Services\WinProbabilityService;
use App\Http\Controllers\Controller;
use App\Jobs\SendMatchStartedNotificationJob;
use App\Models\Office;
use App\Models\Player;
use Carbon\CarbonPeriod;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PingPongApiController extends Controller
{
    private const LIVE_MATCH_MAX_IDLE_SECONDS = 120;

    public function __construct(
        private EloService $eloService,
        private VideoRecordingService $videoRecordingService,
        private PlayerPointTagStatsService $pointTagStatsService,
        private WinProbabilityService $winProbabilityService,
        private TournamentService $tournamentService,
        private PingPongLights $lights,
    ) {}

    public function offices(): JsonResponse
    {
        $lights = PingPongLightSettings::all()->keyBy('office_id');

        return response()->json(
            Office::orderBy('name')->get(['id', 'name'])->map(fn (Office $office) => [
                'id' => $office->id,
                'name' => $office->name,
                // Each side's light colour when the office's lights are on: the scoreboard tints with them.
                'light_colors' => $lights->get($office->id)?->isActive()
                    ? ['left' => $lights[$office->id]->left_color, 'right' => $lights[$office->id]->right_color]
                    : null,
            ])
        );
    }

    public function players(Request $request): JsonResponse
    {
        $mode = $request->query('mode', '1v1');

        $playerIds = PingPongMatch::where('mode', $mode)
            ->select('player_left_id')
            ->selectRaw('MAX(COALESCE(ended_at, started_at, created_at)) as last_activity')
            ->groupBy('player_left_id')
            ->pluck('last_activity', 'player_left_id')
            ->union(
                PingPongMatch::where('mode', $mode)
                    ->select('player_right_id')
                    ->selectRaw('MAX(COALESCE(ended_at, started_at, created_at)) as last_activity')
                    ->groupBy('player_right_id')
                    ->pluck('last_activity', 'player_right_id')
            );

        $activityMap = [];
        foreach ($playerIds as $id => $activity) {
            if (! isset($activityMap[$id]) || $activity > $activityMap[$id]) {
                $activityMap[$id] = $activity;
            }
        }

        $players = Player::orderBy('name')->get()->map(function ($player) use ($activityMap, $mode) {
            $rating = PingPongRating::where('player_id', $player->id)->where('mode', $mode)->first();

            return [
                'id' => $player->id,
                'name' => $player->name,
                'avatar_url' => $player->avatarUrl(),
                'elo_rating' => $rating ? $rating->elo_rating : 1200,
                'last_activity' => $activityMap[$player->id] ?? null,
            ];
        });

        return response()->json(
            $players->sortByDesc('last_activity')->values()
        );
    }

    public function leaderboard(Request $request): JsonResponse
    {
        $mode = $request->query('mode', '1v1');

        $query = PingPongMatch::whereNotNull('ended_at')->where('mode', $mode);

        $playerIds = (clone $query)->select('player_left_id')->distinct()->pluck('player_left_id')
            ->merge((clone $query)->select('player_right_id')->distinct()->pluck('player_right_id'));

        if ($mode === '2v2') {
            $playerIds = $playerIds
                ->merge((clone $query)->whereNotNull('team_left_player2_id')->select('team_left_player2_id')->distinct()->pluck('team_left_player2_id'))
                ->merge((clone $query)->whereNotNull('team_right_player2_id')->select('team_right_player2_id')->distinct()->pluck('team_right_player2_id'));
        }

        $playerIds = $playerIds->unique();

        $activityCutoff = now()->subWeeks(2);
        $playerIds = $playerIds->filter(function ($playerId) use ($mode, $activityCutoff) {
            return PingPongMatch::whereNotNull('ended_at')
                ->where('mode', $mode)
                ->where('ended_at', '>=', $activityCutoff)
                ->where(function ($q) use ($playerId) {
                    $q->where('player_left_id', $playerId)
                        ->orWhere('player_right_id', $playerId)
                        ->orWhere('team_left_player2_id', $playerId)
                        ->orWhere('team_right_player2_id', $playerId);
                })
                ->exists();
        });

        if ($request->filled('office_id')) {
            $office = Office::find($request->query('office_id'));
            if (! $office) {
                return response()->json([]);
            }
            $allowedIds = Player::where('office_id', $office->id)->pluck('id');
            $playerIds = $playerIds->intersect($allowedIds)->values();
        }

        $today = Carbon::today();
        $cutoff7 = $today->copy()->subDays(6);
        $cutoff30 = $today->copy()->subDays(29);
        $cutoff7Str = $cutoff7->toDateString();

        // Rolling one-month window for the short-term win rate.
        $monthCutoff = $today->copy()->subDays(29)->startOfDay();

        // Reigning-champion history (who was #1 when each match was played).
        $championStats = $this->computeChampionStats($mode);

        $recentMatches = PingPongMatch::whereNotNull('ended_at')
            ->where('ended_at', '>=', $cutoff30)
            ->get(['player_left_id', 'player_right_id', 'team_left_player2_id', 'team_right_player2_id', 'ended_at']);

        $playerDates = [];
        foreach ($recentMatches as $match) {
            $date = $match->ended_at->toDateString();
            foreach (['player_left_id', 'player_right_id', 'team_left_player2_id', 'team_right_player2_id'] as $slot) {
                $pid = $match->{$slot};
                if ($pid !== null) {
                    $playerDates[$pid][$date] = true;
                }
            }
        }

        $workdays7 = 0;
        foreach (CarbonPeriod::create($cutoff7, $today) as $day) {
            if ($day->isWeekday()) {
                $workdays7++;
            }
        }
        $workdays30 = 0;
        foreach (CarbonPeriod::create($cutoff30, $today) as $day) {
            if ($day->isWeekday()) {
                $workdays30++;
            }
        }

        $entries = $playerIds->map(function ($playerId) use ($mode, $playerDates, $cutoff7Str, $workdays7, $workdays30, $monthCutoff, $championStats) {
            $player = Player::find($playerId);
            if (! $player) {
                return null;
            }

            $rating = PingPongRating::where('player_id', $playerId)->where('mode', $mode)->first();
            $elo = $rating ? $rating->elo_rating : 1200;

            $totalGames = $this->countGames($playerId, $mode);
            $wins = $this->countWins($playerId, $mode);
            $losses = $totalGames - $wins;
            $winRate = $totalGames > 0 ? round(($wins / $totalGames) * 100) : 0;

            // Rolling one-month win rate; null when the player hasn't played this month.
            $games30 = $this->countGames($playerId, $mode, $monthCutoff);
            $wins30 = $this->countWins($playerId, $mode, $monthCutoff);
            $winRate30 = $games30 > 0 ? round(($wins30 / $games30) * 100) : null;

            $winStreak = $this->getCurrentWinStreak($playerId, $mode);
            $losingStreak = $this->getCurrentLosingStreak($playerId, $mode);
            $last10 = $this->getLast10Results($playerId, $mode);

            $dates = $playerDates[$playerId] ?? [];
            $weekdayDates = array_filter(array_keys($dates), fn ($d) => Carbon::parse($d)->isWeekday());
            $count7 = count(array_filter($weekdayDates, fn ($d) => $d >= $cutoff7Str));
            $count30 = count($weekdayDates);
            $office7 = $workdays7 > 0 ? (int) round($count7 / $workdays7 * 100) : 0;
            $office30 = $workdays30 > 0 ? (int) round($count30 / $workdays30 * 100) : 0;

            return [
                'player_id' => $playerId,
                'player_name' => $player->name,
                'avatar_url' => $player->avatarUrl(),
                'elo_rating' => $elo,
                'wins' => $wins,
                'losses' => $losses,
                'win_rate' => $winRate,
                'win_rate_30d' => $winRate30,
                'champion_beats' => $championStats['beats'][$playerId] ?? 0,
                'title_defenses' => $championStats['defenses'][$playerId] ?? 0,
                'days_on_top' => $championStats['days'][$playerId] ?? 0,
                'win_streak' => $winStreak,
                'losing_streak' => $losingStreak,
                'games_played' => $totalGames,
                'last_10' => $last10,
                'office_7d' => $office7,
                'office_30d' => $office30,
            ];
        })
            ->filter()
            ->sortByDesc('elo_rating')
            ->values();

        $entries = $this->attachRankDeltas($entries, $mode);

        return response()->json($entries);
    }

    /**
     * Add a `rank_delta` to each entry: how many positions the player moved
     * versus the ranking as it stood at the start of today (positive = climbed).
     * Prior ELO is reconstructed as current ELO minus today's rating changes —
     * the same summation the live ELO uses.
     *
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $entries
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function attachRankDeltas($entries, string $mode)
    {
        // Since the season started, if that was today: the reset isn't a move.
        $resetAt = PingPongSeason::lastResetAt();
        $todayDelta = PingPongRatingChange::where('mode', $mode)
            ->where('type', '!=', 'season_reset')
            ->where('created_at', '>=', $resetAt?->isAfter(Carbon::today()) ? $resetAt : Carbon::today())
            ->selectRaw('player_id, SUM(rating_change) as delta')
            ->groupBy('player_id')
            ->pluck('delta', 'player_id');

        // ponytail: reconstruct start-of-day ELO from the change log; no snapshot table needed.
        $priorElo = $entries->mapWithKeys(fn ($e) => [
            $e['player_id'] => $e['elo_rating'] - (int) ($todayDelta[$e['player_id']] ?? 0),
        ]);

        $priorRank = $entries->pluck('player_id')
            ->sortByDesc(fn ($pid) => $priorElo[$pid])
            ->values()
            ->flip(); // player_id => prior index

        return $entries->map(fn ($entry, $i) => [
            ...$entry,
            'rank_delta' => $priorRank[$entry['player_id']] - $i,
        ]);
    }

    /**
     * Get current win streak (consecutive wins from most recent match).
     * Free-play matches are skipped: they neither extend nor break a streak.
     */
    private function getCurrentWinStreak(int $playerId, string $mode): int
    {
        $matches = PingPongMatch::whereNotNull('ended_at')
            ->where('mode', $mode)
            ->where('free_play', false)
            ->where(function ($q) use ($playerId) {
                $q->where('player_left_id', $playerId)
                    ->orWhere('player_right_id', $playerId)
                    ->orWhere('team_left_player2_id', $playerId)
                    ->orWhere('team_right_player2_id', $playerId);
            })
            ->orderBy('ended_at', 'desc')
            ->get();

        $streak = 0;
        foreach ($matches as $match) {
            $won = $mode === '1v1'
                ? $match->winner_id === $playerId
                : (($match->winner_id === $match->player_left_id && in_array($playerId, [$match->player_left_id, $match->team_left_player2_id], true))
                    || ($match->winner_id === $match->player_right_id && in_array($playerId, [$match->player_right_id, $match->team_right_player2_id], true)));
            if ($won) {
                $streak++;
            } else {
                break;
            }
        }

        return $streak;
    }

    /**
     * Get current losing streak (consecutive losses from most recent match).
     * Free-play matches are skipped: they neither extend nor break a streak.
     */
    private function getCurrentLosingStreak(int $playerId, string $mode): int
    {
        $matches = PingPongMatch::whereNotNull('ended_at')
            ->where('mode', $mode)
            ->where('free_play', false)
            ->where(function ($q) use ($playerId) {
                $q->where('player_left_id', $playerId)
                    ->orWhere('player_right_id', $playerId)
                    ->orWhere('team_left_player2_id', $playerId)
                    ->orWhere('team_right_player2_id', $playerId);
            })
            ->orderBy('ended_at', 'desc')
            ->get();

        $streak = 0;
        foreach ($matches as $match) {
            $won = $mode === '1v1'
                ? $match->winner_id === $playerId
                : (($match->winner_id === $match->player_left_id && in_array($playerId, [$match->player_left_id, $match->team_left_player2_id], true))
                    || ($match->winner_id === $match->player_right_id && in_array($playerId, [$match->player_right_id, $match->team_right_player2_id], true)));
            if (! $won) {
                $streak++;
            } else {
                break;
            }
        }

        return $streak;
    }

    private function getLast10Results(int $playerId, string $mode): array
    {
        $matches = PingPongMatch::whereNotNull('ended_at')
            ->where('mode', $mode)
            ->where('free_play', false)
            ->where(function ($q) use ($playerId) {
                $q->where('player_left_id', $playerId)
                    ->orWhere('player_right_id', $playerId)
                    ->orWhere('team_left_player2_id', $playerId)
                    ->orWhere('team_right_player2_id', $playerId);
            })
            ->orderBy('ended_at', 'desc')
            ->limit(10)
            ->get();

        $results = [];
        foreach ($matches as $match) {
            $won = $mode === '1v1'
                ? $match->winner_id === $playerId
                : (($match->winner_id === $match->player_left_id && in_array($playerId, [$match->player_left_id, $match->team_left_player2_id], true))
                    || ($match->winner_id === $match->player_right_id && in_array($playerId, [$match->player_right_id, $match->team_right_player2_id], true)));
            $results[] = $won ? 'W' : 'L';
        }

        return array_reverse($results);
    }

    /**
     * Count a player's completed wins in a mode, optionally only since a moment.
     * Handles both singles and doubles (player on the winning side).
     */
    private function countWins(int $playerId, string $mode, ?Carbon $since = null): int
    {
        $query = PingPongMatch::whereNotNull('ended_at')
            ->where('mode', $mode)
            ->whereNotNull('winner_id')
            ->where(function ($q) use ($playerId) {
                // Left side won and player was on the left side.
                $q->where(function ($q2) use ($playerId) {
                    $q2->whereColumn('winner_id', 'player_left_id')
                        ->where(function ($q3) use ($playerId) {
                            $q3->where('player_left_id', $playerId)
                                ->orWhere('team_left_player2_id', $playerId);
                        });
                })
                    // Right side won and player was on the right side.
                    ->orWhere(function ($q2) use ($playerId) {
                        $q2->whereColumn('winner_id', 'player_right_id')
                            ->where(function ($q3) use ($playerId) {
                                $q3->where('player_right_id', $playerId)
                                    ->orWhere('team_right_player2_id', $playerId);
                            });
                    });
            });

        if ($since !== null) {
            $query->where('ended_at', '>=', $since);
        }

        return $query->count();
    }

    /**
     * Count a player's completed games in a mode, optionally only since a moment.
     */
    private function countGames(int $playerId, string $mode, ?Carbon $since = null): int
    {
        $query = PingPongMatch::whereNotNull('ended_at')
            ->where('mode', $mode)
            ->where(function ($q) use ($playerId) {
                $q->where('player_left_id', $playerId)
                    ->orWhere('player_right_id', $playerId)
                    ->orWhere('team_left_player2_id', $playerId)
                    ->orWhere('team_right_player2_id', $playerId);
            });

        if ($since !== null) {
            $query->where('ended_at', '>=', $since);
        }

        return $query->count();
    }

    /**
     * Count, per player, how many times they beat the reigning champion and how
     * many times they defended the title, by replaying rating history in match
     * order. The "champion" before any match is the unique player with the
     * strictly highest reconstructed ELO at that moment (ties yield no champion).
     * Also counts, per player, the completed weekdays they ended as #1.
     *
     * Only meaningful for singles; returns empty maps for other modes.
     *
     * @return array{beats: array<int, int>, defenses: array<int, int>, days: array<int, int>}
     */
    private function computeChampionStats(string $mode): array
    {
        $beats = [];
        $defenses = [];
        $days = [];

        if ($mode !== '1v1') {
            return ['beats' => $beats, 'defenses' => $defenses, 'days' => $days];
        }

        // This season's: ELO started over at 1200 when it began.
        $matches = PingPongMatch::whereNotNull('ended_at')
            ->where('mode', '1v1')
            ->whereNotNull('winner_id')
            ->when(PingPongSeason::lastResetAt(), fn ($query, $resetAt) => $query->where('ended_at', '>=', $resetAt))
            ->orderBy('ended_at')
            ->orderBy('id')
            ->get(['id', 'player_left_id', 'player_right_id', 'winner_id', 'ended_at']);

        if ($matches->isEmpty()) {
            return ['beats' => $beats, 'defenses' => $defenses, 'days' => $days];
        }

        // Sum every rating delta per match so we can advance ELO match-by-match.
        $deltasByMatch = [];
        PingPongRatingChange::where('mode', '1v1')
            ->get(['match_id', 'player_id', 'rating_change'])
            ->each(function ($change) use (&$deltasByMatch) {
                $deltasByMatch[$change->match_id][$change->player_id] =
                    ($deltasByMatch[$change->match_id][$change->player_id] ?? 0) + (int) $change->rating_change;
            });

        $elo = [];    // playerId => reconstructed ELO
        $played = []; // playerId => true once they have entered the pool

        // Credit each weekday in [$from, $until) to whoever is #1 once it ended.
        $creditDays = function (Carbon $from, Carbon $until) use (&$elo, &$played, &$days): void {
            $champion = $this->reigningChampion($elo, $played);
            if ($champion === null) {
                return;
            }
            for ($day = $from->copy(); $day->lt($until); $day->addDay()) {
                if ($day->isWeekday()) {
                    $days[$champion] = ($days[$champion] ?? 0) + 1;
                }
            }
        };

        $currentDay = $matches->first()->ended_at->copy()->startOfDay();

        foreach ($matches as $match) {
            $matchDay = $match->ended_at->copy()->startOfDay();
            if ($matchDay->gt($currentDay)) {
                $creditDays($currentDay, $matchDay);
                $currentDay = $matchDay;
            }

            $left = $match->player_left_id;
            $right = $match->player_right_id;
            $winner = $match->winner_id;
            $loser = $winner === $left ? $right : $left;

            $champion = $this->reigningChampion($elo, $played);

            if ($champion !== null) {
                if ($winner === $champion) {
                    $defenses[$champion] = ($defenses[$champion] ?? 0) + 1;
                } elseif ($loser === $champion) {
                    $beats[$winner] = ($beats[$winner] ?? 0) + 1;
                }
            }

            // Advance ELO to the state *after* this match for the next iteration.
            foreach ($deltasByMatch[$match->id] ?? [] as $pid => $delta) {
                $elo[$pid] = ($elo[$pid] ?? 1200) + $delta;
                $played[$pid] = true;
            }
            foreach ([$left, $right] as $pid) {
                $elo[$pid] = $elo[$pid] ?? 1200;
                $played[$pid] = true;
            }
        }

        // Today hasn't ended yet, so it isn't counted.
        $creditDays($currentDay, Carbon::today());

        return ['beats' => $beats, 'defenses' => $defenses, 'days' => $days];
    }

    /**
     * The reigning champion: the player with the strictly highest current ELO.
     * Returns null when nobody has played yet or the top ELO is tied.
     *
     * @param  array<int, int>  $elo  playerId => current ELO
     * @param  array<int, bool>  $played  playerId => has entered the pool
     */
    private function reigningChampion(array $elo, array $played): ?int
    {
        $bestId = null;
        $bestElo = null;
        $tied = false;

        foreach (array_keys($played) as $pid) {
            $value = $elo[$pid] ?? 1200;
            if ($bestElo === null || $value > $bestElo) {
                $bestElo = $value;
                $bestId = $pid;
                $tied = false;
            } elseif ($value === $bestElo) {
                $tied = true;
            }
        }

        return $tied ? null : $bestId;
    }

    public function liveMatches(): JsonResponse
    {
        $matches = PingPongMatch::includingTournaments()->whereNotNull('started_at')
            ->whereNull('ended_at')
            ->where('started_at', '>=', now()->subHour())
            ->where('last_score_activity_at', '>=', now()->subSeconds(self::LIVE_MATCH_MAX_IDLE_SECONDS))
            ->with(['playerLeft', 'playerRight', 'currentServer', 'teamLeftPlayer2', 'teamRightPlayer2', 'recording'])
            ->orderBy('started_at', 'desc')
            ->get()
            ->map(function ($match) {
                $data = $match->toArray();
                $data['is_complete'] = false;
                $data['recording'] = $match->recording ? [
                    'status' => $match->recording->status,
                    'hls_url' => $match->recording->hls_url,
                    'wide_hls_url' => $match->recording->wide_hls_url,
                ] : null;

                return $data;
            });

        return response()->json($matches);
    }

    public function recentMatches(): JsonResponse
    {
        $matches = PingPongMatch::whereNotNull('ended_at')
            ->with(['playerLeft', 'playerRight', 'winner', 'teamLeftPlayer2', 'teamRightPlayer2'])
            ->orderByDesc('ended_at')
            ->limit(50)
            ->get()
            ->map(function (PingPongMatch $match) {
                $leftLabel = $match->isDoubles()
                    ? $match->playerLeft->name.' & '.($match->teamLeftPlayer2->name ?? '')
                    : $match->playerLeft->name;
                $rightLabel = $match->isDoubles()
                    ? $match->playerRight->name.' & '.($match->teamRightPlayer2->name ?? '')
                    : $match->playerRight->name;

                $leftWon = $match->winner_id === $match->player_left_id;

                return [
                    'id' => $match->id,
                    'mode' => $match->mode,
                    'free_play' => $match->free_play,
                    'logged' => $match->isLogged(),
                    'left_label' => $leftLabel,
                    'right_label' => $rightLabel,
                    'player_left_score' => $match->player_left_score,
                    'player_right_score' => $match->player_right_score,
                    'left_won' => $leftWon,
                    'ended_at' => $match->ended_at->toIso8601String(),
                    'ended_at_human' => $match->ended_at->diffForHumans(),
                    'duration_formatted' => $match->duration_formatted,
                ];
            });

        return response()->json($matches);
    }

    /**
     * Where the video archive is with this match's ball stats: the debug run's
     * progress, plus the newest run's stats and bounces once it is done. Proxied so the browser
     * never has to reach the archive's LAN address.
     */
    public function matchStats(int $id): JsonResponse
    {
        $match = PingPongMatch::includingTournaments()->with('recording')->findOrFail($id);
        $run = $match->recording?->stats_run;

        if (! $run) {
            // ponytail: a fresh finished match with no run yet is still uploading; an upload slower than 20 min shows nothing until a reload
            $uploading = $match->recording && $match->recording->status !== 'failed'
                && $match->ended_at?->gt(now()->subMinutes(20));

            return response()->json(['state' => $uploading ? 'pending' : 'none']);
        }

        // ponytail: the stats live on the server the videos are uploaded to, so its API base comes from the upload URL
        $api = Str::beforeLast(config('pingpong.video_upload_url'), '/videos');

        try {
            $job = Http::timeout(5)->get("{$api}/debug/{$run}")->throw()->json();
            $stats = Arr::only($job, ['state', 'stage', 'done', 'total']);

            if ($job['state'] === 'done') {
                // The bare video name ({match id}.mp4) aliases its highest-version run, so a re-run with a newer model shows up here
                $latest = Http::timeout(5)->get("{$api}/runs/{$match->id}")->throw()->json();
                $stats += Arr::only($latest, ['stats', 'bounces', 'table_m']);
            }
        } catch (ConnectionException|RequestException) {
            return response()->json(['state' => 'unavailable']);
        }

        return response()->json($stats);
    }

    /**
     * A match's points as a CSV, one row each. The video time is where the point
     * was scored in the main video, empty when the match has no finished video.
     */
    public function exportPoints(int $id): StreamedResponse
    {
        $match = PingPongMatch::includingTournaments()
            ->with(['playerLeft', 'playerRight', 'teamLeftPlayer2', 'teamRightPlayer2', 'points', 'recording'])
            ->findOrFail($id);

        $names = [
            'left' => collect([$match->playerLeft, $match->teamLeftPlayer2])->filter()->pluck('name')->join(' & '),
            'right' => collect([$match->playerRight, $match->teamRightPlayer2])->filter()->pluck('name')->join(' & '),
        ];
        $videoStart = $match->recording?->video_url ? $match->recording->created_at : null;

        return response()->streamDownload(function () use ($match, $names, $videoStart): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}"); // without it Excel garbles accented names

            fputcsv($out, [
                'point', 'video_time_seconds', 'scored_by', 'side', 'left_score', 'right_score',
                'cause', 'shot', 'error', 'serve', 'net_edge', 'table_edge', 'body_hit',
            ], escape: '');

            foreach ($match->points as $point) {
                fputcsv($out, [
                    $point->point_number,
                    $videoStart ? max(0, round($videoStart->diffInSeconds($point->created_at), 1)) : '',
                    $names[$point->scoring_side],
                    $point->scoring_side,
                    $point->left_score_after,
                    $point->right_score_after,
                    $point->point_cause,
                    $point->shot_type,
                    $point->error_type,
                    (int) $point->serve_point,
                    (int) $point->net_edge,
                    (int) $point->table_edge,
                    (int) $point->body_hit,
                ], escape: '');
            }

            fclose($out);
        }, "match-{$match->id}-points.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function getMatch(int $id): JsonResponse
    {
        $match = PingPongMatch::includingTournaments()->with(['playerLeft', 'playerRight', 'currentServer', 'winner', 'teamLeftPlayer2', 'teamRightPlayer2', 'points', 'recording'])
            ->findOrFail($id);

        $response = $match->toArray();
        $response['duration'] = $match->duration;
        $response['duration_formatted'] = $match->duration_formatted;
        $response['is_complete'] = $match->is_complete;
        $response['left_remote_connected'] = $match->left_remote_connected_at !== null;
        $response['right_remote_connected'] = $match->right_remote_connected_at !== null;

        if ($attribution = $match->resultAttribution()) {
            $response['result_attribution'] = [
                'verdict' => $attribution['verdict'],
                'player' => $attribution['player'] ? ['id' => $attribution['player']->id, 'name' => $attribution['player']->name] : null,
                'earned' => $attribution['earned'],
                'gift' => $attribution['gift'],
                'tagged' => $attribution['tagged'],
            ];
        }

        if (! $match->is_complete) {
            $response['win_probability'] = $this->winProbabilityService->forMatch($match);
        }

        if ($match->recording) {
            $response['recording'] = [
                'id' => $match->recording->id,
                'status' => $match->recording->status,
                'video_url' => $match->recording->video_url,
                'hls_url' => $match->recording->hls_url,
                'wide_video_url' => $match->recording->wide_video_url,
                'wide_hls_url' => $match->recording->wide_hls_url,
                'wide_offset_ms' => $match->recording->wide_offset_ms,
                'duration_seconds' => $match->recording->duration_seconds,
                'created_at' => $match->recording->created_at?->toISOString(),
            ];
        }

        if ($match->is_complete && $match->player_left_elo_before !== null) {
            $streakBonuses = PingPongRatingChange::where('match_id', $match->id)
                ->where('type', 'streak_bonus')
                ->pluck('rating_change', 'player_id');
            $breakerBonuses = PingPongRatingChange::where('match_id', $match->id)
                ->where('type', 'streak_breaker_bonus')
                ->pluck('rating_change', 'player_id');

            if ($match->isDoubles()) {
                $leftP1Bonus = $streakBonuses[$match->player_left_id] ?? 0;
                $leftP2Bonus = $streakBonuses[$match->team_left_player2_id] ?? 0;
                $rightP1Bonus = $streakBonuses[$match->player_right_id] ?? 0;
                $rightP2Bonus = $streakBonuses[$match->team_right_player2_id] ?? 0;

                $leftP1Breaker = $breakerBonuses[$match->player_left_id] ?? 0;
                $leftP2Breaker = $breakerBonuses[$match->team_left_player2_id] ?? 0;
                $rightP1Breaker = $breakerBonuses[$match->player_right_id] ?? 0;
                $rightP2Breaker = $breakerBonuses[$match->team_right_player2_id] ?? 0;

                $leftEloChange = $match->player_left_elo_after - $match->player_left_elo_before - $leftP1Bonus - $leftP1Breaker;
                $rightEloChange = $match->player_right_elo_after - $match->player_right_elo_before - $rightP1Bonus - $rightP1Breaker;

                $teamLeftAvg = (int) round(($match->player_left_elo_before + $match->team_left_player2_elo_before) / 2);
                $teamRightAvg = (int) round(($match->player_right_elo_before + $match->team_right_player2_elo_before) / 2);

                $leftAvgBonus = (int) round(($leftP1Bonus + $leftP2Bonus) / 2);
                $rightAvgBonus = (int) round(($rightP1Bonus + $rightP2Bonus) / 2);
                $leftAvgBreaker = (int) round(($leftP1Breaker + $leftP2Breaker) / 2);
                $rightAvgBreaker = (int) round(($rightP1Breaker + $rightP2Breaker) / 2);

                $response['elo_changes'] = [
                    'left' => [
                        'team_avg_before' => $teamLeftAvg,
                        'team_avg_after' => $teamLeftAvg + $leftEloChange + $leftAvgBonus + $leftAvgBreaker,
                        'change' => $leftEloChange,
                        'streak_bonus' => $leftAvgBonus,
                        'streak_breaker_bonus' => $leftAvgBreaker,
                        'player1' => ['before' => $match->player_left_elo_before, 'after' => $match->player_left_elo_after, 'streak_bonus' => $leftP1Bonus, 'streak_breaker_bonus' => $leftP1Breaker],
                        'player2' => ['before' => $match->team_left_player2_elo_before, 'after' => $match->team_left_player2_elo_after, 'streak_bonus' => $leftP2Bonus, 'streak_breaker_bonus' => $leftP2Breaker],
                    ],
                    'right' => [
                        'team_avg_before' => $teamRightAvg,
                        'team_avg_after' => $teamRightAvg + $rightEloChange + $rightAvgBonus + $rightAvgBreaker,
                        'change' => $rightEloChange,
                        'streak_bonus' => $rightAvgBonus,
                        'streak_breaker_bonus' => $rightAvgBreaker,
                        'player1' => ['before' => $match->player_right_elo_before, 'after' => $match->player_right_elo_after, 'streak_bonus' => $rightP1Bonus, 'streak_breaker_bonus' => $rightP1Breaker],
                        'player2' => ['before' => $match->team_right_player2_elo_before, 'after' => $match->team_right_player2_elo_after, 'streak_bonus' => $rightP2Bonus, 'streak_breaker_bonus' => $rightP2Breaker],
                    ],
                ];
            } else {
                $leftBonus = $streakBonuses[$match->player_left_id] ?? 0;
                $rightBonus = $streakBonuses[$match->player_right_id] ?? 0;
                $leftBreaker = $breakerBonuses[$match->player_left_id] ?? 0;
                $rightBreaker = $breakerBonuses[$match->player_right_id] ?? 0;

                $response['elo_changes'] = [
                    'left' => [
                        'before' => $match->player_left_elo_before,
                        'after' => $match->player_left_elo_after,
                        'change' => $match->player_left_elo_after - $match->player_left_elo_before - $leftBonus - $leftBreaker,
                        'streak_bonus' => $leftBonus,
                        'streak_breaker_bonus' => $leftBreaker,
                    ],
                    'right' => [
                        'before' => $match->player_right_elo_before,
                        'after' => $match->player_right_elo_after,
                        'change' => $match->player_right_elo_after - $match->player_right_elo_before - $rightBonus - $rightBreaker,
                        'streak_bonus' => $rightBonus,
                        'streak_breaker_bonus' => $rightBreaker,
                    ],
                ];
            }
        }

        // The match page's report: who served each point (unknown for matches that never
        // saved a first server), how the odds moved, and who stood near the two players
        // on the singles leaderboard when it ended.
        if ($match->is_complete && $match->mode === '1v1') {
            $response['points'] = $match->points->map(fn (PingPongPoint $point) => [
                ...$point->toArray(),
                'server_side' => $match->first_server_id ? $point->setRelation('match', $match)->serverSide() : null,
            ])->all();
            $response['win_probability_timeline'] = $this->winProbabilityService->timelineForMatch($match);

            if (isset($response['elo_changes'])) {
                $response['elo_field'] = $this->eloService->singlesFieldWhenMatchEnded($match);
            }
        }

        return response()->json($response);
    }

    public function eloPreview(int $id): JsonResponse
    {
        $match = PingPongMatch::includingTournaments()->findOrFail($id);

        if ($match->is_complete) {
            return response()->json(['error' => 'Match is already complete'], 422);
        }

        if ($match->isTournament()) {
            return response()->json(['error' => 'Tournament matches do not affect ELO'], 422);
        }

        if ($match->free_play) {
            return response()->json(['error' => 'Free play matches do not affect ELO'], 422);
        }

        return response()->json($this->eloService->previewMatchResult($match));
    }

    public function createMatch(Request $request): JsonResponse
    {
        $mode = $request->input('mode', '1v1');

        $rules = [
            'mode' => 'sometimes|in:1v1,2v2',
            'player_left_id' => 'required|exists:players,id',
            'player_right_id' => 'required|exists:players,id|different:player_left_id',
            'first_server_id' => 'required|exists:players,id',
            'office_id' => 'nullable|integer|exists:offices,id',
        ];

        if ($mode === '2v2') {
            $rules['team_left_player2_id'] = 'required|exists:players,id|different:player_left_id|different:player_right_id';
            $rules['team_right_player2_id'] = 'required|exists:players,id|different:player_left_id|different:player_right_id|different:team_left_player2_id';
        }

        $validated = $request->validate($rules);

        $matchData = [
            'mode' => $mode,
            'office_id' => $validated['office_id'] ?? null,
            'player_left_id' => $validated['player_left_id'],
            'player_right_id' => $validated['player_right_id'],
            'player_left_score' => 0,
            'player_right_score' => 0,
            'first_server_id' => $validated['first_server_id'],
            'current_server_id' => $validated['first_server_id'],
            'serve_count' => 0,
            'started_at' => now(),
            'last_score_activity_at' => now(),
        ];

        if ($mode === '2v2') {
            $matchData['team_left_player2_id'] = $validated['team_left_player2_id'];
            $matchData['team_right_player2_id'] = $validated['team_right_player2_id'];
        }

        $match = PingPongMatch::create($matchData);

        $match->load(['playerLeft', 'playerRight', 'currentServer', 'teamLeftPlayer2', 'teamRightPlayer2']);

        try {
            $this->videoRecordingService->startRecording($match);
        } catch (\Throwable $e) {
            // Don't fail match creation if recording fails
            \Illuminate\Support\Facades\Log::warning('Failed to start recording', [
                'match_id' => $match->id,
                'error' => $e->getMessage(),
            ]);
        }

        broadcast(new LiveMatchStarted($match));
        SendMatchStartedNotificationJob::dispatch($match->id);

        return response()->json($match, 201);
    }

    public function updateScore(Request $request, int $id): JsonResponse
    {
        $match = PingPongMatch::includingTournaments()->findOrFail($id);

        if ($match->is_complete) {
            return response()->json(['error' => 'Match is already complete'], 422);
        }

        $validated = $request->validate([
            'side' => 'required|in:left,right',
            'action' => 'required|in:increment,decrement',
        ]);

        $match->last_score_activity_at = now();

        $scoreField = $validated['side'] === 'left' ? 'player_left_score' : 'player_right_score';

        $createdPoint = null;
        if ($validated['action'] === 'increment') {
            $match->$scoreField += 1;

            $pointNumber = $match->points()->count() + 1;
            $createdPoint = PingPongPoint::create([
                'match_id' => $match->id,
                'scoring_side' => $validated['side'],
                'point_number' => $pointNumber,
                'left_score_after' => $match->player_left_score,
                'right_score_after' => $match->player_right_score,
            ]);
        } else {
            $match->$scoreField = max(0, $match->$scoreField - 1);

            // Remove the last recorded point if it exists. Reorder is required because
            // the points() relation applies a default ASC orderBy.
            $lastPoint = $match->points()->reorder('point_number', 'desc')->first();
            if ($lastPoint) {
                $lastPoint->delete();
            }
        }

        $match->updateServer();

        $winnerId = $match->checkWinCondition();
        $eloChanges = null;

        if ($winnerId) {
            $match->winner_id = $winnerId;
            $match->ended_at = now();
            $match->save();

            if ($match->isTournament()) {
                $this->tournamentService->recordResult($match);
            } elseif ($match->isRanked()) {
                $eloChanges = $this->eloService->applyMatchResult($match);
            }

            // Keep filming a little longer so the stream (and video) show the final rally
            $recording = $match->recording;
            if ($recording && $recording->status === 'recording') {
                try {
                    $this->videoRecordingService->stopRecordingAfterTail($match);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Failed to stop recording', [
                        'match_id' => $match->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        } else {
            $match->save();
        }

        $match->load(['playerLeft', 'playerRight', 'currentServer', 'winner', 'teamLeftPlayer2', 'teamRightPlayer2']);

        // Live win-probability, recomputed after every point. Set as an attribute so
        // it rides along in both the broadcast payload (toArray) and the response.
        $match->setAttribute('win_probability', $this->winProbabilityService->forMatch($match));

        broadcast(new MatchScoreUpdated($match));

        if ($validated['action'] === 'increment') {
            if ($match->winner_id) {
                $this->lights->trigger($match, 'win', $match->winner_id === $match->player_left_id ? 'left' : 'right');
            } else {
                $this->lights->trigger($match, 'point', $validated['side']);
            }
        }

        $response = $match->toArray();
        $response['duration'] = $match->duration;
        $response['duration_formatted'] = $match->duration_formatted;
        $response['is_complete'] = $match->is_complete;
        $response['last_point_id'] = $createdPoint?->id;

        if ($eloChanges) {
            $response['elo_changes'] = $eloChanges;
        }

        if ($match->is_complete) {
            $response['points'] = $match->points()->get()->toArray();
            $recording = $match->recording()->first();
            if ($recording) {
                $response['recording'] = [
                    'status' => $recording->status,
                    'video_url' => $recording->video_url,
                    'wide_video_url' => $recording->wide_video_url,
                ];
            }
        }

        return response()->json($response);
    }

    public function tagPoint(Request $request, int $pointId): JsonResponse
    {
        $point = PingPongPoint::findOrFail($pointId);
        $match = $point->match;

        if (! $match) {
            return response()->json(['error' => 'Match not found'], 422);
        }

        $validated = $request->validate([
            'shot_type' => 'nullable|in:forehand,backhand',
            'net_edge' => 'sometimes|boolean',
            'table_edge' => 'sometimes|boolean',
            'clip_requested' => 'sometimes|boolean',
            'point_cause' => 'nullable|in:winner,opponent_error',
            'error_type' => 'nullable|in:net,long_wide',
            'serve_point' => 'sometimes|boolean',
            'body_hit' => 'sometimes|boolean',
        ]);

        if (array_key_exists('shot_type', $validated)) {
            $point->shot_type = $validated['shot_type'];
        }
        if (array_key_exists('net_edge', $validated)) {
            $point->net_edge = (bool) $validated['net_edge'];
        }
        if (array_key_exists('table_edge', $validated)) {
            $point->table_edge = (bool) $validated['table_edge'];
        }
        if (array_key_exists('clip_requested', $validated)) {
            $point->clip_requested = (bool) $validated['clip_requested'];
        }
        if (array_key_exists('error_type', $validated)) {
            $point->error_type = $validated['error_type'];
        }
        if (array_key_exists('serve_point', $validated)) {
            $point->serve_point = (bool) $validated['serve_point'];
        }
        if (array_key_exists('body_hit', $validated)) {
            $point->body_hit = (bool) $validated['body_hit'];
        }
        if (array_key_exists('point_cause', $validated)) {
            $point->point_cause = $validated['point_cause'];
            // error_type only applies to error points; clear it on a winner.
            if ($point->point_cause === 'winner') {
                $point->error_type = null;
            }
        }

        $point->save();

        return response()->json([
            'id' => $point->id,
            'shot_type' => $point->shot_type,
            'net_edge' => $point->net_edge,
            'table_edge' => $point->table_edge,
            'clip_requested' => $point->clip_requested,
            'point_cause' => $point->point_cause,
            'error_type' => $point->error_type,
            'serve_point' => $point->serve_point,
            'body_hit' => $point->body_hit,
        ]);
    }

    public function liveRecording(): JsonResponse
    {
        $recording = $this->videoRecordingService->getActiveRecording();

        // A tailing recording is still on air for viewers already watching, but it's not a live match to join
        if (! $recording || $this->videoRecordingService->isTailing($recording)) {
            return response()->json(['active' => false]);
        }

        // Not on air until ffmpeg writes its playlist; watchers hear `stream.ready` when it does
        if (! $this->videoRecordingService->isStreamReady($recording)) {
            return response()->json(['active' => false]);
        }

        $match = $recording->match()->with(['playerLeft', 'playerRight', 'teamLeftPlayer2', 'teamRightPlayer2'])->first();

        return response()->json([
            'active' => true,
            'match_id' => $recording->match_id,
            'hls_url' => $recording->hls_url,
            'wide_hls_url' => $recording->wide_hls_url,
            'match' => $match,
        ]);
    }

    public function startRecording(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'match_id' => 'required|integer|exists:ping_pong_matches,id',
        ]);

        $match = PingPongMatch::includingTournaments()->findOrFail($validated['match_id']);

        if ($match->is_complete) {
            return response()->json(['error' => 'Match is already complete'], 422);
        }

        if ($match->recording && $match->recording->status === 'recording') {
            return response()->json(['error' => 'Already recording'], 422);
        }

        try {
            $recording = $this->videoRecordingService->startRecording($match);

            return response()->json(['status' => $recording->status, 'match_id' => $match->id]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function stopRecording(Request $request): JsonResponse
    {
        $active = $this->videoRecordingService->getActiveRecording();

        if (! $active) {
            return response()->json(['error' => 'No active recording'], 404);
        }

        try {
            $recording = $this->videoRecordingService->stopRecording($active->match);

            return response()->json(['status' => $recording->status, 'video_url' => $recording->video_url]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function listRecordings(): JsonResponse
    {
        $recordings = PingPongRecording::with(['match.playerLeft', 'match.playerRight', 'match.winner'])
            ->whereIn('status', ['completed', 'recording'])
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($rec) {
                return [
                    'id' => $rec->id,
                    'match_id' => $rec->match_id,
                    'status' => $rec->status,
                    'video_url' => $rec->video_url,
                    'wide_video_url' => $rec->wide_video_url,
                    'file_size' => $rec->file_size,
                    'duration_seconds' => $rec->duration_seconds,
                    'created_at' => $rec->created_at,
                    'player_left_id' => $rec->match?->player_left_id,
                    'player_right_id' => $rec->match?->player_right_id,
                    'player_left' => $rec->match?->playerLeft?->name,
                    'player_right' => $rec->match?->playerRight?->name,
                    'player_left_score' => $rec->match?->player_left_score,
                    'player_right_score' => $rec->match?->player_right_score,
                    'winner' => $rec->match?->winner?->name,
                    'mode' => $rec->match?->mode,
                ];
            });

        return response()->json($recordings);
    }

    public function deleteRecording(int $id): JsonResponse
    {
        $recording = PingPongRecording::findOrFail($id);

        // Delete the MP4 file if it exists
        if ($recording->video_path) {
            $fullPath = storage_path('app/public/'.$recording->video_path);
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }
        }

        $recording->delete();

        return response()->json(['deleted' => true]);
    }

    public function createClip(Request $request, ClipExtractionService $clipService): JsonResponse
    {
        $validated = $request->validate([
            'recording_id' => 'required|integer|exists:ping_pong_recordings,id',
            'player_id' => 'required|integer|exists:players,id',
            'start' => 'required|numeric|min:0',
            'end' => 'required|numeric|gt:start',
        ]);

        $recording = PingPongRecording::findOrFail($validated['recording_id']);

        if ($recording->status !== 'completed') {
            return response()->json([
                'error' => 'Recording is not ready (status: '.$recording->status.')',
            ], 422);
        }

        $match = $recording->match;
        $participantIds = array_filter([
            $match?->player_left_id,
            $match?->player_right_id,
            $match?->team_left_player2_id,
            $match?->team_right_player2_id,
        ]);

        if (! in_array((int) $validated['player_id'], $participantIds, true)) {
            return response()->json([
                'error' => 'Selected player did not participate in this match',
            ], 422);
        }

        try {
            $clip = $clipService->extract(
                $recording,
                (float) $validated['start'],
                (float) $validated['end'],
                (int) $validated['player_id'],
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }

        if ($clip->status === 'failed') {
            return response()->json([
                'error' => 'Clip extraction failed',
                'details' => $clip->error_message,
            ], 500);
        }

        return response()->json($this->serializeClip($clip->load('player')), 201);
    }

    public function listClips(Request $request): JsonResponse
    {
        $query = PingPongClip::with('player')->orderByDesc('created_at');

        if ($request->filled('recording_id')) {
            $query->where('recording_id', (int) $request->query('recording_id'));
        }

        if ($request->filled('match_id')) {
            $query->where('match_id', (int) $request->query('match_id'));
        }

        if ($request->filled('player_id')) {
            $query->where('player_id', (int) $request->query('player_id'));
        }

        return response()->json(
            $query->get()->map(fn (PingPongClip $clip) => $this->serializeClip($clip))
        );
    }

    public function deleteClip(int $id): JsonResponse
    {
        $clip = PingPongClip::findOrFail($id);

        if ($clip->clip_path) {
            $fullPath = storage_path('app/public/'.$clip->clip_path);
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }
        }

        $clip->delete();

        return response()->json(['deleted' => true]);
    }

    public function playerHighlights(int $id): JsonResponse
    {
        Player::findOrFail($id);

        $clips = PingPongClip::with(['match.playerLeft', 'match.playerRight', 'match.teamLeftPlayer2', 'match.teamRightPlayer2'])
            ->where('player_id', $id)
            ->where('status', 'ready')
            ->orderByDesc('created_at')
            ->get()
            ->map(function (PingPongClip $clip) {
                $match = $clip->match;
                $leftLabel = $match
                    ? ($match->isDoubles()
                        ? ($match->playerLeft->name ?? '?').' & '.($match->teamLeftPlayer2->name ?? '?')
                        : ($match->playerLeft->name ?? '?'))
                    : '?';
                $rightLabel = $match
                    ? ($match->isDoubles()
                        ? ($match->playerRight->name ?? '?').' & '.($match->teamRightPlayer2->name ?? '?')
                        : ($match->playerRight->name ?? '?'))
                    : '?';

                return [
                    'id' => $clip->id,
                    'match_id' => $clip->match_id,
                    'recording_id' => $clip->recording_id,
                    'start_seconds' => $clip->start_seconds,
                    'end_seconds' => $clip->end_seconds,
                    'duration_seconds' => $clip->duration_seconds,
                    'url' => $clip->clip_url,
                    'file_size' => $clip->file_size,
                    'created_at' => $clip->created_at?->toIso8601String(),
                    'match' => $match ? [
                        'id' => $match->id,
                        'mode' => $match->mode,
                        'left_label' => $leftLabel,
                        'right_label' => $rightLabel,
                        'player_left_score' => $match->player_left_score,
                        'player_right_score' => $match->player_right_score,
                        'ended_at' => $match->ended_at?->toIso8601String(),
                    ] : null,
                ];
            });

        return response()->json($clips);
    }

    private function serializeClip(PingPongClip $clip): array
    {
        return [
            'id' => $clip->id,
            'recording_id' => $clip->recording_id,
            'match_id' => $clip->match_id,
            'player_id' => $clip->player_id,
            'player_name' => $clip->player?->name,
            'start_seconds' => $clip->start_seconds,
            'end_seconds' => $clip->end_seconds,
            'duration_seconds' => $clip->duration_seconds,
            'url' => $clip->clip_url,
            'file_size' => $clip->file_size,
            'status' => $clip->status,
            'error_message' => $clip->error_message,
            'created_at' => $clip->created_at?->toIso8601String(),
        ];
    }

    public function connectRemote(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'side' => 'required|in:left,right',
        ]);

        $match = PingPongMatch::includingTournaments()->findOrFail($id);

        $field = $validated['side'] === 'left' ? 'left_remote_connected_at' : 'right_remote_connected_at';

        if ($match->$field === null) {
            $match->$field = now();
            $match->save();
        }

        return response()->json([
            'connected' => true,
            'left_remote_connected' => $match->left_remote_connected_at !== null,
            'right_remote_connected' => $match->right_remote_connected_at !== null,
        ]);
    }

    public function rematch(int $id): JsonResponse
    {
        $previousMatch = PingPongMatch::includingTournaments()->findOrFail($id);

        if (! $previousMatch->is_complete) {
            return response()->json(['error' => 'Previous match is not complete'], 422);
        }

        // If a rematch lobby was already created for this match, reuse it (handles
        // races where both remotes click rematch at roughly the same time).
        $existing = PingPongLobby::where('rematch_of_match_id', $id)
            ->where('status', 'waiting')
            ->first();

        if ($existing) {
            return response()->json([
                'lobby_code' => $existing->code,
                'mode' => $existing->mode,
            ]);
        }

        $lobby = PingPongLobby::create([
            'code' => PingPongLobby::generateCode(),
            'mode' => $previousMatch->mode,
            'free_play' => $previousMatch->free_play,
            'office_id' => $previousMatch->office_id,
            'host_token' => \Illuminate\Support\Str::random(64),
            'status' => 'waiting',
            'expires_at' => now()->addYears(10),
            'rematch_of_match_id' => $previousMatch->id,
        ]);

        $players = [
            ['player_id' => $previousMatch->player_left_id, 'side' => 'left'],
            ['player_id' => $previousMatch->player_right_id, 'side' => 'right'],
        ];

        if ($previousMatch->isDoubles()) {
            $players[] = ['player_id' => $previousMatch->team_left_player2_id, 'side' => 'left'];
            $players[] = ['player_id' => $previousMatch->team_right_player2_id, 'side' => 'right'];
        }

        foreach ($players as $p) {
            if (! $p['player_id']) {
                continue;
            }
            PingPongLobbyParticipant::create([
                'lobby_id' => $lobby->id,
                'player_id' => $p['player_id'],
                'side' => $p['side'],
                'session_token' => \Illuminate\Support\Str::random(64),
                'last_seen_at' => now(),
            ]);
        }

        broadcast(new MatchRematched($previousMatch->id, $lobby->code, $lobby->mode));

        return response()->json([
            'lobby_code' => $lobby->code,
            'mode' => $lobby->mode,
        ], 201);
    }

    public function abandonMatch(int $id): JsonResponse
    {
        $match = PingPongMatch::includingTournaments()->findOrFail($id);

        if ($match->is_complete) {
            return response()->json(['error' => 'Match is already complete'], 422);
        }

        $matchId = $match->id;

        // Stop and delete recording if present
        $recording = $match->recording;
        if ($recording) {
            if ($recording->status === 'recording') {
                try {
                    $this->videoRecordingService->stopRecording($match);
                    $recording->refresh();
                } catch (\Throwable $e) {
                    // Continue with cleanup even if stop fails
                }
            }

            if ($recording->video_path) {
                $fullPath = storage_path('app/public/'.$recording->video_path);
                if (file_exists($fullPath)) {
                    unlink($fullPath);
                }
            }

            $recording->delete();
        }

        // Delete points and match
        $match->points()->delete();
        $match->delete();

        broadcast(new MatchAbandoned($matchId));

        return response()->json(['abandoned' => true]);
    }

    public function playerStatsApi(Request $request, int $id): JsonResponse
    {
        $player = Player::findOrFail($id);
        $mode = $request->query('mode', '1v1');

        $rating = PingPongRating::where('player_id', $id)->where('mode', $mode)->first();
        $elo = $rating ? $rating->elo_rating : 1200;

        $totalGames = PingPongMatch::whereNotNull('ended_at')
            ->where('mode', $mode)
            ->where(function ($q) use ($id) {
                $q->where('player_left_id', $id)
                    ->orWhere('player_right_id', $id)
                    ->orWhere('team_left_player2_id', $id)
                    ->orWhere('team_right_player2_id', $id);
            })
            ->count();

        $wins = PingPongMatch::whereNotNull('ended_at')
            ->where('mode', $mode)
            ->whereNotNull('winner_id')
            ->where(function ($q) use ($id) {
                $q->where(function ($q2) use ($id) {
                    $q2->whereColumn('winner_id', 'player_left_id')
                        ->where(function ($q3) use ($id) {
                            $q3->where('player_left_id', $id)
                                ->orWhere('team_left_player2_id', $id);
                        });
                })
                    ->orWhere(function ($q2) use ($id) {
                        $q2->whereColumn('winner_id', 'player_right_id')
                            ->where(function ($q3) use ($id) {
                                $q3->where('player_right_id', $id)
                                    ->orWhere('team_right_player2_id', $id);
                            });
                    });
            })
            ->count();

        $losses = $totalGames - $wins;
        $winRate = $totalGames > 0 ? round(($wins / $totalGames) * 100) : 0;

        $avgDuration = PingPongMatch::whereNotNull('ended_at')
            ->where('mode', $mode)
            ->where(function ($q) use ($id) {
                $q->where('player_left_id', $id)
                    ->orWhere('player_right_id', $id)
                    ->orWhere('team_left_player2_id', $id)
                    ->orWhere('team_right_player2_id', $id);
            })
            ->selectRaw('AVG(CAST((julianday(ended_at) - julianday(started_at)) * 86400 AS INTEGER)) as avg_duration')
            ->value('avg_duration');

        $avgDurationFormatted = null;
        if ($avgDuration) {
            $avgSeconds = (int) round($avgDuration);
            $avgDurationFormatted = sprintf('%d:%02d', floor($avgSeconds / 60), $avgSeconds % 60);
        }

        // Current streak (using existing helper methods)
        $winStreak = $this->getCurrentWinStreak($id, $mode);
        $loseStreak = $this->getCurrentLosingStreak($id, $mode);
        $streak = max($winStreak, $loseStreak);
        $streakType = $winStreak >= $loseStreak ? ($winStreak > 0 ? 'W' : null) : 'L';

        // Fetch recent matches for highest streak calculation (free play never counts toward streaks)
        $recentMatches = PingPongMatch::whereNotNull('ended_at')
            ->where('mode', $mode)
            ->where('free_play', false)
            ->where(function ($q) use ($id) {
                $q->where('player_left_id', $id)
                    ->orWhere('player_right_id', $id)
                    ->orWhere('team_left_player2_id', $id)
                    ->orWhere('team_right_player2_id', $id);
            })
            ->orderBy('ended_at', 'desc')
            ->get();

        // Avg duration when winning vs losing
        $playerMatchesQuery = fn () => PingPongMatch::whereNotNull('ended_at')
            ->where('mode', $mode)
            ->where(function ($q) use ($id) {
                $q->where('player_left_id', $id)
                    ->orWhere('player_right_id', $id)
                    ->orWhere('team_left_player2_id', $id)
                    ->orWhere('team_right_player2_id', $id);
            });

        $winMatchIds = $playerMatchesQuery()
            ->whereNotNull('winner_id')
            ->get()
            ->filter(function ($m) use ($id) {
                $onLeft = $m->player_left_id === $id || $m->team_left_player2_id === $id;
                $leftWon = $m->winner_id === $m->player_left_id;

                return ($onLeft && $leftWon) || (! $onLeft && ! $leftWon);
            })
            ->pluck('id');

        $lossMatchIds = $playerMatchesQuery()
            ->whereNotNull('winner_id')
            ->get()
            ->filter(function ($m) use ($id) {
                $onLeft = $m->player_left_id === $id || $m->team_left_player2_id === $id;
                $leftWon = $m->winner_id === $m->player_left_id;

                return ! (($onLeft && $leftWon) || (! $onLeft && ! $leftWon));
            })
            ->pluck('id');

        $formatDuration = function ($avg) {
            if (! $avg) {
                return null;
            }
            $s = (int) round($avg);

            return sprintf('%d:%02d', floor($s / 60), $s % 60);
        };

        $avgDurationWin = $winMatchIds->isNotEmpty()
            ? PingPongMatch::whereIn('id', $winMatchIds)
                ->selectRaw('AVG(CAST((julianday(ended_at) - julianday(started_at)) * 86400 AS INTEGER)) as avg_duration')
                ->value('avg_duration')
            : null;

        $avgDurationLoss = $lossMatchIds->isNotEmpty()
            ? PingPongMatch::whereIn('id', $lossMatchIds)
                ->selectRaw('AVG(CAST((julianday(ended_at) - julianday(started_at)) * 86400 AS INTEGER)) as avg_duration')
                ->value('avg_duration')
            : null;

        // Avg points scored when winning vs losing
        $avgPlayerScore = function ($matchIds) use ($id) {
            if ($matchIds->isEmpty()) {
                return null;
            }
            $matches = PingPongMatch::whereIn('id', $matchIds)->get();
            $total = 0;
            foreach ($matches as $m) {
                $onLeft = $m->player_left_id === $id || $m->team_left_player2_id === $id;
                $total += $onLeft ? $m->player_left_score : $m->player_right_score;
            }

            return round($total / $matches->count(), 1);
        };

        $avgPointsWin = $avgPlayerScore($winMatchIds);
        $avgPointsLoss = $avgPlayerScore($lossMatchIds);

        // Biggest score difference when winning and losing
        $scoreDiff = function ($matchIds) use ($id) {
            if ($matchIds->isEmpty()) {
                return null;
            }
            $matches = PingPongMatch::whereIn('id', $matchIds)->get();
            $maxDiff = 0;
            foreach ($matches as $m) {
                $onLeft = $m->player_left_id === $id || $m->team_left_player2_id === $id;
                $playerScore = $onLeft ? $m->player_left_score : $m->player_right_score;
                $oppScore = $onLeft ? $m->player_right_score : $m->player_left_score;
                $maxDiff = max($maxDiff, abs($playerScore - $oppScore));
            }

            return $maxDiff;
        };

        $biggestDiffWin = $scoreDiff($winMatchIds);
        $biggestDiffLoss = $scoreDiff($lossMatchIds);

        // Highest win streak and lose streak ever
        $highestWinStreak = 0;
        $highestLoseStreak = 0;
        $currentWinRun = 0;
        $currentLoseRun = 0;
        foreach ($recentMatches->reverse() as $match) {
            $onLeftTeam = $match->player_left_id === $id || $match->team_left_player2_id === $id;
            $leftWon = $match->winner_id === $match->player_left_id;
            $won = ($onLeftTeam && $leftWon) || (! $onLeftTeam && ! $leftWon);

            if ($won) {
                $currentWinRun++;
                $currentLoseRun = 0;
                $highestWinStreak = max($highestWinStreak, $currentWinRun);
            } else {
                $currentLoseRun++;
                $currentWinRun = 0;
                $highestLoseStreak = max($highestLoseStreak, $currentLoseRun);
            }
        }

        // Highest ELO ever (peak rating from completed matches)
        $eloMatches = PingPongMatch::whereNotNull('ended_at')
            ->where('mode', $mode)
            ->where(function ($q) use ($id) {
                $q->where('player_left_id', $id)
                    ->orWhere('player_right_id', $id)
                    ->orWhere('team_left_player2_id', $id)
                    ->orWhere('team_right_player2_id', $id);
            })
            ->get(['player_left_id', 'player_right_id', 'team_left_player2_id', 'team_right_player2_id',
                'player_left_elo_after', 'player_right_elo_after', 'team_left_player2_elo_after', 'team_right_player2_elo_after']);

        $highestElo = $eloMatches->map(function ($m) use ($id) {
            if ($m->player_left_id === $id) {
                return $m->player_left_elo_after;
            }
            if ($m->player_right_id === $id) {
                return $m->player_right_elo_after;
            }
            if ($m->team_left_player2_id === $id) {
                return $m->team_left_player2_elo_after;
            }
            if ($m->team_right_player2_id === $id) {
                return $m->team_right_player2_elo_after;
            }

            return null;
        })->filter()->max();

        // Best side: left or right with most wins
        $leftWins = PingPongMatch::whereNotNull('ended_at')
            ->where('mode', $mode)
            ->whereNotNull('winner_id')
            ->whereColumn('winner_id', 'player_left_id')
            ->where(function ($q) use ($id) {
                $q->where('player_left_id', $id)->orWhere('team_left_player2_id', $id);
            })
            ->count();

        $rightWins = PingPongMatch::whereNotNull('ended_at')
            ->where('mode', $mode)
            ->whereNotNull('winner_id')
            ->whereColumn('winner_id', 'player_right_id')
            ->where(function ($q) use ($id) {
                $q->where('player_right_id', $id)->orWhere('team_right_player2_id', $id);
            })
            ->count();

        $bestSide = match (true) {
            $leftWins > $rightWins => 'left',
            $rightWins > $leftWins => 'right',
            default => 'tie',
        };

        return response()->json([
            'player' => ['id' => $player->id, 'name' => $player->name],
            'elo_rating' => $elo,
            'highest_elo' => $highestElo,
            'wins' => $wins,
            'losses' => $losses,
            'win_rate' => $winRate,
            'games_played' => $totalGames,
            'avg_duration' => $avgDurationFormatted,
            'avg_duration_win' => $formatDuration($avgDurationWin),
            'avg_duration_loss' => $formatDuration($avgDurationLoss),
            'streak' => $streak,
            'streak_type' => $streakType,
            'best_side' => $bestSide,
            'left_wins' => $leftWins,
            'right_wins' => $rightWins,
            'highest_win_streak' => $highestWinStreak,
            'highest_lose_streak' => $highestLoseStreak,
            'avg_points_win' => $avgPointsWin,
            'avg_points_loss' => $avgPointsLoss,
            'biggest_diff_win' => $biggestDiffWin,
            'biggest_diff_loss' => $biggestDiffLoss,
        ]);
    }

    public function playerPointTags(int $id): JsonResponse
    {
        Player::findOrFail($id);

        $stats = $this->pointTagStatsService->getStats($id, '1v1');

        if (! $stats) {
            return response()->json(['has_tags' => false]);
        }

        $denom = max(1, $stats['total']);

        return response()->json([
            'has_tags' => true,
            'total' => $stats['total'],
            'tagged' => $stats['tagged'],
            'rows' => [
                ['key' => 'forehand', 'label' => 'Forehand', 'count' => $stats['forehand'], 'pct' => round(($stats['forehand'] / $denom) * 100, 1)],
                ['key' => 'backhand', 'label' => 'Backhand', 'count' => $stats['backhand'], 'pct' => round(($stats['backhand'] / $denom) * 100, 1)],
                ['key' => 'net', 'label' => 'Net edge', 'count' => $stats['net'], 'pct' => round(($stats['net'] / $denom) * 100, 1)],
                ['key' => 'opponent_error', 'label' => 'Their error', 'count' => $stats['opponent_error'], 'pct' => round(($stats['opponent_error'] / $denom) * 100, 1)],
                ['key' => 'untagged', 'label' => 'Untagged', 'count' => $stats['untagged'], 'pct' => round(($stats['untagged'] / $denom) * 100, 1)],
            ],
        ]);
    }

    public function playerPointTagsComparativeHistory(int $id): JsonResponse
    {
        Player::findOrFail($id);

        $history = $this->pointTagStatsService->getComparativeHistory($id);

        if (! $history) {
            return response()->json(['weeks' => [], 'series' => []]);
        }

        return response()->json($history);
    }

    public function playerPointTagHistory(int $id, string $tag): JsonResponse
    {
        Player::findOrFail($id);

        if (! $this->pointTagStatsService->isValidTag($tag)) {
            return response()->json(['error' => 'Invalid tag'], 422);
        }

        $history = $this->pointTagStatsService->getTagHistory($id, $tag);

        if (! $history) {
            return response()->json(['tag' => $tag, 'label' => null, 'points' => []]);
        }

        return response()->json($history);
    }

    public function practiceInsights(int $id, PracticeInsightsService $service): JsonResponse
    {
        Player::findOrFail($id);

        return response()->json($service->forPlayer($id));
    }

    public function awards(Request $request, PointAwardsService $service): JsonResponse
    {
        $window = $request->query('window') === 'month' ? 'month' : 'all';

        return response()->json([
            'window' => $window,
            'awards' => $service->getAwards($window),
        ]);
    }

    public function eloHistory(Request $request, int $id): JsonResponse
    {
        $player = Player::findOrFail($id);
        $mode = $request->query('mode', '1v1');

        $changes = PingPongRatingChange::where('player_id', $id)
            ->where('mode', $mode)
            ->currentSeason()
            ->orderBy('created_at')
            ->get();

        $changesByDay = [];
        foreach ($changes as $change) {
            $dayStr = $change->created_at->copy()->startOfDay()->toDateString();
            $changesByDay[$dayStr][] = (int) $change->rating_change;
        }

        $firstChange = $changes->first();
        if (! $firstChange) {
            return response()->json([
                'player' => ['id' => $player->id, 'name' => $player->name],
                'mode' => $mode,
                'history' => [],
                'candles' => [],
            ]);
        }
        $startDate = $firstChange->created_at->copy()->startOfDay();
        $endDate = now()->startOfDay();
        $history = [];
        $candles = [];
        $current = $startDate->copy();
        $running = 1200;

        while ($current->lte($endDate)) {
            $dayStr = $current->toDateString();
            $open = $running;
            $deltas = $changesByDay[$dayStr] ?? [];

            if (! empty($deltas)) {
                $high = $open;
                $low = $open;
                foreach ($deltas as $delta) {
                    $running += $delta;
                    $high = max($high, $running);
                    $low = min($low, $running);
                }
                $close = $running;
            } else {
                $close = $open;
                $high = $low = $open;
            }

            $history[] = [
                'rating_after' => $close,
                'created_at' => $current->toIso8601String(),
            ];
            $candles[] = [
                'date' => $dayStr,
                'open' => $open,
                'high' => $high,
                'low' => $low,
                'close' => $close,
                'created_at' => $current->toIso8601String(),
            ];
            $current->addDay();
        }

        return response()->json([
            'player' => ['id' => $player->id, 'name' => $player->name],
            'mode' => $mode,
            'history' => $history,
            'candles' => $candles,
        ]);
    }

    /**
     * ELO over time for the top N ranked players, aligned on a shared daily axis.
     * Powers the multi-line league chart on the ping-pong home page.
     */
    public function topEloHistory(Request $request): JsonResponse
    {
        $mode = $request->query('mode', '1v1');
        $limit = max(1, min((int) $request->query('limit', 6), 12));

        // Candidate players: anyone who has played a completed match in this mode.
        $matchQuery = PingPongMatch::whereNotNull('ended_at')->where('mode', $mode);
        $playerIds = (clone $matchQuery)->select('player_left_id')->distinct()->pluck('player_left_id')
            ->merge((clone $matchQuery)->select('player_right_id')->distinct()->pluck('player_right_id'));
        if ($mode === '2v2') {
            $playerIds = $playerIds
                ->merge((clone $matchQuery)->whereNotNull('team_left_player2_id')->select('team_left_player2_id')->distinct()->pluck('team_left_player2_id'))
                ->merge((clone $matchQuery)->whereNotNull('team_right_player2_id')->select('team_right_player2_id')->distinct()->pluck('team_right_player2_id'));
        }
        $playerIds = $playerIds->unique();

        // Keep only players active within the last 2 weeks (mirrors the leaderboard).
        $activityCutoff = now()->subWeeks(2);
        $playerIds = $playerIds->filter(function ($playerId) use ($mode, $activityCutoff) {
            return PingPongMatch::whereNotNull('ended_at')
                ->where('mode', $mode)
                ->where('ended_at', '>=', $activityCutoff)
                ->where(function ($q) use ($playerId) {
                    $q->where('player_left_id', $playerId)
                        ->orWhere('player_right_id', $playerId)
                        ->orWhere('team_left_player2_id', $playerId)
                        ->orWhere('team_right_player2_id', $playerId);
                })
                ->exists();
        });

        // Rank by current ELO desc, take top N (mirrors the leaderboard ordering).
        $ranked = $playerIds
            ->map(function ($playerId) use ($mode) {
                $player = Player::find($playerId);
                if (! $player) {
                    return null;
                }
                $rating = PingPongRating::where('player_id', $playerId)->where('mode', $mode)->first();

                return [
                    'player_id' => $playerId,
                    'player_name' => $player->name,
                    'elo_rating' => $rating ? $rating->elo_rating : 1200,
                ];
            })
            ->filter()
            ->sortByDesc('elo_rating')
            ->take($limit)
            ->values();

        if ($ranked->isEmpty()) {
            return response()->json(['mode' => $mode, 'dates' => [], 'series' => []]);
        }

        // Pull every rating change for the ranked players in chronological order.
        $changes = PingPongRatingChange::whereIn('player_id', $ranked->pluck('player_id'))
            ->where('mode', $mode)
            ->currentSeason()
            ->orderBy('created_at')
            ->get();

        $deltasByPlayerDay = []; // [playerId][dateStr] => list<int>
        $firstDayByPlayer = [];
        foreach ($changes as $change) {
            $dayStr = $change->created_at->copy()->startOfDay()->toDateString();
            $deltasByPlayerDay[$change->player_id][$dayStr][] = (int) $change->rating_change;
            if (! isset($firstDayByPlayer[$change->player_id])) {
                $firstDayByPlayer[$change->player_id] = $dayStr;
            }
        }

        if (empty($firstDayByPlayer)) {
            return response()->json(['mode' => $mode, 'dates' => [], 'series' => []]);
        }

        // Shared date axis from the earliest first-match day to today.
        $globalStart = Carbon::parse(min($firstDayByPlayer))->startOfDay();
        $endDate = now()->startOfDay();
        $dates = [];
        for ($d = $globalStart->copy(); $d->lte($endDate); $d->addDay()) {
            $dates[] = $d->toDateString();
        }

        // Per-player daily close, carried forward; null before the player's first match.
        $series = $ranked->map(function ($entry) use ($dates, $deltasByPlayerDay, $firstDayByPlayer) {
            $pid = $entry['player_id'];
            $firstDay = $firstDayByPlayer[$pid] ?? null;
            $running = 1200;
            $values = [];
            foreach ($dates as $dayStr) {
                if ($firstDay === null || $dayStr < $firstDay) {
                    $values[] = null;

                    continue;
                }
                foreach ($deltasByPlayerDay[$pid][$dayStr] ?? [] as $delta) {
                    $running += $delta;
                }
                $values[] = $running;
            }

            return [
                'player_id' => $pid,
                'player_name' => $entry['player_name'],
                'elo_rating' => $entry['elo_rating'],
                'values' => $values,
            ];
        })->values();

        return response()->json([
            'mode' => $mode,
            'dates' => $dates,
            'series' => $series,
        ]);
    }

    public function playerMatches(Request $request, int $id): JsonResponse
    {
        $player = Player::findOrFail($id);
        $mode = $request->query('mode', '1v1');

        $matches = PingPongMatch::whereNotNull('ended_at')
            ->where('mode', $mode)
            ->where(function ($q) use ($id) {
                $q->where('player_left_id', $id)
                    ->orWhere('player_right_id', $id)
                    ->orWhere('team_left_player2_id', $id)
                    ->orWhere('team_right_player2_id', $id);
            })
            ->with(['playerLeft', 'playerRight', 'winner', 'teamLeftPlayer2', 'teamRightPlayer2'])
            ->orderBy('ended_at', 'desc')
            ->get()
            ->map(function ($match) use ($id) {
                $onLeftTeam = $match->player_left_id === $id || $match->team_left_player2_id === $id;
                $leftWon = $match->winner_id === $match->player_left_id;
                $won = ($onLeftTeam && $leftWon) || (! $onLeftTeam && ! $leftWon);

                $playerScore = $onLeftTeam ? $match->player_left_score : $match->player_right_score;
                $opponentScore = $onLeftTeam ? $match->player_right_score : $match->player_left_score;

                if ($match->isDoubles()) {
                    $opponent = $onLeftTeam
                        ? $match->playerRight->name.' & '.($match->teamRightPlayer2->name ?? '')
                        : $match->playerLeft->name.' & '.($match->teamLeftPlayer2->name ?? '');
                } else {
                    $opponent = $onLeftTeam ? $match->playerRight : $match->playerLeft;
                    $opponent = ['id' => $opponent->id, 'name' => $opponent->name];
                }

                return [
                    'id' => $match->id,
                    'mode' => $match->mode,
                    'free_play' => $match->free_play,
                    'logged' => $match->isLogged(),
                    'opponent' => $opponent,
                    'player_score' => $playerScore,
                    'opponent_score' => $opponentScore,
                    'won' => $won,
                    'duration_formatted' => $match->duration_formatted,
                    'ended_at' => $match->ended_at->toIso8601String(),
                    'ended_at_human' => $match->ended_at->diffForHumans(),
                ];
            });

        return response()->json([
            'player' => ['id' => $player->id, 'name' => $player->name],
            'matches' => $matches,
        ]);
    }

    public function headToHead(Request $request, int $id): JsonResponse
    {
        $player = Player::findOrFail($id);
        $mode = $request->query('mode', '1v1');

        $completedMatches = PingPongMatch::whereNotNull('ended_at')
            ->where('mode', $mode)
            ->where(function ($q) use ($id) {
                $q->where('player_left_id', $id)
                    ->orWhere('player_right_id', $id)
                    ->orWhere('team_left_player2_id', $id)
                    ->orWhere('team_right_player2_id', $id);
            })
            ->with(['playerLeft', 'playerRight', 'teamLeftPlayer2', 'teamRightPlayer2'])
            ->get();

        $h2h = [];
        foreach ($completedMatches as $match) {
            $onLeftTeam = $match->player_left_id === $id || $match->team_left_player2_id === $id;
            $leftWon = $match->winner_id === $match->player_left_id;
            $won = ($onLeftTeam && $leftWon) || (! $onLeftTeam && ! $leftWon);

            if ($match->isDoubles()) {
                // Key by opposing team (sorted IDs for consistency)
                $oppIds = $onLeftTeam
                    ? [$match->player_right_id, $match->team_right_player2_id]
                    : [$match->player_left_id, $match->team_left_player2_id];
                sort($oppIds);
                $key = implode('-', $oppIds);

                $oppNames = $onLeftTeam
                    ? $match->playerRight->name.' & '.($match->teamRightPlayer2->name ?? '')
                    : $match->playerLeft->name.' & '.($match->teamLeftPlayer2->name ?? '');

                if (! isset($h2h[$key])) {
                    $h2h[$key] = ['opponent' => $oppNames, 'wins' => 0, 'losses' => 0];
                }
            } else {
                $opponentId = $onLeftTeam ? $match->player_right_id : $match->player_left_id;
                $opponent = $onLeftTeam ? $match->playerRight : $match->playerLeft;
                $key = (string) $opponentId;

                if (! isset($h2h[$key])) {
                    $h2h[$key] = [
                        'opponent' => ['id' => $opponent->id, 'name' => $opponent->name, 'avatar_url' => $opponent->avatarUrl()],
                        'wins' => 0,
                        'losses' => 0,
                    ];
                }
            }

            if ($won) {
                $h2h[$key]['wins']++;
            } else {
                $h2h[$key]['losses']++;
            }
        }

        $records = collect(array_values($h2h))->sortByDesc(function ($r) {
            return $r['wins'] + $r['losses'];
        })->values();

        return response()->json([
            'player' => ['id' => $player->id, 'name' => $player->name],
            'records' => $records,
        ]);
    }

    public function matchup(
        Request $request,
        int $playerA,
        int $playerB,
        MatchupAnalysisService $service,
    ): JsonResponse {
        [$a, $b] = $this->resolveMatchupPlayers($playerA, $playerB);

        $limit = (int) $request->query('limit', MatchupAnalysisService::DEFAULT_GAME_LIMIT);
        $limit = max(1, min($limit, MatchupAnalysisService::MAX_GAME_LIMIT));
        $offset = max(0, (int) $request->query('offset', 0));

        return response()->json($service->forPlayers($a, $b, $limit, $offset));
    }

    /**
     * A matchup needs two distinct, existing players.
     *
     * @return array{0: Player, 1: Player}
     */
    private function resolveMatchupPlayers(int $playerA, int $playerB): array
    {
        abort_if($playerA === $playerB, 404);

        return [Player::findOrFail($playerA), Player::findOrFail($playerB)];
    }

    public function weeklyStats(int $id): JsonResponse
    {
        $player = Player::findOrFail($id);

        $matches = PingPongMatch::whereNotNull('ended_at')
            ->whereNotNull('winner_id')
            ->where('mode', '1v1')
            ->where(function ($q) use ($id) {
                $q->where('player_left_id', $id)->orWhere('player_right_id', $id);
            })
            ->with(['playerLeft:id,name', 'playerRight:id,name'])
            ->get();

        $weekMap = [];
        $oppMap = [];
        $cellMap = [];

        foreach ($matches as $match) {
            $onLeft = $match->player_left_id === $id;
            $opp = $onLeft ? $match->playerRight : $match->playerLeft;
            if (! $opp) {
                continue;
            }

            $won = ($onLeft && $match->winner_id === $match->player_left_id)
                || (! $onLeft && $match->winner_id === $match->player_right_id);

            $weekStart = Carbon::parse($match->ended_at)->startOfWeek();
            $weekKey = $weekStart->toDateString();

            if (! isset($weekMap[$weekKey])) {
                $weekMap[$weekKey] = [
                    'week_start' => $weekKey,
                    'week_label' => $weekStart->format('M j'),
                ];
            }

            if (! isset($oppMap[$opp->id])) {
                $oppMap[$opp->id] = ['id' => $opp->id, 'name' => $opp->name, 'games' => 0];
            }
            $oppMap[$opp->id]['games']++;

            $cellKey = $weekKey.'|'.$opp->id;
            if (! isset($cellMap[$cellKey])) {
                $cellMap[$cellKey] = [
                    'week' => $weekKey,
                    'opponent_id' => $opp->id,
                    'wins' => 0,
                    'losses' => 0,
                ];
            }
            if ($won) {
                $cellMap[$cellKey]['wins']++;
            } else {
                $cellMap[$cellKey]['losses']++;
            }
        }

        ksort($weekMap);
        $weeks = array_values($weekMap);

        // Sort opponents by total games desc, cap top 12 to keep chart readable
        uasort($oppMap, fn ($a, $b) => $b['games'] <=> $a['games']);
        $opponents = array_values(array_map(
            fn ($o) => ['id' => $o['id'], 'name' => $o['name'], 'games' => $o['games']],
            array_slice($oppMap, 0, 12, true)
        ));
        $keepIds = array_flip(array_column($opponents, 'id'));

        $cells = [];
        foreach ($cellMap as $c) {
            if (! isset($keepIds[$c['opponent_id']])) {
                continue;
            }
            $games = $c['wins'] + $c['losses'];
            $cells[] = [
                'week' => $c['week'],
                'opponent_id' => $c['opponent_id'],
                'wins' => $c['wins'],
                'losses' => $c['losses'],
                'games' => $games,
                'win_rate' => $games > 0 ? round($c['wins'] / $games, 4) : 0,
            ];
        }

        return response()->json([
            'player' => ['id' => $player->id, 'name' => $player->name],
            'weeks' => $weeks,
            'opponents' => $opponents,
            'cells' => $cells,
        ]);
    }
}
