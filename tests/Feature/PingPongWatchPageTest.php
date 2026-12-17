<?php

namespace Tests\Feature;

use App\Games\PingPong\Events\MatchScoreUpdated;
use App\Games\PingPong\Models\PingPongMatch;
use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PingPongWatchPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_watch_page_offers_match_start_alerts(): void
    {
        $response = $this->get('/games/ping-pong/watch');

        $response->assertOk();
        $response->assertSee('data-match-alerts-banner', false);
        $response->assertSee('/push/match-starts/subscribe', false);
    }

    /**
     * The alerts mixin is spread into watchLive(), and a spread copies a
     * getter's value once instead of the getter, which froze the banner
     * hidden. Its visibility has to be a method so it stays reactive.
     */
    public function test_match_alerts_banner_visibility_survives_the_mixin_spread(): void
    {
        $response = $this->get('/games/ping-pong/watch');

        $response->assertOk();
        $response->assertSee('x-show="showMatchAlertsBanner()"', false);
        $response->assertDontSee('get showMatchAlertsBanner()', false);
    }

    /**
     * Whether alerts are on is the server's call: a local flag stayed set
     * after the row behind it was deleted, so the page claimed alerts it
     * would never get.
     */
    public function test_watch_page_asks_the_server_whether_match_alerts_are_on(): void
    {
        $response = $this->get('/games/ping-pong/watch');

        $response->assertOk();
        $response->assertSee('/push/status', false);
        $response->assertDontSee("localStorage.getItem('ping_pong_match_alerts')", false);
    }

    public function test_watch_page_renders_the_chat_sidebar(): void
    {
        $response = $this->get('/games/ping-pong/watch');

        $response->assertOk();
        $response->assertSee('data-chat-sidebar', false);
        $response->assertSee('data-chat-composer', false);
        $response->assertSee('...pingPongChat()', false);
    }

    public function test_watch_page_chat_follows_the_live_match(): void
    {
        $response = $this->get('/games/ping-pong/watch');

        $response->assertOk();
        $response->assertSee('this.joinChat(this.matchId)', false);
        $response->assertSee('this.leaveChat()', false);
        $response->assertSee('Chat opens when a match starts');
    }

    /**
     * The floating QR scanner sat on top of the chat composer on phones.
     */
    public function test_watch_page_leaves_out_the_camera_fab(): void
    {
        $this->get('/games/ping-pong/watch')->assertOk()->assertDontSee('cameraFab()', false);
        $this->get('/games/ping-pong')->assertOk()->assertSee('cameraFab()', false);
    }

    /**
     * iOS zooms into any input under 16px on focus.
     */
    public function test_watch_page_chat_inputs_are_16px_on_mobile(): void
    {
        $html = $this->get('/games/ping-pong/watch')->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'text-base md:text-sm'));
    }

    public function test_watch_page_has_the_elo_toggle_and_cards(): void
    {
        $response = $this->get('/games/ping-pong/watch');

        $response->assertOk();
        $response->assertSee('data-elo-toggle', false);
        $response->assertSee('data-elo-card="left"', false);
        $response->assertSee('data-elo-card="right"', false);
        $response->assertSee('...pingPongEloPreview()', false);
    }

    public function test_watch_page_mirrors_the_video_without_swapping_labels(): void
    {
        $html = $this->get('/games/ping-pong/watch')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<video[^>]*id="watchPlayer"[^>]*lv-mirror/s', $html);

        $leftSide = strpos($html, 'data-side="left"');
        $rightSide = strpos($html, 'data-side="right"');
        $this->assertNotFalse($leftSide);
        $this->assertLessThan($rightSide, strpos($html, "sideName('left')", $leftSide));
        $this->assertGreaterThan($rightSide, strpos($html, "sideName('right')", $leftSide));
    }

    /**
     * The wide angle has the stage with the corner camera inset; the main player stays the clock
     * and the sound, and the live pages keep their layout apart from the match page's angle.
     */
    public function test_watch_page_shows_both_cameras_with_the_main_one_as_master(): void
    {
        $html = $this->get('/games/ping-pong/watch')->assertOk()->getContent();

        $this->assertStringContainsString("let view = { layout: 'inset', big: 'wide', corner: 'br' };", $html);
        $this->assertStringContainsString("localStorage.setItem('ping_pong_live_view'", $html);
        $this->assertStringNotContainsString("localStorage.setItem('ping_pong_angle'", $html);
        $this->assertMatchesRegularExpression('/<video[^>]*id="watchPlayer"[^>]*@timeupdate="applyDueScores\(\)"/s', $html);
        $this->assertMatchesRegularExpression('/<video[^>]*id="watchPlayerWide"[^>]*@playing="onWidePlaying\(\)"/s', $html);
        // The wide angle takes the stage only once it plays
        $this->assertStringContainsString("this.wideUrl && this.widePlaying && this.liveView.big === 'wide'", $html);
    }

    /**
     * The stream runs behind the table: a score change waits until the video reaches the moment
     * it happened, by the event's server stamp against the stream's filmed time.
     */
    public function test_watch_page_holds_the_score_back_until_the_video_gets_there(): void
    {
        $html = $this->get('/games/ping-pong/watch')->assertOk()->getContent();

        $this->assertStringContainsString('...pingPongScoreSync()', $html);
        $this->assertStringContainsString('this.pushScore(e.match);', $html);
        $this->assertStringContainsString('m.changed_at_ms ?? Date.now()', $html);
        $this->assertStringContainsString('this.hlsInstance?.playingDate?.getTime?.()', $html);
        $this->assertStringContainsString('this.resetScores(null);', $html);
        $this->assertStringContainsString('data-scorebug', $html);
    }

    public function test_score_updates_carry_the_moment_they_changed(): void
    {
        $match = PingPongMatch::create([
            'mode' => '1v1', 'player_left_id' => Player::create(['name' => 'Ada'])->id, 'player_right_id' => Player::create(['name' => 'Bo'])->id,
            'player_left_score' => 3, 'player_right_score' => 2, 'started_at' => now(),
        ]);
        $before = (int) floor(microtime(true) * 1000);

        $event = new MatchScoreUpdated($match);

        $this->assertGreaterThanOrEqual($before, $event->match['changed_at_ms']);
        $this->assertLessThanOrEqual((int) floor(microtime(true) * 1000), $event->match['changed_at_ms']);
    }

    public function test_watch_page_shows_the_latest_results_while_off_air(): void
    {
        $html = $this->get('/games/ping-pong/watch')->assertOk()->getContent();

        $this->assertStringContainsString('Off air', $html);
        $this->assertStringContainsString('`${this.API}/matches/recent`', $html);
    }

    public function test_playing_screen_has_the_chat_column_and_flash_overlay(): void
    {
        $response = $this->get('/games/ping-pong');

        $response->assertOk();
        $response->assertSee('data-chat-column', false);
        $response->assertSee('data-chat-flash', false);
        $response->assertSee('lg:grid-cols-[5fr_4fr_5fr]', false);
    }

    public function test_playing_screen_draws_both_sides_the_moment_and_a_big_chat(): void
    {
        $html = $this->get('/games/ping-pong')->assertOk()->getContent();

        $this->assertStringContainsString('data-table-side="left"', $html);
        $this->assertStringContainsString('data-table-side="right"', $html);
        $this->assertStringContainsString('data-table-moment', $html);
        $this->assertStringContainsString("return { label: 'Deuce'", $html);
        $this->assertStringContainsString("label: 'Game point'", $html);

        // The table's chat is its own, readable from across the room, with its autoscroll hook.
        $this->assertMatchesRegularExpression('/data-chat-column.*data-chat-scroll class="tb-msgs"/s', $html);
        $this->assertStringContainsString('.tb-msg-body { margin: 0.4vh 0 0; font-size: clamp(22px, 3.3vh, 40px)', $html);
        $this->assertStringContainsString('drawChatQr($el)', $html);
        $this->assertStringContainsString("location.origin + '/games/ping-pong/watch'", $html);
    }

    public function test_chat_flash_covers_the_whole_screen_and_fits_its_text(): void
    {
        $html = $this->get('/games/ping-pong')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/data-chat-flash\s[^>]*class="!fixed inset-0/s', $html);
        $this->assertStringContainsString('data-chat-flash-body', $html);
        $this->assertStringContainsString('fitChatFlash()', $html);
        $this->assertStringNotContainsString('pph-display uppercase tracking-[0.02em] leading-tight', $html);
    }

    public function test_watch_page_shows_the_viewer_count_and_who_joins(): void
    {
        $response = $this->get('/games/ping-pong/watch');

        $response->assertOk();
        $response->assertSee('...pingPongViewers()', false);
        $response->assertSee('data-viewer-count', false);
        $response->assertSee('data-viewer-join', false);
        $response->assertSee('data-viewers-list', false);
        $response->assertSee('this.joinViewers(this.matchId)', false);
        $response->assertSee('this.leaveViewers()', false);
        $response->assertSee("role: 'viewer'", false);
        $response->assertSee('/viewers/auth', false);
    }

    public function test_playing_screen_lists_viewers_without_counting_itself(): void
    {
        $response = $this->get('/games/ping-pong');

        $response->assertOk();
        $response->assertSee('...pingPongViewers()', false);
        $response->assertSee('data-viewers-list', false);
        $response->assertSee('data-viewer-join', false);
        $response->assertSee('this.joinViewers(matchId)', false);
        $response->assertSee("role: 'screen'", false);
    }

    public function test_both_screens_print_a_line_when_someone_joins_the_chat(): void
    {
        foreach (['/games/ping-pong/watch', '/games/ping-pong'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertStringContainsString('data-chat-join', $html, $url);
            $this->assertStringContainsString('joined the chat', $html, $url);
            $this->assertStringContainsString('this.addChatJoin(member.name, member.avatar_url)', $html, $url);
        }
    }

    public function test_the_playing_screen_counts_only_real_messages(): void
    {
        $html = $this->get('/games/ping-pong')->assertOk()->getContent();

        $this->assertStringContainsString("chatMessageCount() + ' msgs'", $html);
        $this->assertStringNotContainsString("chatMessages.length + ' msgs'", $html);
    }

    public function test_watch_page_has_a_sound_button_that_hides_once_sound_is_on(): void
    {
        $html = $this->get('/games/ping-pong/watch')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/x-show="hasVideo && !audioOn"[^>]*@click="enableAudio\(\)"[^>]*data-audio-enable/s', $html);
        $this->assertStringContainsString('Click to turn on sound', $html);
        $this->assertStringContainsString('video.muted = !this.audioOn', $html);
        $this->assertMatchesRegularExpression('/<video[^>]*id="watchPlayer"[^>]*muted/s', $html);
    }

    /**
     * A watcher with the page open picks up a new match and its stream from the
     * websocket alone: no reload, and no timer polling the API.
     */
    public function test_watch_page_follows_new_streams_over_the_websocket_without_polling(): void
    {
        $html = $this->get('/games/ping-pong/watch')->assertOk()->getContent();

        $this->assertStringContainsString("channel('ping-pong.live')", $html);
        $this->assertStringContainsString("listen('.match.started'", $html);
        $this->assertStringContainsString("listen('.stream.ready'", $html);
        $this->assertStringContainsString('data-live-status', $html);
        $this->assertStringNotContainsString('setInterval', $this->watchLiveScript($html));
        $this->assertStringNotContainsString('Re-checking in', $html);
    }

    /**
     * hls.startLoad() never re-requests a manifest that failed, so a dropped
     * stream must rebuild the player to reconnect.
     */
    public function test_watch_page_rebuilds_the_player_after_a_fatal_network_error(): void
    {
        $html = $this->get('/games/ping-pong/watch')->assertOk()->getContent();

        $this->assertStringContainsString('this.retryStream()', $html);
        $this->assertStringContainsString('this.initPlayer(this.streamUrl)', $html);
        $this->assertStringNotContainsString('hls.startLoad();', $this->watchLiveScript($html));
    }

    private function watchLiveScript(string $html): string
    {
        $start = strpos($html, 'function watchLive()');
        $this->assertNotFalse($start);

        return substr($html, $start, strpos($html, '</script>', $start) - $start);
    }
}
