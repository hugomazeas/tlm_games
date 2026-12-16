<?php

namespace Tests\Feature;

use App\Games\PingPong\Models\PingPongSeason;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The ping pong home: the standings first, the lobby beside them on wide screens and
 * on a page of its own (?view=new) on phones.
 */
class PingPongHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_masthead_names_the_open_season(): void
    {
        PingPongSeason::query()->delete();
        PingPongSeason::create(['name' => 'Season 2', 'started_at' => '2026-10-01', 'ended_at' => '2026-11-30']);
        PingPongSeason::create(['name' => 'Season 3', 'started_at' => '2026-12-01']);

        $this->get('/games/ping-pong')
            ->assertOk()
            ->assertSee('TLM office league', false)
            ->assertSee('Season 3')
            ->assertDontSee('Season 2');
    }

    public function test_the_home_works_before_any_season_is_open(): void
    {
        PingPongSeason::query()->delete();

        $this->get('/games/ping-pong')
            ->assertOk()
            ->assertSee('TLM office league', false)
            ->assertSee('standings');
    }

    public function test_phones_get_the_lobby_as_its_own_page(): void
    {
        $html = $this->get('/games/ping-pong')->assertOk()->getContent();

        // One breakpoint shared by the CSS and the script; below it the lobby waits for "Start a match".
        $this->assertStringContainsString("window.matchMedia('(max-width: 1023px)')", $html);
        $this->assertStringContainsString('@media (max-width: 1023px)', $html);
        $this->assertStringContainsString('@click="openLobbyView()"', $html);
        $this->assertStringContainsString("history.pushState({ pingPongLobby: true }, '', '?view=new')", $html);
        $this->assertStringContainsString("if (!this.narrow || this.mobileView === 'lobby') await this.createLobby();", $html);
        // A single QR container, shared by both layouts.
        $this->assertSame(1, substr_count($html, 'id="lobbyQrContainer"'));
    }

    public function test_the_standings_draw_each_players_season(): void
    {
        $html = $this->get('/games/ping-pong')->assertOk()->getContent();

        $this->assertStringContainsString('elo-history/top?mode=${mode}&limit=12', $html);
        $this->assertStringContainsString('x-html="spark(entry.player_id, 120, 30)"', $html);
        $this->assertStringContainsString('Latest results', $html);
        $this->assertStringNotContainsString('topEloChart', $html);
    }
}
