<?php

namespace App\Games\PingPong\Controllers;

use App\Games\PingPong\Models\PingPongLobby;
use App\Games\PingPong\Models\PingPongMatch;
use App\Games\PingPong\Models\PingPongSeason;
use App\Games\PingPong\Services\OfficeStatsService;
use App\Games\PingPong\Services\PointAwardsService;
use App\Http\Controllers\Controller;
use App\Models\Player;
use Illuminate\Http\Request;

class PingPongController extends Controller
{
    public function play()
    {
        return view('games.ping-pong.play', [
            // The open season's name for the masthead (none before the first match opened Season 1).
            'seasonName' => PingPongSeason::whereNull('ended_at')->latest('started_at')->value('name'),
        ]);
    }

    public function awardDetail(Request $request, string $key, PointAwardsService $service)
    {
        $window = $request->query('window') === 'all' ? 'all' : 'month';
        $detail = $service->getAwardDetail($key, $window);

        abort_if($detail === null, 404);

        return view('games.ping-pong.award-detail', compact('detail', 'window'));
    }

    public function lobbyJoin(string $code)
    {
        $lobby = PingPongLobby::where('code', $code)->firstOrFail();

        return view('games.ping-pong.join', [
            'lobbyCode' => $lobby->code,
            'lobbyMode' => $lobby->mode,
            'remoteUrl' => config('games.remote_url'),
        ]);
    }

    public function playerStats(int $id)
    {
        $player = Player::findOrFail($id);

        // Where they finished in each past season they played (the stats above are all-time; ELO is this season's).
        $pastSeasons = PingPongSeason::whereNotNull('ended_at')
            ->latest('ended_at')
            ->get()
            ->map(fn (PingPongSeason $season) => [
                'season' => $season,
                'standing' => $season->standingOf($player->id, '1v1'),
                // Null: too few games that season to be ranked.
                'rank' => $season->ranking()->firstWhere('player_id', $player->id)['rank'] ?? null,
            ])
            ->filter(fn (array $row) => $row['standing']);

        return view('games.ping-pong.player', [
            'player' => $player,
            'currentSeason' => PingPongSeason::current(),
            'pastSeasons' => $pastSeasons,
        ]);
    }

    /**
     * An ended season's final 1v1 leaderboard: the top ten of its ranking(). `?player=` (from
     * a profile's Past Seasons) highlights that player and sends Back to their profile.
     */
    public function season(Request $request, int $id)
    {
        $season = PingPongSeason::whereNotNull('ended_at')->findOrFail($id);

        $ranking = $season->ranking()->take(10);

        return view('games.ping-pong.season', [
            'season' => $season,
            'ranking' => $ranking,
            'players' => Player::whereIn('id', $ranking->pluck('player_id'))->get()->keyBy('id'),
            'highlightId' => $request->integer('player') ?: null,
        ]);
    }

    public function matchup(int $playerA, int $playerB)
    {
        abort_if($playerA === $playerB, 404);

        return view('games.ping-pong.matchup', [
            'playerA' => Player::findOrFail($playerA),
            'playerB' => Player::findOrFail($playerB),
        ]);
    }

    public function stats(OfficeStatsService $officeStats)
    {
        return view('games.ping-pong.stats', ['office' => $officeStats->summary()]);
    }

    public function watch()
    {
        return view('games.ping-pong.watch');
    }

    public function recordings()
    {
        return view('games.ping-pong.recordings');
    }

    public function matchDetail(int $id)
    {
        $match = PingPongMatch::includingTournaments()->findOrFail($id);

        return view('games.ping-pong.match-detail', [
            'matchId' => $match->id,
        ]);
    }

    public function scoreboard(int $id)
    {
        $match = PingPongMatch::includingTournaments()->findOrFail($id);

        if ($match->is_complete) {
            return redirect('/games/ping-pong/matches/'.$match->id);
        }

        // Tournament matches have no lobby, so this screen is where they get scored.
        return view('games.ping-pong.play', [
            'preloadedMatchId' => $match->id,
            'readOnly' => ! $match->isTournament(),
        ]);
    }

    /**
     * The chrome-less live view, for embedding in Slack, YouTube or any iframe.
     *
     * Framing is opt-in here and nowhere else, so it says so explicitly rather
     * than relying on the absence of a header. `frame-ancestors` is the
     * directive browsers actually honour; `ALLOWALL` is not a real
     * X-Frame-Options value, but it is what older embedders look for and an
     * unrecognised value is ignored rather than treated as DENY.
     */
    public function embedLive()
    {
        return response()
            ->view('games.ping-pong.embed-live')
            ->header('X-Frame-Options', 'ALLOWALL')
            ->header('Content-Security-Policy', 'frame-ancestors *');
    }

    public function remote(int $id, string $side)
    {
        abort_unless(in_array($side, ['left', 'right']), 404);

        $match = PingPongMatch::includingTournaments()->findOrFail($id);

        return view('games.ping-pong.remote', [
            'matchId' => $match->id,
            'side' => $side,
            'remoteUrl' => config('games.remote_url'),
        ]);
    }
}
