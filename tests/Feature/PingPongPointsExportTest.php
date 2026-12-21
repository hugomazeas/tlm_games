<?php

namespace Tests\Feature;

use App\Games\PingPong\Models\PingPongMatch;
use App\Games\PingPong\Models\PingPongPoint;
use App\Games\PingPong\Models\PingPongRecording;
use App\Games\PingPong\Models\PingPongTournament;
use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The match page's "Export CSV": one row per point.
 */
class PingPongPointsExportTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = [
        'point', 'video_time_seconds', 'scored_by', 'side', 'left_score', 'right_score',
        'cause', 'shot', 'error', 'serve', 'net_edge', 'table_edge', 'body_hit',
    ];

    private Carbon $start;

    protected function setUp(): void
    {
        parent::setUp();

        $this->start = Carbon::parse('2026-12-01 12:00:00');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function match(array $attributes = []): PingPongMatch
    {
        $left = Player::firstOrCreate(['name' => 'Zoé']);
        $right = Player::firstOrCreate(['name' => 'Bo, Jr']);

        return PingPongMatch::create([
            'mode' => '1v1',
            'player_left_id' => $left->id,
            'player_right_id' => $right->id,
            'player_left_score' => 1,
            'player_right_score' => 1,
            'first_server_id' => $left->id,
            'current_server_id' => $left->id,
            'serve_count' => 0,
            'started_at' => $this->start,
            'ended_at' => $this->start->copy()->addMinutes(5),
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $tags
     */
    private function point(PingPongMatch $match, int $number, string $side, int $left, int $right, int $secondsIn, array $tags = []): void
    {
        (new PingPongPoint)->forceFill([
            'match_id' => $match->id,
            'point_number' => $number,
            'scoring_side' => $side,
            'left_score_after' => $left,
            'right_score_after' => $right,
            'created_at' => $this->start->copy()->addSeconds($secondsIn),
            ...$tags,
        ])->save();
    }

    private function recording(PingPongMatch $match, string $status, int $secondsIn): void
    {
        (new PingPongRecording)->forceFill([
            'match_id' => $match->id,
            'status' => $status,
            'video_path' => 'recordings/1.mp4',
            'created_at' => $this->start->copy()->addSeconds($secondsIn),
        ])->save();
    }

    /**
     * @return list<list<string>>
     */
    private function export(PingPongMatch $match): array
    {
        $response = $this->get("/games/ping-pong/api/matches/{$match->id}/points.csv")
            ->assertOk()
            ->assertDownload("match-{$match->id}-points.csv")
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\u{FEFF}", $content);

        return array_map(
            fn (string $line): array => str_getcsv($line, escape: ''),
            explode("\n", trim(substr($content, 3))),
        );
    }

    public function test_a_recorded_matchs_points_come_with_their_video_time_and_tags(): void
    {
        $match = $this->match();
        $this->recording($match, 'completed', 10);
        // Out of order, and the first one scored before the recording's start
        $this->point($match, 2, 'right', 1, 1, 75, [
            'point_cause' => 'opponent_error', 'shot_type' => 'backhand', 'error_type' => 'net',
            'serve_point' => true, 'net_edge' => true, 'table_edge' => true, 'body_hit' => true,
        ]);
        $this->point($match, 1, 'left', 1, 0, 5);

        $this->assertSame([
            self::HEADER,
            ['1', '0', 'Zoé', 'left', '1', '0', '', '', '', '0', '0', '0', '0'],
            ['2', '65', 'Bo, Jr', 'right', '1', '1', 'opponent_error', 'backhand', 'net', '1', '1', '1', '1'],
        ], $this->export($match));
    }

    public function test_the_video_time_is_empty_without_a_finished_video(): void
    {
        $unrecorded = $this->match();
        $failed = $this->match();
        $this->recording($failed, 'failed', 0);

        foreach ([$unrecorded, $failed] as $match) {
            $this->point($match, 1, 'left', 1, 0, 20);

            $this->assertSame('', $this->export($match)[1][1]);
        }
    }

    public function test_a_doubles_point_names_both_players(): void
    {
        $match = $this->match([
            'mode' => '2v2',
            'team_left_player2_id' => Player::create(['name' => 'Cy'])->id,
            'team_right_player2_id' => Player::create(['name' => 'Di'])->id,
        ]);
        $this->point($match, 1, 'left', 1, 0, 20);

        $this->assertSame('Zoé & Cy', $this->export($match)[1][2]);
    }

    public function test_a_tournament_match_exports_too(): void
    {
        $match = $this->match();
        $tournament = PingPongTournament::create(['name' => 'Cup']);
        $match->forceFill(['tournament_id' => $tournament->id])->save();
        $this->point($match, 1, 'left', 1, 0, 20);

        $this->assertCount(2, $this->export($match));
    }

    public function test_a_match_without_points_exports_only_the_header(): void
    {
        $this->assertSame([self::HEADER], $this->export($this->match()));
    }

    public function test_an_unknown_match_is_not_found(): void
    {
        $this->get('/games/ping-pong/api/matches/999/points.csv')->assertNotFound();
    }

    public function test_the_match_page_links_to_the_export(): void
    {
        $match = $this->match();

        $this->get("/games/ping-pong/matches/{$match->id}")
            ->assertOk()
            ->assertSee("/games/ping-pong/api/matches/{$match->id}/points.csv", false);
    }
}
