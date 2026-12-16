<?php

namespace Tests\Feature;

use App\Games\PingPong\Models\PingPongMatch;
use App\Games\PingPong\Models\PingPongPoint;
use App\Games\PingPong\Models\PingPongRatingChange;
use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * What the match page's report reads from GET /api/matches/{id} on a finished
 * singles match: each point's server, the win-chance timeline and the players
 * near the two on the leaderboard when the match ended.
 */
class PingPongMatchReportTest extends TestCase
{
    use RefreshDatabase;

    private Player $ada;

    private Player $bo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ada = Player::create(['name' => 'Ada']);
        $this->bo = Player::create(['name' => 'Bo']);
    }

    /**
     * A finished 1v1 match, Ada left serving first, from a list of scoring sides.
     *
     * @param  list<'left'|'right'>  $sides
     * @param  array<string, mixed>  $attributes
     */
    private function playedMatch(array $sides, array $attributes = []): PingPongMatch
    {
        $left = $right = 0;
        foreach ($sides as $side) {
            $side === 'left' ? $left++ : $right++;
        }

        $match = PingPongMatch::create([
            'mode' => '1v1',
            'player_left_id' => $this->ada->id,
            'player_right_id' => $this->bo->id,
            'player_left_score' => $left,
            'player_right_score' => $right,
            'winner_id' => $left > $right ? $this->ada->id : $this->bo->id,
            'first_server_id' => $this->ada->id,
            'current_server_id' => $this->ada->id,
            'serve_count' => 0,
            'started_at' => Carbon::parse('2026-12-10 12:00:00'),
            'ended_at' => Carbon::parse('2026-12-10 12:10:00'),
            'player_left_elo_before' => 1200,
            'player_right_elo_before' => 1200,
            'player_left_elo_after' => 1216,
            'player_right_elo_after' => 1184,
            ...$attributes,
        ]);

        $left = $right = 0;
        foreach ($sides as $i => $side) {
            $side === 'left' ? $left++ : $right++;
            PingPongPoint::create([
                'match_id' => $match->id,
                'scoring_side' => $side,
                'point_number' => $i + 1,
                'left_score_after' => $left,
                'right_score_after' => $right,
            ]);
        }

        return $match;
    }

    /** Some other finished 1v1 match, to fill the leaderboard or the head-to-head. */
    private function otherMatch(Player $left, Player $right, string $endedAt, ?Player $winner = null): PingPongMatch
    {
        return PingPongMatch::create([
            'mode' => '1v1',
            'player_left_id' => $left->id,
            'player_right_id' => $right->id,
            'player_left_score' => 11,
            'player_right_score' => 3,
            'winner_id' => ($winner ?? $left)->id,
            'started_at' => Carbon::parse($endedAt)->subMinutes(5),
            'ended_at' => Carbon::parse($endedAt),
        ]);
    }

    private function ratingChange(Player $player, int $change, string $at, string $type = 'match'): void
    {
        $row = PingPongRatingChange::create(['player_id' => $player->id, 'mode' => '1v1', 'type' => $type, 'rating_change' => $change]);
        $row->forceFill(['created_at' => Carbon::parse($at)])->save();
    }

    public function test_each_point_says_who_served_it(): void
    {
        // 10-10 after twenty points, then deuce: the serve changes every point.
        $sides = [...array_fill(0, 10, 'left'), ...array_fill(0, 10, 'right'), 'left', 'right', 'left', 'left'];
        $match = $this->playedMatch($sides);

        $points = $this->getJson("/games/ping-pong/api/matches/{$match->id}")->assertOk()->json('points');

        $servers = array_column($points, 'server_side');
        $this->assertSame(['left', 'left', 'right', 'right', 'left', 'left'], array_slice($servers, 0, 6));
        // Points 21 to 24 are played at 10-10 or later: left, right, left, right.
        $this->assertSame(['left', 'right', 'left', 'right'], array_slice($servers, 20, 4));
    }

    public function test_the_server_is_unknown_when_the_match_saved_no_first_server(): void
    {
        $match = $this->playedMatch(['left', 'right'], ['first_server_id' => null]);

        $points = $this->getJson("/games/ping-pong/api/matches/{$match->id}")->json('points');

        $this->assertSame([null, null], array_column($points, 'server_side'));
    }

    public function test_the_timeline_starts_from_the_ratings_before_and_ends_decided(): void
    {
        $match = $this->playedMatch([...array_fill(0, 11, 'left')], [
            'player_left_elo_before' => 1400,
            'player_right_elo_before' => 1200,
        ]);

        $timeline = $this->getJson("/games/ping-pong/api/matches/{$match->id}")->json('win_probability_timeline');

        $this->assertCount(12, $timeline);
        $this->assertGreaterThan(50, $timeline[0]);
        $this->assertSame(100, $timeline[11]);
        for ($i = 1; $i < 12; $i++) {
            $this->assertGreaterThanOrEqual($timeline[$i - 1], $timeline[$i], 'Ada only scores, so her chance never drops');
        }
    }

    public function test_the_timeline_ignores_games_played_after_the_match(): void
    {
        $match = $this->playedMatch(['right', 'left', ...array_fill(0, 10, 'left')]);

        $before = $this->getJson("/games/ping-pong/api/matches/{$match->id}")->json('win_probability_timeline');
        $this->assertSame(50, $before[0]);

        // Ada wins every game against Bo afterwards: the replay mustn't know.
        foreach (range(1, 5) as $day) {
            $this->otherMatch($this->ada, $this->bo, "2026-12-1{$day} 15:00:00");
        }

        $after = $this->getJson("/games/ping-pong/api/matches/{$match->id}")->json('win_probability_timeline');
        $this->assertSame($before, $after);
    }

    public function test_the_field_is_the_leaderboard_when_the_match_ended(): void
    {
        $cy = Player::create(['name' => 'Cy']);
        $di = Player::create(['name' => 'Di']);
        $ed = Player::create(['name' => 'Ed']);

        // Cy and Di played in the two weeks before; Ed last played a month before.
        $this->otherMatch($cy, $di, '2026-12-05 10:00:00');
        $this->otherMatch($ed, $cy, '2026-11-10 10:00:00');
        $this->ratingChange($cy, 40, '2026-11-10 10:00:00');
        $this->ratingChange($cy, 16, '2026-12-05 10:00:00');
        $this->ratingChange($di, -16, '2026-12-05 10:00:00');
        // A season reset and Cy's later games don't count: only what stood at 12:10 that day.
        $this->ratingChange($cy, -56, '2026-12-08 09:00:00', 'season_reset');
        $this->ratingChange($cy, 99, '2026-12-12 09:00:00');

        $match = $this->playedMatch([...array_fill(0, 11, 'left')]);

        $field = $this->getJson("/games/ping-pong/api/matches/{$match->id}")->json('elo_field');

        $this->assertSame([['Cy', 1200], ['Di', 1184]], array_map(fn ($p) => [$p['name'], $p['elo']], $field));
    }

    public function test_doubles_and_logged_matches_have_no_report(): void
    {
        $logged = $this->playedMatch([], ['player_left_score' => 11, 'player_right_score' => 7, 'winner_id' => $this->ada->id, 'logged_at' => now()]);
        $response = $this->getJson("/games/ping-pong/api/matches/{$logged->id}")->assertOk();
        $this->assertSame([], $response->json('points'));
        $this->assertSame([50], $response->json('win_probability_timeline'));

        $cy = Player::create(['name' => 'Cy']);
        $di = Player::create(['name' => 'Di']);
        $doubles = $this->playedMatch(['left'], ['mode' => '2v2', 'team_left_player2_id' => $cy->id, 'team_right_player2_id' => $di->id]);
        $response = $this->getJson("/games/ping-pong/api/matches/{$doubles->id}")->assertOk();
        $this->assertNull($response->json('win_probability_timeline'));
        $this->assertNull($response->json('elo_field'));
        $this->assertArrayNotHasKey('server_side', $response->json('points.0'));
    }
}
