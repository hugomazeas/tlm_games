<?php

namespace Tests\Feature;

use App\Games\PingPong\Models\PingPongMatch;
use App\Games\PingPong\Models\PingPongRecording;
use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PingPongRecordingsPageTest extends TestCase
{
    use RefreshDatabase;

    private function recordedGame(Player $left, Player $right, array $recording): PingPongRecording
    {
        $match = PingPongMatch::create([
            'mode' => '1v1',
            'player_left_id' => $left->id,
            'player_right_id' => $right->id,
            'player_left_score' => 11,
            'player_right_score' => 7,
            'winner_id' => $left->id,
            'started_at' => now()->subMinutes(6),
            'ended_at' => now(),
        ]);

        return PingPongRecording::create(['match_id' => $match->id, ...$recording]);
    }

    public function test_page_renders(): void
    {
        $this->get('/games/ping-pong/recordings')->assertOk()
            ->assertSee('The<br><span>tape</span> room', false)
            ->assertSee('recordingsPage()', false);
    }

    public function test_api_lists_finished_recordings_with_their_players_and_both_cameras(): void
    {
        $ann = Player::create(['name' => 'Ann']);
        $bob = Player::create(['name' => 'Bob']);
        $both = $this->recordedGame($ann, $bob, ['status' => 'completed', 'video_path' => 'recordings/matches/1.mp4', 'wide_video_path' => 'recordings/matches/1_wide.mp4', 'duration_seconds' => 360]);
        $mainOnly = $this->recordedGame($bob, $ann, ['status' => 'completed', 'video_path' => 'recordings/matches/2.mp4']);
        $this->recordedGame($ann, $bob, ['status' => 'failed']);

        $list = collect($this->getJson('/games/ping-pong/api/recordings')->assertOk()->json())->keyBy('id');

        $this->assertCount(2, $list);
        $this->assertSame([$ann->id, $bob->id], [$list[$both->id]['player_left_id'], $list[$both->id]['player_right_id']]);
        $this->assertSame('/storage/recordings/matches/1_wide.mp4', $list[$both->id]['wide_video_url']);
        $this->assertSame('/storage/recordings/matches/2.mp4', $list[$mainOnly->id]['video_url']);
        $this->assertNull($list[$mainOnly->id]['wide_video_url']);
        $this->assertSame([$bob->id, 'Ann'], [$list[$mainOnly->id]['player_left_id'], $list[$mainOnly->id]['player_right']]);
    }
}
