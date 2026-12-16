@extends('layouts.app')

@section('title', $player->name . ' - Ping Pong Stats')
@section('main-class', 'px-4 py-4')

@section('content')
@include('games.ping-pong.partials.chrome', ['pageTitle' => $player->name])

<div class="pph-stage relative rounded-3xl p-4 md:p-7 overflow-x-hidden">
<style>
    .pp { position: relative; color: #f5ecd6; }
    .pp [x-cloak] { display: none !important; }
    .pp .mono { font-family: 'JetBrains Mono', monospace; font-variant-numeric: tabular-nums; }
    .pp .muted { color: rgba(245, 236, 214, 0.6); }
    .pp .faint { color: rgba(245, 236, 214, 0.42); }
    .pp .win { color: #9be7c4; }
    .pp .loss { color: #ff8a7d; }

    /* Header */
    .pp .hdr { display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr); gap: 40px; margin-bottom: 44px; }
    .pp .hdr-top { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px 16px; font-size: 16px; }
    .pp .modes { display: inline-flex; padding: 3px; border-radius: 999px; border: 1px solid rgba(245, 236, 214, 0.15); }
    .pp .modes button { padding: 5px 14px; border-radius: 999px; font-size: 14px; font-weight: 600; color: rgba(245, 236, 214, 0.6); }
    .pp .modes button.on { background: #f5ecd6; color: #06081b; }
    .pp .who { display: flex; align-items: center; gap: 18px; margin-top: 14px; }
    .pp .who .player-avatar { width: 84px; height: 84px; font-size: 28px; }
    .pp .name { font-family: 'Anton', sans-serif; font-size: clamp(52px, 7vw, 104px); line-height: 0.9; text-transform: uppercase; overflow-wrap: anywhere; }

    .pp .nums { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin-top: 28px; border-top: 1px solid rgba(245, 236, 214, 0.14); border-bottom: 1px solid rgba(245, 236, 214, 0.14); }
    .pp .num { padding: 16px 16px 16px 0; }
    .pp .num + .num { padding-left: 16px; border-left: 1px solid rgba(245, 236, 214, 0.1); }
    .pp .num-v { font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: clamp(34px, 3.6vw, 50px); line-height: 1; }
    .pp .num-l { margin-top: 8px; font-size: 15px; font-weight: 600; }
    .pp .num-s { margin-top: 3px; font-size: 14px; color: rgba(245, 236, 214, 0.55); }

    .pp .form { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 16px; margin-top: 20px; font-size: 16px; }
    .pp .form-cells { display: flex; gap: 3px; }
    .pp .form-cell { width: 26px; height: 30px; border-radius: 4px; display: flex; align-items: center; justify-content: center; font-family: 'JetBrains Mono', monospace; font-size: 12px; font-weight: 700; color: rgba(6, 8, 27, 0.8); text-decoration: none; }
    .pp .form-cell.w { background: #9be7c4; }
    .pp .form-cell.l { background: #ff8a7d; }

    .pp .side-title { font-size: 18px; font-weight: 700; margin-bottom: 4px; }
    .pp .side-sub { font-size: 14px; color: rgba(245, 236, 214, 0.55); }
    .pp .seasons { margin-top: 26px; }
    .pp .season-row { display: grid; grid-template-columns: minmax(0, 1fr) auto auto; gap: 16px; align-items: baseline; padding: 10px 0; border-top: 1px solid rgba(245, 236, 214, 0.1); color: inherit; text-decoration: none; font-size: 16px; }
    .pp .season-row:hover .season-name { text-decoration: underline; }
    .pp .season-name { font-weight: 600; }
    .pp .season-name span { margin-left: 8px; font-weight: 400; font-size: 14px; color: rgba(245, 236, 214, 0.5); }
    .pp .season-rank { font-family: 'JetBrains Mono', monospace; font-weight: 700; }
    .pp .season-rank.unranked { font-family: inherit; font-weight: 400; color: rgba(245, 236, 214, 0.5); }
    .pp .season-elo { font-family: 'JetBrains Mono', monospace; font-size: 14px; color: rgba(245, 236, 214, 0.55); }

    /* Sections */
    .pp .sec { margin-top: 52px; }
    .pp .sec-head { display: flex; flex-wrap: wrap; align-items: baseline; gap: 6px 16px; margin-bottom: 18px; }
    .pp .sec-title { font-family: 'Anton', sans-serif; font-size: 34px; line-height: 1; text-transform: uppercase; }
    .pp .sec-sub { font-size: 15px; color: rgba(245, 236, 214, 0.55); }
    .pp .more { margin-top: 12px; font-size: 15px; font-weight: 600; color: rgba(245, 236, 214, 0.75); }
    .pp .more:hover { color: #f5ecd6; text-decoration: underline; }
    .pp .empty { font-size: 15px; color: rgba(245, 236, 214, 0.5); }

    /* Charts */
    .pp .chart { position: relative; }
    .pp .chart svg { display: block; overflow: visible; }
    .pp .tip { position: absolute; pointer-events: none; z-index: 5; padding: 8px 10px; border-radius: 8px; background: #0a0f24; border: 1px solid rgba(245, 236, 214, 0.18); font-size: 13px; line-height: 1.45; white-space: nowrap; box-shadow: 0 6px 18px rgba(0, 0, 0, 0.4); }
    .pp .tip b { font-family: 'JetBrains Mono', monospace; }

    /* Rivals */
    .pp .rivals { border-top: 1px solid rgba(245, 236, 214, 0.14); }
    .pp .rival { display: grid; grid-template-columns: minmax(0, 1.4fr) 64px 96px minmax(120px, 1fr) 150px 20px; gap: 16px; align-items: center; padding: 11px 0; border-bottom: 1px solid rgba(245, 236, 214, 0.1); color: inherit; text-decoration: none; }
    a.rival:hover { background: rgba(245, 236, 214, 0.03); }
    .pp .rival-head { font-size: 13px; color: rgba(245, 236, 214, 0.5); padding: 8px 0; }
    .pp .rival-who { display: flex; align-items: center; gap: 10px; min-width: 0; font-size: 17px; font-weight: 600; }
    .pp .rival-who span:last-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .pp .rival-n { font-family: 'JetBrains Mono', monospace; font-size: 15px; color: rgba(245, 236, 214, 0.6); text-align: right; }
    .pp .rival-rec { font-family: 'JetBrains Mono', monospace; font-size: 15px; text-align: right; }
    .pp .pct { display: flex; align-items: center; gap: 10px; }
    .pp .pct-track { position: relative; flex: 1; height: 8px; border-radius: 4px; background: rgba(245, 236, 214, 0.08); }
    .pp .pct-fill { position: absolute; top: 0; bottom: 0; border-radius: 4px; }
    .pp .pct-mid { position: absolute; left: 50%; top: -3px; bottom: -3px; width: 1px; background: rgba(245, 236, 214, 0.35); }
    .pp .pct-v { font-family: 'JetBrains Mono', monospace; font-size: 15px; font-weight: 700; width: 44px; text-align: right; }
    .pp .mini { display: flex; gap: 2px; justify-content: flex-end; }
    .pp .mini i { width: 14px; height: 18px; border-radius: 3px; }
    .pp .mini i.w { background: #9be7c4; }
    .pp .mini i.l { background: #ff8a7d; }
    .pp .rival-go { color: rgba(245, 236, 214, 0.35); }

    /* How points are won */
    .pp .won-bar { display: flex; height: 40px; border-radius: 6px; overflow: hidden; gap: 2px; }
    .pp .won-seg { min-width: 2px; }
    .pp .won-legend { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 14px; margin-top: 14px; }
    .pp .won-key { display: flex; gap: 9px; }
    .pp .won-key i { flex: none; width: 12px; height: 12px; border-radius: 3px; margin-top: 4px; }
    .pp .won-key b { display: block; font-family: 'JetBrains Mono', monospace; font-size: 22px; }
    .pp .won-key span { font-size: 14px; color: rgba(245, 236, 214, 0.65); }
    .pp .two { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: 34px; }
    .pp .block-title { font-size: 17px; font-weight: 700; margin-bottom: 12px; }
    .pp .bar-row { display: grid; grid-template-columns: 110px minmax(0, 1fr) 56px; gap: 12px; align-items: center; margin-top: 10px; font-size: 15px; }
    .pp .bar-track { height: 10px; border-radius: 5px; background: rgba(245, 236, 214, 0.08); overflow: hidden; }
    .pp .bar-fill { height: 100%; border-radius: 5px; background: #f5ecd6; }
    .pp .bar-v { font-family: 'JetBrains Mono', monospace; font-weight: 700; text-align: right; }
    .pp .note { margin-top: 12px; font-size: 14px; color: rgba(245, 236, 214, 0.55); }

    /* Highlights */
    .pp .clips { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
    .pp .clip video { width: 100%; aspect-ratio: 16 / 9; border-radius: 8px; background: #000; object-fit: cover; }
    .pp .clip-meta { display: flex; justify-content: space-between; gap: 8px; margin-top: 8px; font-size: 14px; }
    .pp .clip-meta a { color: inherit; text-decoration: none; font-weight: 600; }
    .pp .clip-meta a:hover { text-decoration: underline; }

    /* Match history */
    .pp .day { margin-top: 18px; }
    .pp .day-label { font-size: 14px; font-weight: 700; color: rgba(245, 236, 214, 0.6); padding-bottom: 6px; border-bottom: 1px solid rgba(245, 236, 214, 0.14); }
    .pp .game { display: grid; grid-template-columns: 30px minmax(0, 1fr) auto 70px 84px; gap: 14px; align-items: center; padding: 9px 0; border-bottom: 1px solid rgba(245, 236, 214, 0.07); color: inherit; text-decoration: none; font-size: 16px; }
    .pp .game:hover { background: rgba(245, 236, 214, 0.03); }
    .pp .game-res { width: 26px; height: 26px; border-radius: 4px; display: flex; align-items: center; justify-content: center; font-family: 'JetBrains Mono', monospace; font-size: 13px; font-weight: 700; color: rgba(6, 8, 27, 0.8); }
    .pp .game-res.w { background: #9be7c4; }
    .pp .game-res.l { background: #ff8a7d; }
    .pp .game-opp { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .pp .game-tag { margin-left: 8px; font-size: 13px; color: #ffd166; }
    .pp .game-score { font-family: 'JetBrains Mono', monospace; font-weight: 700; }
    .pp .game-dur, .pp .game-time { font-family: 'JetBrains Mono', monospace; font-size: 14px; color: rgba(245, 236, 214, 0.5); text-align: right; white-space: nowrap; }

    @media (max-width: 1000px) {
        .pp .hdr, .pp .two { grid-template-columns: 1fr; }
        .pp .clips { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 700px) {
        .pp .nums { grid-template-columns: 1fr 1fr; }
        .pp .num:nth-child(3) { padding-left: 0; border-left: 0; }
        .pp .num:nth-child(n+3) { border-top: 1px solid rgba(245, 236, 214, 0.1); }
        .pp .who .player-avatar { width: 60px; height: 60px; font-size: 20px; }
        .pp .rival { grid-template-columns: minmax(0, 1fr) 84px 52px; gap: 10px; }
        .pp .rival > :nth-child(2), .pp .rival > :nth-child(4) .pct-track, .pp .rival > :nth-child(5), .pp .rival > :nth-child(6) { display: none; }
        .pp .rival-head { display: none; }
        .pp .won-legend { grid-template-columns: 1fr 1fr; }
        .pp .clips { grid-template-columns: 1fr; }
        .pp .game { grid-template-columns: 30px minmax(0, 1fr) auto 68px; gap: 10px; }
        .pp .game-dur { display: none; }
        .pp .game-time { font-size: 13px; }
    }
</style>

<div class="pp" x-data="playerPage()" x-init="init()">

    {{-- ====== Header: who they are, where they stand, how they're playing ====== --}}
    <section class="hdr">
        <div class="min-w-0">
            <div class="hdr-top">
                <span class="muted" x-text="sinceText()"></span>
                <div class="modes" x-show="hasDoubles" x-cloak>
                    <button type="button" :class="{ on: mode === '1v1' }" @click="setMode('1v1')">Singles</button>
                    <button type="button" :class="{ on: mode === '2v2' }" @click="setMode('2v2')">Doubles</button>
                </div>
            </div>

            <div class="who">
                <x-player-avatar :player="$player" size="lg" />
                <h1 class="name">{{ $player->name }}</h1>
            </div>

            <div class="nums">
                <div class="num">
                    <div class="num-v" x-text="stats.elo_rating ?? '–'"></div>
                    <div class="num-l">{{ $currentSeason->name }} ELO</div>
                    <div class="num-s" x-show="stats.highest_elo" x-text="'All-time peak ' + stats.highest_elo"></div>
                </div>
                <div class="num">
                    <div class="num-v" x-text="rank() ? '#' + rank().position : '–'"></div>
                    <div class="num-l" x-text="rank() ? 'of ' + rank().size + ' on the leaderboard' : 'Not on the leaderboard'"></div>
                    <div class="num-s" x-text="rankNote()"></div>
                </div>
                <div class="num">
                    <div class="num-v" x-text="stats.games_played ? stats.win_rate + '%' : '–'"></div>
                    <div class="num-l">Games won</div>
                    <div class="num-s mono" x-show="stats.games_played" x-text="fmt(stats.wins) + '–' + fmt(stats.losses)"></div>
                </div>
                <div class="num">
                    <div class="num-v" x-text="close().total ? close().pct + '%' : '–'"></div>
                    <div class="num-l">Close games won</div>
                    <div class="num-s" x-text="close().total ? close().wins + '–' + close().losses + ' in 11–9s and deuces' : '11–9s and deuces'"></div>
                </div>
            </div>

            <div class="form" x-show="form().length">
                <span class="font-semibold">Last <span x-text="form().length"></span></span>
                <div class="form-cells" role="img" :aria-label="'Last games, oldest first: ' + form().map(m => m.won ? 'won' : 'lost').join(', ')">
                    <template x-for="m in form()" :key="m.id">
                        <a class="form-cell" :class="m.won ? 'w' : 'l'" :href="'/games/ping-pong/matches/' + m.id"
                           :title="(m.won ? 'Won ' : 'Lost ') + m.player_score + '–' + m.opponent_score + ' vs ' + oppName(m)"
                           x-text="m.won ? 'W' : 'L'"></a>
                    </template>
                </div>
                <span class="muted" x-text="streakText()"></span>
            </div>
        </div>

        <div class="min-w-0">
            <div class="side-title">{{ $currentSeason->name }} ELO</div>
            <div class="side-sub" x-text="eloCaption()"></div>
            <div class="chart mt-3" x-ref="elo" @pointermove="eloHover($event)" @pointerleave="eloTip = null" role="img" :aria-label="eloCaption()"></div>
            <div class="empty mt-3" x-show="!loading && elo.length < 2" x-cloak>No rated games this season yet.</div>

            @if ($pastSeasons->isNotEmpty())
                <div class="seasons">
                    <div class="side-title">Past Seasons</div>
                    @foreach ($pastSeasons as $row)
                        <a class="season-row" href="/games/ping-pong/seasons/{{ $row['season']->id }}?player={{ $player->id }}">
                            <span class="season-name">{{ $row['season']->name }}<span>{{ $row['season']->started_at->format('M Y') }} – {{ $row['season']->ended_at->format('M Y') }}</span></span>
                            @if ($row['rank'])
                                <span class="season-rank">#{{ $row['rank'] }}</span>
                            @else
                                <span class="season-rank unranked" title="Fewer than {{ \App\Games\PingPong\Models\PingPongSeason::MIN_GAMES }} games that season">Unranked</span>
                            @endif
                            <span class="season-elo">{{ $row['standing']['elo_rating'] }} ELO</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- ====== Rivals ====== --}}
    <section class="sec">
        <div class="sec-head">
            <h2 class="sec-title">Rivals</h2>
            <span class="sec-sub" x-text="rivalsCaption()"></span>
        </div>
        <template x-if="rivals().length">
            <div class="rivals">
                <div class="rival rival-head" aria-hidden="true">
                    <span>Opponent</span><span class="text-right">Games</span><span class="text-right">Won–lost</span><span>Games won</span><span class="text-right">Last 5</span><span></span>
                </div>
                <template x-for="r in (rivalsAll ? rivals() : rivals().slice(0, 6))" :key="r.key">
                    <a class="rival" :href="r.url || null">
                        <span class="rival-who">
                            <template x-if="r.id">
                                <x-player-avatar-js name="r.name" url="r.avatar" size="md" />
                            </template>
                            <span x-text="r.name"></span>
                        </span>
                        <span class="rival-n" x-text="fmt(r.games)"></span>
                        <span class="rival-rec"><span class="win" x-text="fmt(r.wins)"></span><span class="faint">–</span><span class="loss" x-text="fmt(r.losses)"></span></span>
                        <span class="pct">
                            <span class="pct-track">
                                <span class="pct-fill" :style="pctFill(r.pct)"></span>
                                <span class="pct-mid"></span>
                            </span>
                            <span class="pct-v" :class="r.pct >= 50 ? 'win' : 'loss'" x-text="r.pct + '%'"></span>
                        </span>
                        <span class="mini">
                            <template x-for="(won, k) in r.last" :key="k"><i :class="won ? 'w' : 'l'"></i></template>
                        </span>
                        <span class="rival-go" x-text="r.url ? '→' : ''"></span>
                    </a>
                </template>
            </div>
        </template>
        <button type="button" class="more" x-show="rivals().length > 6" @click="rivalsAll = !rivalsAll"
                x-text="rivalsAll ? 'Show fewer' : 'Show all ' + rivals().length + ' opponents'"></button>
        <div class="empty" x-show="!loading && !rivals().length" x-cloak>No games yet.</div>
    </section>

    {{-- ====== Activity: games per week, won and lost ====== --}}
    <section class="sec" x-show="weeks().length">
        <div class="sec-head">
            <h2 class="sec-title">Games per week</h2>
            <span class="sec-sub" x-text="weeksCaption()"></span>
        </div>
        <div class="chart" x-ref="weeks" @pointermove="weeksHover($event)" @pointerleave="weekTip = null" role="img" :aria-label="weeksCaption()"></div>
        <div class="flex gap-5 mt-3 text-[14px] muted">
            <span><i class="inline-block w-3 h-3 rounded-sm align-[-1px] mr-1.5" style="background:#9be7c4"></i>Won</span>
            <span><i class="inline-block w-3 h-3 rounded-sm align-[-1px] mr-1.5" style="background:#ff8a7d"></i>Lost</span>
        </div>
    </section>

    {{-- ====== How their points are won (singles, from the remotes' tags) ====== --}}
    <section class="sec" x-show="mode === '1v1' && (tags?.has_tags || serve())" x-cloak>
        <div class="sec-head">
            <h2 class="sec-title">How {{ $player->name }} wins points</h2>
            <span class="sec-sub" x-show="tags?.has_tags" x-text="tags ? fmt(tags.total) + ' points won since the remotes started tagging them (May 22, 2026)' : ''"></span>
        </div>
        <template x-if="tags?.has_tags">
            <div>
                <div class="won-bar" role="img" :aria-label="wonParts().map(p => p.label + ' ' + p.pct + '%').join(', ')">
                    <template x-for="p in wonParts()" :key="p.key">
                        <span class="won-seg" :style="'flex:' + p.count + ';background:' + p.color" :title="p.label + ': ' + fmt(p.count) + ' (' + p.pct + '%)'"></span>
                    </template>
                </div>
                <div class="won-legend">
                    <template x-for="p in wonParts()" :key="p.key">
                        <div class="won-key">
                            <i :style="'background:' + p.color"></i>
                            <div><b x-text="p.pct + '%'"></b><span x-text="p.label + ' · ' + fmt(p.count)"></span></div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
        <template x-if="serve()">
            <div class="two">
                <div>
                    <div class="block-title">Points won on serve and receiving</div>
                    <template x-for="row in serve().rows" :key="row.label">
                        <div class="bar-row">
                            <span x-text="row.label"></span>
                            <span class="bar-track"><span class="bar-fill block" :style="'width:' + row.pct + '%'"></span></span>
                            <span class="bar-v" x-text="row.pct + '%'"></span>
                        </div>
                    </template>
                    <div class="note" x-text="serve().note"></div>
                </div>
                <div x-show="serve().errors.total">
                    <div class="block-title">Points lost on their own errors</div>
                    <template x-for="row in serve().errors.rows" :key="row.label">
                        <div class="bar-row">
                            <span x-text="row.label"></span>
                            <span class="bar-track"><span class="bar-fill block" style="background:#ff8a7d" :style="'width:' + row.share + '%'"></span></span>
                            <span class="bar-v" x-text="fmt(row.count)"></span>
                        </div>
                    </template>
                    <div class="note" x-text="serve().errors.note"></div>
                </div>
            </div>
        </template>
        <template x-if="insights?.takeaways?.length">
            <ul class="note list-disc pl-5 mt-5 space-y-1">
                <template x-for="t in insights.takeaways" :key="t"><li x-text="t"></li></template>
            </ul>
        </template>
    </section>

    {{-- ====== Highlights ====== --}}
    <section class="sec" x-show="highlights.length" x-cloak>
        <div class="sec-head">
            <h2 class="sec-title">Highlights</h2>
            <span class="sec-sub" x-text="highlights.length + (highlights.length === 1 ? ' clip' : ' clips')"></span>
        </div>
        <div class="clips">
            <template x-for="clip in (highlightsAll ? highlights : highlights.slice(0, 4))" :key="clip.id">
                <div class="clip">
                    <video :src="clip.url + '#t=0.1'" controls preload="metadata" playsinline></video>
                    <div class="clip-meta">
                        <a :href="'/games/ping-pong/matches/' + clip.match_id"
                           x-text="(clip.match?.left_label || '?') + ' ' + (clip.match?.player_left_score ?? '') + '–' + (clip.match?.player_right_score ?? '') + ' ' + (clip.match?.right_label || '?')"></a>
                        <span class="faint mono" x-text="shortDate(clip.match?.ended_at || clip.created_at)"></span>
                    </div>
                </div>
            </template>
        </div>
        <button type="button" class="more" x-show="highlights.length > 4" @click="highlightsAll = !highlightsAll"
                x-text="highlightsAll ? 'Show fewer' : 'Show all ' + highlights.length + ' clips'"></button>
    </section>

    {{-- ====== Match history, by day ====== --}}
    <section class="sec">
        <div class="sec-head">
            <h2 class="sec-title">Games</h2>
            <span class="sec-sub" x-show="matches.length" x-text="fmt(matches.length) + ' in total, newest first'"></span>
        </div>
        <template x-for="day in days()" :key="day.key">
            <div class="day">
                <div class="day-label" x-text="day.label + ' · ' + day.wins + '–' + (day.games.length - day.wins)"></div>
                <template x-for="m in day.games" :key="m.id">
                    <a class="game" :href="'/games/ping-pong/matches/' + m.id">
                        <span class="game-res" :class="m.won ? 'w' : 'l'" x-text="m.won ? 'W' : 'L'"></span>
                        <span class="game-opp">vs <span x-text="oppName(m)"></span><span class="game-tag" x-show="m.free_play">free play</span><span class="game-tag" x-show="m.logged" title="Final score typed in after the game">logged</span></span>
                        <span class="game-score" x-text="m.player_score + '–' + m.opponent_score"></span>
                        <span class="game-dur" x-text="m.logged ? '' : (m.duration_formatted || '')"></span>
                        <span class="game-time" x-text="clock(m.ended_at)"></span>
                    </a>
                </template>
            </div>
        </template>
        <button type="button" class="more" x-show="matches.length > historyLimit" @click="historyLimit += 30"
                x-text="'Show 30 more (' + fmt(matches.length - historyLimit) + ' left)'"></button>
        <div class="empty" x-show="!loading && !matches.length" x-cloak>No games yet.</div>
    </section>

    <div class="tip" x-show="eloTip || weekTip" x-cloak :style="tipStyle()" x-html="tipHtml()"></div>
</div>

<script>
function playerPage() {
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const cream = (a) => `rgba(245,236,214,${a})`;
    const WIN = '#9be7c4', LOSS = '#ff8a7d';

    return {
        API: '/games/ping-pong/api',
        playerId: {{ $player->id }},
        playerName: @js($player->name),
        mode: '1v1',
        hasDoubles: false,
        loading: true,
        stats: {},
        board: [],
        matches: [],
        h2h: [],
        elo: [],
        tags: null,
        insights: null,
        highlights: [],
        rivalsAll: false,
        highlightsAll: false,
        historyLimit: 30,
        eloTip: null,
        weekTip: null,
        memo: {},

        async init() {
            this.loadHighlights();
            this.fetchJson(`/players/${this.playerId}/stats?mode=2v2`).then(s => { this.hasDoubles = (s?.games_played || 0) > 0; });
            await this.load();
            let t;
            window.addEventListener('resize', () => { clearTimeout(t); t = setTimeout(() => this.draw(), 120); });
        },

        async fetchJson(path) {
            try {
                const res = await fetch(this.API + path);
                return res.ok ? await res.json() : null;
            } catch (e) {
                return null;
            }
        },

        async setMode(mode) {
            if (this.mode === mode) return;
            this.mode = mode;
            this.rivalsAll = false;
            this.historyLimit = 30;
            await this.load();
        },

        async load() {
            this.loading = true;
            const m = this.mode;
            const [stats, board, matches, h2h, elo, tags, insights] = await Promise.all([
                this.fetchJson(`/players/${this.playerId}/stats?mode=${m}`),
                this.fetchJson(`/leaderboard?mode=${m}`),
                this.fetchJson(`/players/${this.playerId}/matches?mode=${m}`),
                this.fetchJson(`/players/${this.playerId}/head-to-head?mode=${m}`),
                this.fetchJson(`/players/${this.playerId}/elo-history?mode=${m}`),
                m === '1v1' ? this.fetchJson(`/players/${this.playerId}/point-tags`) : null,
                m === '1v1' ? this.fetchJson(`/players/${this.playerId}/practice-insights`) : null,
            ]);
            if (m !== this.mode) return;
            this.memo = {};
            this.stats = stats || {};
            this.board = Array.isArray(board) ? board : [];
            this.matches = matches?.matches || [];
            this.h2h = h2h?.records || [];
            this.elo = elo?.history || [];
            this.tags = tags;
            this.insights = insights;
            this.loading = false;
            this.$nextTick(() => this.draw());
        },

        async loadHighlights() {
            const h = await this.fetchJson(`/players/${this.playerId}/highlights`);
            this.highlights = Array.isArray(h) ? h : [];
        },

        cached(key, fn) {
            if (!(key in this.memo)) this.memo[key] = fn();
            return this.memo[key];
        },

        // ---------- Formatting ----------
        fmt(n) {
            return n == null ? '' : Number(n).toLocaleString('en-US');
        },
        oppName(m) {
            return typeof m.opponent === 'string' ? m.opponent : (m.opponent?.name || '?');
        },
        shortDate(iso) {
            return iso ? new Date(iso).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : '';
        },
        /** The ELO history's days are calendar days (midnight UTC): read them as dates, not instants. */
        dayLabel(iso) {
            const [y, m, d] = String(iso).slice(0, 10).split('-').map(Number);
            return new Date(y, m - 1, d).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        },
        clock(iso) {
            return new Date(iso).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
        },

        // ---------- Header ----------
        sinceText() {
            if (!this.matches.length) return this.loading ? '' : (this.mode === '2v2' ? 'Doubles' : 'Singles');
            const first = this.matches[this.matches.length - 1];
            const date = new Date(first.ended_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            return `${this.mode === '2v2' ? 'Doubles' : 'Singles'} since ${date}`;
        },

        rank() {
            return this.cached('rank', () => {
                const at = this.board.findIndex(e => e.player_id === this.playerId);
                return at < 0 ? null : { position: at + 1, size: this.board.length, entry: this.board[at] };
            });
        },

        rankNote() {
            const r = this.rank();
            if (!r) return this.loading ? '' : 'No game in the last 2 weeks';
            const days = r.entry.days_on_top || 0;
            if (days > 0) return `${days} ${days === 1 ? 'day' : 'days'} at #1 this season`;
            const above = this.board[r.position - 2];
            return above ? `${above.elo_rating - r.entry.elo_rating} behind ${above.player_name}` : 'Top of the leaderboard';
        },

        /** The last ten games that count (free play doesn't), oldest first. */
        form() {
            return this.cached('form', () => this.matches.filter(m => !m.free_play).slice(0, 10).reverse());
        },

        streakText() {
            const n = this.stats.streak || 0;
            if (n < 2) return '';
            return this.stats.streak_type === 'W' ? `Won the last ${n}` : `Lost the last ${n}`;
        },

        /** Games decided by two points: 11–9, or any deuce. */
        close() {
            return this.cached('close', () => {
                const games = this.matches.filter(m => Math.abs(m.player_score - m.opponent_score) === 2);
                const wins = games.filter(m => m.won).length;
                return { total: games.length, wins, losses: games.length - wins, pct: games.length ? Math.round(wins / games.length * 100) : 0 };
            });
        },

        eloCaption() {
            if (this.elo.length < 2) return '';
            const first = 1200, last = this.elo[this.elo.length - 1].rating_after;
            const d = last - first;
            return `${d >= 0 ? '+' : '−'}${Math.abs(d)} since the season started at 1200`;
        },

        // ---------- Rivals ----------
        rivals() {
            return this.cached('rivals', () => {
                const lastByOpp = {};
                for (const m of this.matches) {
                    const key = typeof m.opponent === 'string' ? m.opponent : String(m.opponent?.id);
                    (lastByOpp[key] ||= []);
                    if (lastByOpp[key].length < 5) lastByOpp[key].push(m.won);
                }
                return this.h2h.map(r => {
                    const solo = typeof r.opponent === 'object' && r.opponent;
                    const key = solo ? String(r.opponent.id) : String(r.opponent);
                    const games = r.wins + r.losses;
                    return {
                        key,
                        id: solo ? r.opponent.id : null,
                        name: solo ? r.opponent.name : String(r.opponent),
                        avatar: solo ? r.opponent.avatar_url : null,
                        url: solo ? `/games/ping-pong/matchup/${this.playerId}/${r.opponent.id}` : null,
                        wins: r.wins, losses: r.losses, games,
                        pct: games ? Math.round(r.wins / games * 100) : 0,
                        last: (lastByOpp[key] || []).slice().reverse(),
                    };
                }).sort((a, b) => b.games - a.games || b.pct - a.pct);
            });
        },

        rivalsCaption() {
            const regular = this.rivals().filter(r => r.games >= 10);
            if (regular.length < 2) return this.rivals().length ? `${this.rivals().length} opponents, most played first` : '';
            const best = regular.reduce((a, b) => (b.pct > a.pct ? b : a));
            const worst = regular.reduce((a, b) => (b.pct < a.pct ? b : a));
            return `Most played first. Best record: ${best.name}, ${best.pct}%. Toughest: ${worst.name}, ${worst.pct}% (10+ games).`;
        },

        pctFill(pct) {
            const color = pct >= 50 ? WIN : LOSS;
            return pct >= 50
                ? `left:50%;width:${pct - 50}%;background:${color}`
                : `left:${pct}%;width:${50 - pct}%;background:${color}`;
        },

        // ---------- Games per week ----------
        weeks() {
            return this.cached('weeks', () => {
                if (!this.matches.length) return [];
                const monday = (d) => {
                    const x = new Date(d.getFullYear(), d.getMonth(), d.getDate());
                    x.setDate(x.getDate() - ((x.getDay() + 6) % 7));
                    return x;
                };
                const byWeek = {};
                for (const m of this.matches) {
                    const k = monday(new Date(m.ended_at)).getTime();
                    byWeek[k] ||= { wins: 0, losses: 0 };
                    m.won ? byWeek[k].wins++ : byWeek[k].losses++;
                }
                const out = [];
                const last = monday(new Date());
                let w = monday(new Date(this.matches[this.matches.length - 1].ended_at));
                while (w <= last) {
                    const k = w.getTime();
                    out.push({ start: new Date(w), ...(byWeek[k] || { wins: 0, losses: 0 }) });
                    w.setDate(w.getDate() + 7);
                }
                return out.slice(-52);
            });
        },

        weeksCaption() {
            const weeks = this.weeks();
            if (!weeks.length) return '';
            const busiest = weeks.reduce((a, b) => (b.wins + b.losses > a.wins + a.losses ? b : a));
            const n = busiest.wins + busiest.losses;
            const lastFour = weeks.slice(-4).reduce((s, w) => s + w.wins + w.losses, 0);
            return `${this.fmt(lastFour)} in the last 4 weeks. Busiest: the week of ${this.shortDate(busiest.start)}, ${n} games.`;
        },

        // ---------- How points are won ----------
        wonParts() {
            return this.cached('won', () => {
                const rows = Object.fromEntries((this.tags?.rows || []).map(r => [r.key, r.count]));
                const parts = [
                    { key: 'forehand', label: 'Forehand winners', color: '#3ec8ff' },
                    { key: 'backhand', label: 'Backhand winners', color: '#b794ff' },
                    { key: 'net', label: 'Net and edge', color: '#ffd166' },
                    { key: 'opponent_error', label: "Opponent's errors", color: cream(0.55) },
                    { key: 'untagged', label: 'Not tagged', color: cream(0.18) },
                ].map(p => ({ ...p, count: rows[p.key] || 0 }));
                const total = parts.reduce((s, p) => s + p.count, 0) || 1;
                return parts.filter(p => p.count > 0).map(p => ({ ...p, pct: Math.round(p.count / total * 100) }));
            });
        },

        serve() {
            return this.cached('serve', () => {
                const s = this.insights?.serve, e = this.insights?.errors;
                if (!s) return null;
                const served = s.serve_won + s.serve_lost, received = s.return_won + s.return_lost;
                if (served + received === 0) return null;
                const pct = (a, b) => (b ? Math.round(a / b * 100) : 0);
                const errTotal = (e?.net || 0) + (e?.long_wide || 0) + (e?.untyped || 0);
                const lost = s.serve_lost + s.return_lost;
                const errRows = [
                    { label: 'Into the net', count: e?.net || 0 },
                    { label: 'Long or wide', count: e?.long_wide || 0 },
                    { label: 'Not typed', count: e?.untyped || 0 },
                ].filter(r => r.count > 0).map(r => ({ ...r, share: pct(r.count, errTotal) }));
                return {
                    rows: [
                        { label: 'Serving', pct: pct(s.serve_won, served) },
                        { label: 'Receiving', pct: pct(s.return_won, received) },
                    ],
                    note: `${this.fmt(s.serve_won)} of ${this.fmt(served)} points on their serve, ${this.fmt(s.return_won)} of ${this.fmt(received)} on the other's.`,
                    errors: {
                        total: errTotal,
                        rows: errRows,
                        note: `${pct(errTotal, lost)}% of the ${this.fmt(lost)} points they lost were their own errors.`,
                    },
                };
            });
        },

        // ---------- Match history ----------
        days() {
            return this.cached('days:' + this.historyLimit, () => {
                const today = new Date(); today.setHours(0, 0, 0, 0);
                const out = [];
                for (const m of this.matches.slice(0, this.historyLimit)) {
                    const d = new Date(m.ended_at);
                    const day = new Date(d.getFullYear(), d.getMonth(), d.getDate());
                    const key = day.getTime();
                    let group = out[out.length - 1];
                    if (!group || group.key !== key) {
                        const diff = Math.round((today - day) / 86400000);
                        const label = diff === 0 ? 'Today' : diff === 1 ? 'Yesterday'
                            : day.toLocaleDateString('en-US', { weekday: 'long', month: 'short', day: 'numeric', ...(day.getFullYear() !== today.getFullYear() ? { year: 'numeric' } : {}) });
                        group = { key, label, games: [], wins: 0 };
                        out.push(group);
                    }
                    group.games.push(m);
                    if (m.won) group.wins++;
                }
                return out;
            });
        },

        // ---------- Charts ----------
        draw() {
            this.drawElo();
            this.drawWeeks();
        },

        eloGeom() {
            const host = this.$refs.elo;
            if (!host || this.elo.length < 2) return null;
            const W = Math.max(260, host.clientWidth), H = 210;
            const pad = { l: 44, r: 56, t: 14, b: 26 };
            const vals = this.elo.map(p => p.rating_after);
            let lo = Math.min(1200, ...vals), hi = Math.max(1200, ...vals);
            const span = Math.max(40, hi - lo);
            lo -= span * 0.08; hi += span * 0.08;
            const n = this.elo.length;
            const x = i => pad.l + (i / (n - 1)) * (W - pad.l - pad.r);
            const y = v => pad.t + (hi - v) / (hi - lo) * (H - pad.t - pad.b);
            return { host, W, H, pad, lo, hi, n, x, y, vals };
        },

        drawElo() {
            const g = this.eloGeom();
            if (!this.$refs.elo) return;
            if (!g) { this.$refs.elo.innerHTML = ''; return; }
            const { W, H, pad, n, x, y, vals } = g;
            const parts = [];
            // Gridlines: three round values
            const step = [10, 20, 25, 50, 100, 200].find(s => (g.hi - g.lo) / s <= 4) || 200;
            for (let v = Math.ceil(g.lo / step) * step; v <= g.hi; v += step) {
                parts.push(`<line x1="${pad.l}" x2="${W - pad.r}" y1="${y(v)}" y2="${y(v)}" stroke="${cream(v === 1200 ? 0.28 : 0.07)}" ${v === 1200 ? 'stroke-dasharray="4 4"' : ''}/>`);
                parts.push(`<text x="${pad.l - 8}" y="${y(v) + 4}" text-anchor="end" font-family="JetBrains Mono, monospace" font-size="12" fill="${cream(0.45)}">${v}</text>`);
            }
            const line = vals.map((v, i) => `${i ? 'L' : 'M'}${x(i).toFixed(1)},${y(v).toFixed(1)}`).join(' ');
            parts.push(`<path d="${line} L${x(n - 1)},${H - pad.b} L${x(0)},${H - pad.b} Z" fill="${cream(0.06)}"/>`);
            parts.push(`<path d="${line}" fill="none" stroke="#f5ecd6" stroke-width="2" stroke-linejoin="round"/>`);
            // Peak and current
            const peakAt = vals.indexOf(Math.max(...vals));
            const last = vals[n - 1];
            parts.push(`<circle cx="${x(n - 1)}" cy="${y(last)}" r="4.5" fill="#f5ecd6"/>`);
            parts.push(`<text x="${x(n - 1) + 9}" y="${y(last) + 5}" font-family="JetBrains Mono, monospace" font-size="15" font-weight="700" fill="#f5ecd6">${last}</text>`);
            if (peakAt !== n - 1 && vals[peakAt] > last) {
                parts.push(`<circle cx="${x(peakAt)}" cy="${y(vals[peakAt])}" r="3.5" fill="#ffd166"/>`);
                parts.push(`<text x="${x(peakAt)}" y="${y(vals[peakAt]) - 9}" text-anchor="middle" font-family="JetBrains Mono, monospace" font-size="12" fill="#ffd166">peak ${vals[peakAt]}</text>`);
            }
            // Date axis: first and last day
            const d = i => this.dayLabel(this.elo[i].created_at);
            parts.push(`<text x="${x(0)}" y="${H - 6}" font-size="12" fill="${cream(0.45)}">${d(0)}</text>`);
            parts.push(`<text x="${x(n - 1)}" y="${H - 6}" text-anchor="end" font-size="12" fill="${cream(0.45)}">${d(n - 1)}</text>`);
            if (this.eloTip) {
                const i = this.eloTip.i;
                parts.push(`<line x1="${x(i)}" x2="${x(i)}" y1="${pad.t}" y2="${H - pad.b}" stroke="${cream(0.3)}"/>`);
                parts.push(`<circle cx="${x(i)}" cy="${y(vals[i])}" r="4" fill="#06081b" stroke="#f5ecd6" stroke-width="2"/>`);
            }
            this.$refs.elo.innerHTML = `<svg width="${W}" height="${H}" aria-hidden="true">${parts.join('')}</svg>`;
        },

        eloHover(e) {
            const g = this.eloGeom();
            if (!g) return;
            const r = g.host.getBoundingClientRect();
            const px = e.clientX - r.left;
            const i = Math.max(0, Math.min(g.n - 1, Math.round((px - g.pad.l) / (g.W - g.pad.l - g.pad.r) * (g.n - 1))));
            const prev = i > 0 ? this.elo[i - 1].rating_after : 1200;
            const v = this.elo[i].rating_after;
            this.eloTip = { i, ref: g.host, x: g.x(i), y: g.y(v), html: `${esc(this.dayLabel(this.elo[i].created_at))}<br><b>${v}</b> <span style="color:${v - prev >= 0 ? WIN : LOSS}">${v - prev >= 0 ? '+' : '−'}${Math.abs(v - prev)}</span> that day` };
            this.drawElo();
        },

        weeksGeom() {
            const host = this.$refs.weeks;
            const weeks = this.weeks();
            if (!host || !weeks.length) return null;
            const W = Math.max(280, host.clientWidth), H = 200;
            const pad = { l: 36, r: 4, t: 10, b: 26 };
            const max = Math.max(1, ...weeks.map(w => w.wins + w.losses));
            const step = [5, 10, 20, 25, 50, 100].find(s => max / s <= 4) || 100;
            const top = Math.ceil(max / step) * step;
            const slot = (W - pad.l - pad.r) / weeks.length;
            const y = v => pad.t + (1 - v / top) * (H - pad.t - pad.b);
            return { host, W, H, pad, weeks, step, top, slot, y };
        },

        drawWeeks() {
            const g = this.weeksGeom();
            if (!this.$refs.weeks) return;
            if (!g) { this.$refs.weeks.innerHTML = ''; return; }
            const { W, H, pad, weeks, step, top, slot, y } = g;
            const parts = [];
            for (let v = 0; v <= top; v += step) {
                parts.push(`<line x1="${pad.l}" x2="${W - pad.r}" y1="${y(v)}" y2="${y(v)}" stroke="${cream(v ? 0.07 : 0.25)}"/>`);
                parts.push(`<text x="${pad.l - 8}" y="${y(v) + 4}" text-anchor="end" font-family="JetBrains Mono, monospace" font-size="12" fill="${cream(0.45)}">${v}</text>`);
            }
            const bw = Math.max(2, Math.min(22, slot - 2));
            weeks.forEach((w, i) => {
                const cx = pad.l + slot * (i + 0.5), x0 = cx - bw / 2;
                const hover = this.weekTip?.i === i;
                if (w.wins) parts.push(`<rect x="${x0}" y="${y(w.wins)}" width="${bw}" height="${y(0) - y(w.wins)}" fill="${WIN}" opacity="${this.weekTip && !hover ? 0.45 : 1}"/>`);
                if (w.losses) parts.push(`<rect x="${x0}" y="${y(w.wins + w.losses)}" width="${bw}" height="${Math.max(0, y(w.wins) - y(w.wins + w.losses) - (w.wins ? 2 : 0))}" rx="2" fill="${LOSS}" opacity="${this.weekTip && !hover ? 0.45 : 1}"/>`);
            });
            // Month labels under the first week of each month
            let lastMonth = -1, lastX = -100;
            weeks.forEach((w, i) => {
                const month = w.start.getMonth();
                const cx = pad.l + slot * (i + 0.5);
                if (month !== lastMonth && cx - lastX > 40) {
                    parts.push(`<text x="${cx}" y="${H - 6}" text-anchor="middle" font-size="12" fill="${cream(0.45)}">${w.start.toLocaleDateString('en-US', { month: 'short' })}</text>`);
                    lastX = cx;
                }
                lastMonth = month;
            });
            this.$refs.weeks.innerHTML = `<svg width="${W}" height="${H}" aria-hidden="true">${parts.join('')}</svg>`;
        },

        weeksHover(e) {
            const g = this.weeksGeom();
            if (!g) return;
            const r = g.host.getBoundingClientRect();
            const i = Math.floor((e.clientX - r.left - g.pad.l) / g.slot);
            if (i < 0 || i >= g.weeks.length) { this.weekTip = null; this.drawWeeks(); return; }
            const w = g.weeks[i], n = w.wins + w.losses;
            const x = g.pad.l + g.slot * (i + 0.5);
            this.weekTip = {
                i, ref: g.host, x, y: g.y(n),
                html: `Week of ${esc(this.shortDate(w.start))}<br>` + (n ? `<b>${n}</b> games · <span style="color:${WIN}">${w.wins} won</span> · <span style="color:${LOSS}">${w.losses} lost</span>` : 'No games'),
            };
            this.drawWeeks();
        },

        tipStyle() {
            const t = this.eloTip || this.weekTip;
            if (!t) return '';
            const host = t.ref.getBoundingClientRect(), root = this.$root.getBoundingClientRect();
            const left = host.left - root.left + t.x, top = host.top - root.top + t.y;
            const flip = t.x > host.width / 2;
            return `left:${left}px;top:${top}px;transform:translate(${flip ? 'calc(-100% - 14px)' : '14px'}, -50%)`;
        },

        tipHtml() {
            return (this.eloTip || this.weekTip)?.html || '';
        },
    };
}
</script>
</div>{{-- /pph-stage --}}
@endsection
