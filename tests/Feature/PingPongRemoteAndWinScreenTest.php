<?php

namespace Tests\Feature;

use App\Games\PingPong\Models\PingPongMatch;
use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The remote's tag sheet opens on the tap (not after the server answers) and closes 3 s
 * after the last touch; the table shows a win screen before moving on to the match page.
 */
class PingPongRemoteAndWinScreenTest extends TestCase
{
    use RefreshDatabase;

    private function remoteHtml(): string
    {
        $match = PingPongMatch::create([
            'mode' => '1v1',
            'player_left_id' => Player::create(['name' => 'Ada'])->id,
            'player_right_id' => Player::create(['name' => 'Bo'])->id,
            'player_left_score' => 3,
            'player_right_score' => 2,
            'started_at' => now(),
        ]);

        return $this->get("/games/ping-pong/remote/{$match->id}/left")->assertOk()->getContent();
    }

    public function test_the_tag_sheet_opens_on_the_tap_and_waits_for_the_point_id(): void
    {
        $html = $this->remoteHtml();

        // Opened before the PATCH, its tags queued on a point whose id arrives with the answer.
        $this->assertMatchesRegularExpression("/if \(action === 'increment'\) \{\s*showTagSheet\(\);.*await fetch\(`\\$\{API\}\/matches\/\\$\{MATCH_ID\}`/s", $html);
        $this->assertStringContainsString('point.id = data.last_point_id;', $html);
        $this->assertStringContainsString('async function syncTags(point)', $html);
        $this->assertStringContainsString('if (!point || !point.id || point.sending || !point.dirty) return;', $html);
        $this->assertStringNotContainsString('lastPointId', $html);
    }

    public function test_the_tag_sheet_closes_three_seconds_after_the_last_touch_with_a_big_close_button(): void
    {
        $html = $this->remoteHtml();

        $this->assertStringContainsString('const TAG_SHEET_AUTO_DISMISS_MS = 3000;', $html);
        $this->assertStringContainsString('id="tagSheetDrain"', $html);
        $this->assertMatchesRegularExpression('/\.tag-sheet-close \{\s*flex: none;\s*width: 68px;\s*height: 68px;/', $html);
    }

    public function test_the_left_remote_reads_the_chat_aloud_in_a_british_voice(): void
    {
        $html = $this->remoteHtml();

        $this->assertStringContainsString("if (SIDE === 'left') readChatAloud();", $html);
        $this->assertStringContainsString("echoInstance.channel('ping-pong.match.' + MATCH_ID + '.chat')", $html);
        $this->assertStringContainsString(".listen('.chat.message-posted'", $html);
        $this->assertStringContainsString("line.lang = 'en-GB';", $html);
        $this->assertStringContainsString("document.addEventListener('touchend', unlock);", $html);
    }

    public function test_the_table_shows_a_win_screen_before_the_match_page(): void
    {
        $html = $this->get('/games/ping-pong')->assertOk()->getContent();

        $this->assertStringContainsString("x-if=\"screen === 'won'\"", $html);
        $this->assertStringContainsString('data-win-screen', $html);
        $this->assertStringContainsString('if (data.is_complete) this.finishMatch(data);', $html);
        $this->assertStringContainsString("if (data.is_complete && this.screen === 'playing') this.finishMatch(data);", $html);
        $this->assertStringContainsString("'/games/ping-pong/matches/' + this.match.id + '?from=game'", $html);
        $this->assertStringContainsString('/matches/${this.match.id}/rematch', $html);
        $this->assertStringContainsString(".listen('.match.rematched'", $html);
    }
}
