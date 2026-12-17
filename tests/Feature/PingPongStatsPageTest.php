<?php

namespace Tests\Feature;

use App\Games\PingPong\Models\PingPongMatch;
use App\Games\PingPong\Models\PingPongPoint;
use App\Games\PingPong\Models\PingPongRatingChange;
use App\Games\PingPong\Models\PingPongSeason;
use App\Games\PingPong\Models\PingPongTournament;
use App\Games\PingPong\Services\OfficeStatsService;
use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PingPongStatsPageTest extends TestCase
{
    use RefreshDatabase;

    private Player $ann;

    private Player $bob;

    private Player $cy;

    protected function setUp(): void
    {
        parent::setUp();
        config(['pingpong.offices_timezone' => 'America/Toronto']);
        $this->travelTo(Carbon::parse('2026-12-16 17:00:00', 'UTC'));
        $this->ann = Player::create(['name' => 'Ann']);
        $this->bob = Player::create(['name' => 'Bob']);
        $this->cy = Player::create(['name' => 'Cy']);
    }

    /**
     * A completed game, left player first.
     *
     * @param  array<string, mixed>  $attrs
     */
    private function game(Player $left, Player $right, int $leftScore, int $rightScore, string $endedAt, int $minutes = 5, array $attrs = []): PingPongMatch
    {
        $ended = Carbon::parse($endedAt, 'UTC');

        return PingPongMatch::create(array_merge([
            'mode' => '1v1',
            'player_left_id' => $left->id,
            'player_right_id' => $right->id,
            'player_left_score' => $leftScore,
            'player_right_score' => $rightScore,
            'winner_id' => $leftScore > $rightScore ? $left->id : $right->id,
            'started_at' => $ended->copy()->subMinutes($minutes),
            'ended_at' => $ended,
        ], $attrs));
    }

    private function summary(): array
    {
        return app(OfficeStatsService::class)->build();
    }

    public function test_page_renders_the_office_totals_and_records(): void
    {
        $this->game($this->ann, $this->bob, 11, 9, '2026-12-14 17:00:00', 6);
        $this->game($this->ann, $this->bob, 13, 11, '2026-12-15 17:00:00', 12);

        $this->get('/games/ping-pong/stats')->assertOk()
            ->assertSee('data-total-games>2</div>', false)
            ->assertSee('Longest game')
            ->assertSee('12:00')
            ->assertSee('13–11');
    }

    public function test_page_renders_without_any_game(): void
    {
        $this->get('/games/ping-pong/stats')->assertOk()
            ->assertSee('No games yet: records start with the first one.');
    }

    public function test_totals_count_every_completed_official_game_and_time_only_real_timed_ones(): void
    {
        $this->game($this->ann, $this->bob, 11, 9, '2026-12-14 17:00:00', 6);
        $this->game($this->ann, $this->cy, 11, 3, '2026-12-14 18:00:00', 4, ['logged_at' => now()]);
        // Left open over lunch: counted, but not timed.
        $this->game($this->bob, $this->cy, 11, 7, '2026-12-14 19:00:00', 90);
        // A tournament game and one still being played don't count.
        $tournament = PingPongTournament::create(['name' => 'Cup', 'status' => 'completed']);
        $this->game($this->ann, $this->bob, 11, 0, '2026-12-14 20:00:00', 5, ['tournament_id' => $tournament->id]);
        PingPongMatch::create(['mode' => '1v1', 'player_left_id' => $this->ann->id, 'player_right_id' => $this->bob->id, 'started_at' => now()]);

        $totals = $this->summary()['totals'];

        $this->assertSame(3, $totals['games']);
        $this->assertSame(20 + 14 + 18, $totals['points']);
        $this->assertSame(1, $totals['timed_games']);
        $this->assertSame(360, $totals['seconds']);
        $this->assertSame(3, $totals['players']);
    }

    public function test_weeks_and_heatmap_are_in_the_offices_time_and_the_heatmap_skips_logged_games(): void
    {
        // Monday Dec 14, 12:00 in Toronto (17:00 UTC), started at 11:55.
        $this->game($this->ann, $this->bob, 11, 9, '2026-12-14 17:00:00');
        // Sunday Dec 13, 21:30 in Toronto, but already Monday in UTC: last week, a Sunday.
        $this->game($this->ann, $this->bob, 11, 9, '2026-12-14 02:30:00');
        $this->game($this->ann, $this->bob, 11, 9, '2026-12-15 17:00:00', 5, ['logged_at' => now()]);

        $summary = $this->summary();
        $weeks = collect($summary['weeks']);

        $this->assertCount(OfficeStatsService::WEEKS, $weeks);
        $this->assertSame(['week_start' => '2026-12-14', 'games' => 2], $weeks->last());
        $this->assertSame(['week_start' => '2026-12-07', 'games' => 1], $weeks->get(OfficeStatsService::WEEKS - 2));
        $this->assertSame(1, $summary['heatmap'][0][11]);
        $this->assertSame(1, $summary['heatmap'][6][21]);
        $this->assertSame(2, array_sum(array_map('array_sum', $summary['heatmap'])));
    }

    public function test_records_leave_out_free_play_and_find_the_streak_upset_peak_and_comeback(): void
    {
        // Ann wins three in a row, Bob ends it, then Ann wins two.
        foreach (['2026-12-01', '2026-12-02', '2026-12-03'] as $day) {
            $this->game($this->ann, $this->bob, 11, 5, $day.' 17:00:00');
        }
        $upset = $this->game($this->ann, $this->bob, 9, 11, '2026-12-04 17:00:00', 5, [
            'player_left_elo_before' => 1400, 'player_right_elo_before' => 1250,
            'player_left_elo_after' => 1385, 'player_right_elo_after' => 1265,
        ]);
        $this->game($this->ann, $this->cy, 11, 2, '2026-12-05 17:00:00', 5, ['player_left_elo_after' => 1420]);
        $comeback = $this->game($this->cy, $this->ann, 11, 13, '2026-12-06 17:00:00', 5);
        foreach ([[1, 0], [2, 0], [3, 0], [4, 0], [5, 0], [6, 0], [6, 1], [6, 2]] as $i => [$left, $right]) {
            PingPongPoint::create(['match_id' => $comeback->id, 'scoring_side' => $right ? 'right' : 'left', 'point_number' => $i + 1, 'left_score_after' => $left, 'right_score_after' => $right]);
        }
        // Free play: longer and higher than anything, never a record.
        $this->game($this->bob, $this->cy, 25, 23, '2026-12-07 17:00:00', 25, ['free_play' => true, 'player_left_elo_after' => 1900]);

        $records = $this->summary()['records'];

        $this->assertSame(['Ann', 3], [$records['longest_streak']['player'], $records['longest_streak']['length']]);
        $this->assertSame([$upset->id, 150, 'Bob'], [$records['biggest_upset']['match_id'], $records['biggest_upset']['gap'], $records['biggest_upset']['winner']]);
        $this->assertSame(['Ann', 1420], [$records['highest_elo']['player'], $records['highest_elo']['elo']]);
        $this->assertSame([$comeback->id, 6, 'Ann'], [$records['biggest_comeback']['match_id'], $records['biggest_comeback']['deficit'], $records['biggest_comeback']['winner']]);
        $this->assertSame([$comeback->id, 24], [$records['most_points']['match_id'], $records['most_points']['points']]);
        $this->assertSame(300, $records['longest_game']['seconds']);
    }

    public function test_past_seasons_show_their_ranked_podium(): void
    {
        $this->travelTo(Carbon::parse('2026-11-10 12:00:00', 'UTC'));
        foreach ([$this->ann, $this->bob, $this->cy, $this->ann, $this->bob] as $i => $player) {
            $match = $this->game($this->ann, $this->bob, 11, 5, '2026-11-10 1'.$i.':00:00');
            PingPongRatingChange::create(['player_id' => $player->id, 'match_id' => $match->id, 'mode' => '1v1', 'type' => 'match', 'rating_change' => 10]);
        }
        $this->travelTo(Carbon::parse('2026-12-16 17:00:00', 'UTC'));
        PingPongSeason::current()->update(['started_at' => '2026-11-01', 'ended_at' => '2026-12-01', 'standings' => ['1v1' => [
            ['player_id' => $this->bob->id, 'rank' => 1, 'elo_rating' => 1300],
            ['player_id' => $this->cy->id, 'rank' => 2, 'elo_rating' => 1290],
            ['player_id' => $this->ann->id, 'rank' => 3, 'elo_rating' => 1250],
        ]]]);
        PingPongSeason::create(['name' => 'Season 2', 'started_at' => '2026-12-01']);

        $seasons = $this->summary()['seasons'];

        // Cy played once: not ranked, so Ann is second.
        $this->assertCount(1, $seasons);
        $this->assertSame(['Bob', 'Ann'], array_column($seasons[0]['podium'], 'player'));
        $this->assertSame([1, 2], array_column($seasons[0]['podium'], 'rank'));
        $this->get('/games/ping-pong/stats')->assertOk()->assertSee('Past seasons')->assertSee('/games/ping-pong/seasons/'.$seasons[0]['id'], false);
    }

    public function test_the_summary_is_cached(): void
    {
        Cache::forget(OfficeStatsService::CACHE_KEY);
        $this->game($this->ann, $this->bob, 11, 9, '2026-12-14 17:00:00');
        $this->assertSame(1, app(OfficeStatsService::class)->summary()['totals']['games']);

        $this->game($this->ann, $this->bob, 11, 9, '2026-12-15 17:00:00');
        $this->assertSame(1, app(OfficeStatsService::class)->summary()['totals']['games']);
    }
}
