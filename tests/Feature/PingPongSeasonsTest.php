<?php

namespace Tests\Feature;

use App\Games\PingPong\Models\PingPongMatch;
use App\Games\PingPong\Models\PingPongRating;
use App\Games\PingPong\Models\PingPongSeason;
use App\Games\PingPong\Models\PingPongTournament;
use App\Games\PingPong\Services\EloService;
use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Seasons: ELO starts over at 1200 in each, the ended one keeps its final
 * leaderboard, and profiles show all-time stats with this season's ELO.
 */
class PingPongSeasonsTest extends TestCase
{
    use RefreshDatabase;

    private EloService $eloService;

    private Player $ada;

    private Player $bo;

    private Player $cy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-30 15:00:00'));
        $this->eloService = app(EloService::class);
        $this->ada = Player::create(['name' => 'Ada']);
        $this->bo = Player::create(['name' => 'Bo']);
        $this->cy = Player::create(['name' => 'Cy']);
    }

    private function play(Player $winner, Player $loser, ?Player $winnerMate = null, ?Player $loserMate = null): void
    {
        $match = PingPongMatch::create([
            'mode' => $winnerMate ? '2v2' : '1v1',
            'player_left_id' => $winner->id,
            'team_left_player2_id' => $winnerMate?->id,
            'player_right_id' => $loser->id,
            'team_right_player2_id' => $loserMate?->id,
            'first_server_id' => $winner->id,
            'player_left_score' => 11,
            'player_right_score' => 7,
            'winner_id' => $winner->id,
            'started_at' => now()->subMinutes(10),
            'ended_at' => now(),
        ]);
        $this->eloService->applyMatchResult($match);
        $this->travel(1)->minute();
    }

    private function newSeason(string $answer = 'yes'): void
    {
        $this->artisan('pingpong:new-season')
            ->expectsConfirmation('End '.PingPongSeason::current()->name.', save its standings and reset every ELO to 1200?', $answer)
            ->assertSuccessful();
        $this->travel(1)->minute();
    }

    private function elo(Player $player, string $mode = '1v1'): ?int
    {
        return PingPongRating::where('player_id', $player->id)->where('mode', $mode)->value('elo_rating');
    }

    public function test_a_new_season_saves_the_final_leaderboard_and_resets_every_elo(): void
    {
        $dan = Player::create(['name' => 'Dan']);
        // A rating with no change log behind it (seeded): it starts over too.
        $eve = Player::create(['name' => 'Eve']);
        PingPongRating::create(['player_id' => $eve->id, 'mode' => '1v1', 'elo_rating' => 1500]);

        $this->play($this->ada, $this->bo);
        $this->play($this->ada, $this->cy, $this->bo, $dan);

        $this->newSeason();

        $ended = PingPongSeason::where('name', 'Season 1')->sole();
        $this->assertNotNull($ended->ended_at);
        $this->assertSame([
            ['player_id' => $this->ada->id, 'rank' => 1, 'elo_rating' => 1216],
            ['player_id' => $this->bo->id, 'rank' => 2, 'elo_rating' => 1184],
        ], $ended->standings['1v1']);
        // Ties share a rank.
        $this->assertEquals(
            [$this->ada->id => 1, $this->bo->id => 1, $this->cy->id => 3, $dan->id => 3],
            collect($ended->standings['2v2'])->pluck('rank', 'player_id')->all(),
        );

        // Profiles show 1v1 seasons only: Dan played nothing but 2v2.
        $this->get("/games/ping-pong/players/{$dan->id}")->assertOk()->assertDontSee('Past Seasons');

        $this->assertSame('Season 2', PingPongSeason::current()->name);
        $this->assertSame([1200], PingPongRating::distinct()->pluck('elo_rating')->all());
        foreach ([$this->ada, $this->bo, $this->cy, $dan, $eve] as $player) {
            $this->assertSame(1200, $this->eloService->getEloFromHistory($player->id));
            $this->assertSame(1200, $this->eloService->getEloFromHistory($player->id, '2v2'));
        }
    }

    public function test_declining_keeps_the_season_going(): void
    {
        $this->play($this->ada, $this->bo);

        $this->newSeason('no');

        $this->assertSame('Season 1', PingPongSeason::current()->name);
        $this->assertSame(1216, $this->elo($this->ada));
    }

    public function test_a_new_season_starts_on_the_1st_at_midnight_in_the_offices_timezone(): void
    {
        $this->play($this->ada, $this->bo);

        // Midnight UTC is still Dec 31 at 19:00 in Quebec.
        $this->travelTo(Carbon::parse('2027-01-01 00:00:00'));
        $this->artisan('schedule:run')->assertSuccessful();
        $this->assertSame('Season 1', PingPongSeason::current()->name);

        $this->travelTo(Carbon::parse('2027-01-01 05:00:00'));
        $this->artisan('schedule:run')->assertSuccessful();
        $this->assertSame('Season 2', PingPongSeason::current()->name);
        $this->assertSame(1216, PingPongSeason::where('name', 'Season 1')->sole()->standings['1v1'][0]['elo_rating']);
        $this->assertSame(1200, $this->elo($this->ada));
    }

    public function test_elo_starts_over_while_the_other_stats_stay_all_time(): void
    {
        $this->play($this->ada, $this->bo);
        $this->play($this->ada, $this->bo);
        $adaSeason1 = $this->elo($this->ada);

        $this->travel(1)->day();
        $this->newSeason();
        $this->play($this->bo, $this->ada);

        $this->assertSame(1216, $this->elo($this->bo));
        $this->assertSame(1216, $this->eloService->getEloFromHistory($this->bo->id));

        // The ELO graphs show this season only: from its first day, from 1200.
        $candles = $this->getJson("/games/ping-pong/api/players/{$this->bo->id}/elo-history")->json('candles');
        $this->assertSame(
            [['2026-12-01', 1200, 1216, 1200, 1216]],
            array_map(fn (array $day) => [$day['date'], $day['open'], $day['high'], $day['low'], $day['close']], $candles),
        );
        $top = $this->getJson('/games/ping-pong/api/elo-history/top')->json();
        $this->assertSame(['2026-12-01'], $top['dates']);
        $this->assertSame([1216], collect($top['series'])->firstWhere('player_id', $this->bo->id)['values']);

        $this->getJson("/games/ping-pong/api/players/{$this->ada->id}/stats")
            ->assertOk()
            ->assertJson(['elo_rating' => 1184, 'wins' => 2, 'losses' => 1, 'games_played' => 3]);

        $this->newSeason();

        $this->assertSame([
            ['player_id' => $this->bo->id, 'rank' => 1, 'elo_rating' => 1216],
            ['player_id' => $this->ada->id, 'rank' => 2, 'elo_rating' => 1184],
        ], PingPongSeason::where('name', 'Season 2')->sole()->standings['1v1']);
        $this->assertSame(1200, $this->eloService->getEloFromHistory($this->bo->id));

        $this->get("/games/ping-pong/players/{$this->ada->id}")
            ->assertOk()
            ->assertSee('Season 3 ELO')
            // One game in Season 2 (two are needed to be ranked), two in Season 1.
            ->assertSeeInOrder(['Past Seasons', 'Season 2', 'Unranked', '1184 ELO', 'Season 1', '#1', "{$adaSeason1} ELO"]);
    }

    public function test_on_the_day_a_season_starts_the_rank_arrows_count_from_its_start(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 15:00:00'));
        $this->play($this->ada, $this->bo);
        $this->travelTo(Carbon::parse('2026-11-30 09:00:00'));
        $this->play($this->bo, $this->cy);
        $this->newSeason();
        $this->play($this->cy, $this->ada);

        // Everyone was at 1200 when the season began: no moves yet, not moves from last season's board.
        $this->assertSame(
            [0, 0, 0],
            collect($this->getJson('/games/ping-pong/api/leaderboard?mode=1v1')->assertOk()->json())->pluck('rank_delta')->all(),
        );
    }

    public function test_the_champion_columns_count_this_season_only(): void
    {
        $this->play($this->ada, $this->bo);
        $this->newSeason();

        // Bo is the new season's first #1; Ada beating him dethrones a champion,
        // not defends last season's title.
        $this->play($this->bo, $this->cy);
        $this->play($this->ada, $this->bo);

        $ada = collect($this->getJson('/games/ping-pong/api/leaderboard?mode=1v1')->assertOk()->json())
            ->firstWhere('player_id', $this->ada->id);
        $this->assertSame(1, $ada['champion_beats']);
        $this->assertSame(0, $ada['title_defenses']);
    }

    public function test_last_seasons_podium_wears_a_medal_on_the_ping_pong_pages(): void
    {
        [$dan, $eve, $fay, $gil] = collect(['Dan', 'Eve', 'Fay', 'Gil'])->map(fn (string $name) => Player::create(['name' => $name]))->all();
        $standing = fn (Player $player, int $rank) => ['player_id' => $player->id, 'rank' => $rank, 'elo_rating' => 1400 - $rank];

        // No season has ended yet: nobody wears one.
        $this->get('/games/ping-pong/log')->assertOk()->assertSee('window.seasonPodium = {};', false);

        // October: Fay plays twice. November: everyone plays twice or more, but Gil only once.
        $this->travelTo(Carbon::parse('2026-10-10 12:00'));
        $this->play($fay, $eve);
        $this->play($fay, $eve);
        $this->travelTo(Carbon::parse('2026-11-10 12:00'));
        foreach ([[$this->ada, $this->bo], [$this->cy, $dan], [$this->ada, $eve], [$this->bo, $this->cy], [$dan, $eve], [$gil, $this->ada]] as [$winner, $loser]) {
            $this->play($winner, $loser);
        }

        // October's season Fay won; November's Gil topped on ELO in his one game, Cy and Dan tied
        // behind Bo, and Fay only played doubles. December is being played.
        PingPongSeason::current()->update(['started_at' => '2026-10-01', 'ended_at' => '2026-11-01',
            'standings' => ['1v1' => [$standing($fay, 1), $standing($eve, 2)]]]);
        PingPongSeason::create(['name' => 'Season 2', 'started_at' => '2026-11-01', 'ended_at' => '2026-11-30',
            'standings' => [
                '1v1' => [$standing($gil, 1), $standing($this->ada, 2), $standing($this->bo, 3), $standing($this->cy, 4), $standing($dan, 4), $standing($eve, 6)],
                '2v2' => [$standing($fay, 1)],
            ]]);
        PingPongSeason::create(['name' => 'Season 3', 'started_at' => '2026-11-30']);

        // Gil isn't ranked (one game), so Ada won; the podium follows that ranking.
        $this->get('/games/ping-pong/log')->assertOk()
            ->assertSee('window.seasonPodium = {"Ada":1,"Bo":2,"Cy":3,"Dan":3};', false);
        $tournament = PingPongTournament::create(['name' => 'Cup', 'status' => 'completed', 'winner_id' => $this->ada->id]);
        $this->get("/games/ping-pong/tournaments/{$tournament->id}")->assertOk()->assertSee(' data-podium="1"', false);

        // Only on the ping pong pages.
        $this->get('/players')->assertOk()
            ->assertSee('window.seasonPodium = {};', false)
            ->assertDontSee(' data-podium="', false);
    }

    public function test_a_past_season_on_the_profile_opens_that_seasons_top_ten(): void
    {
        $dan = Player::create(['name' => 'Dan']);
        $this->play($this->ada, $this->bo);
        $this->play($this->ada, $this->cy);
        $this->play($this->bo, $this->cy);
        // Dan's one game, a win over the leader, puts him top on ELO: still unranked.
        $this->play($dan, $this->ada);
        $this->play($this->ada, $this->bo, $this->cy, $dan);
        $this->newSeason();
        $ended = PingPongSeason::where('name', 'Season 1')->sole();
        $this->assertSame(1, $ended->standingOf($dan->id, '1v1')['rank']);
        $archive = "/games/ping-pong/seasons/{$ended->id}";

        $this->get("/games/ping-pong/players/{$this->bo->id}")->assertOk()
            ->assertSee("href=\"{$archive}?player={$this->bo->id}\"", false)
            ->assertSee('#2');
        $this->get("/games/ping-pong/players/{$dan->id}")->assertOk()->assertSee('Unranked');

        // Singles only, ranked among players with two games or more; Back goes to the profile we came from.
        $this->get("{$archive}?player={$this->bo->id}")->assertOk()
            ->assertSeeInOrder(['Season 1', '🥇', 'Ada', '3 games', '🥈', 'Bo', '🥉', 'Cy'])
            ->assertDontSee('Dan')
            ->assertDontSee('Doubles')
            ->assertSee("/games/ping-pong/players/{$this->bo->id}", false);

        // The season being played has no final standings yet.
        $this->get('/games/ping-pong/seasons/'.PingPongSeason::current()->id)->assertNotFound();
        $this->get('/games/ping-pong/seasons/999')->assertNotFound();
    }

    public function test_the_archive_lists_ten_players_at_most(): void
    {
        $players = collect(range(1, 11))->map(fn (int $i) => Player::create(['name' => "Player {$i}"]));
        // A ring: everyone plays their two neighbours, so all eleven have two games.
        foreach ($players as $i => $player) {
            $this->play($player, $players[($i + 1) % 11]);
        }
        $this->newSeason();
        $ended = PingPongSeason::where('name', 'Season 1')->sole();

        $this->assertCount(11, $ended->ranking());
        $page = $this->get("/games/ping-pong/seasons/{$ended->id}")->assertOk()->getContent();
        $this->assertSame(10, substr_count($page, ' games</span>'));
    }
}
