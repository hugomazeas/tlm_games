@extends('layouts.app')

@section('title', 'Ping Pong Stats - Games Hub')
@section('main-class', 'px-4 py-4')

@php
    $tz = $office['timezone'];
    $day = fn (?string $iso, string $format = 'M j, Y') => $iso ? \Illuminate\Support\Carbon::parse($iso)->setTimezone($tz)->format($format) : '';
    $clock = fn (int $seconds) => intdiv($seconds, 60).':'.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT);
    $totals = $office['totals'];
    $records = $office['records'];
    $hours = intdiv($totals['seconds'], 3600);
@endphp

@section('content')
@include('games.ping-pong.partials.chrome', ['pageTitle' => 'Stats', 'pageBack' => '/games/ping-pong'])

<div class="pph-stage relative rounded-3xl p-4 md:p-7 overflow-x-hidden" x-data="ppStats(@js(['weeks' => $office['weeks'], 'heatmap' => $office['heatmap']]))" x-init="init()">
<style>
    .st { position: relative; color: #f5ecd6; }
    .st [x-cloak] { display: none !important; }
    .st .mono { font-family: 'JetBrains Mono', monospace; font-variant-numeric: tabular-nums; }
    .st .faint { color: rgba(245, 236, 214, 0.5); }
    .st a { color: inherit; text-decoration: none; }

    /* Hero */
    .st .hero { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 20px 56px; align-items: end; }
    .st .hero-k { font-size: 13px; font-weight: 600; letter-spacing: 0.16em; text-transform: uppercase; color: rgba(245, 236, 214, 0.5); }
    .st .hero-n { font-family: 'Anton', sans-serif; font-size: clamp(110px, 15vw, 230px); line-height: 0.86; letter-spacing: -0.01em; margin-top: 10px; }
    .st .hero-l { font-family: 'Anton', sans-serif; font-size: clamp(24px, 2.4vw, 36px); text-transform: uppercase; color: #ff5a4a; margin-top: 22px; }
    .st .hero-side { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); border-top: 1px solid rgba(245, 236, 214, 0.14); }
    .st .hero-stat { padding: 18px 16px 4px 0; min-width: 0; }
    .st .hero-stat + .hero-stat { padding-left: 18px; border-left: 1px solid rgba(245, 236, 214, 0.1); }
    .st .hero-v { font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: clamp(30px, 3.4vw, 52px); line-height: 1; }
    .st .hero-sl { margin-top: 10px; font-size: 15px; font-weight: 600; }
    .st .hero-ss { margin-top: 3px; font-size: 14px; color: rgba(245, 236, 214, 0.55); }
    .st .season { display: inline-flex; align-items: center; gap: 10px; margin-top: 22px; padding: 8px 14px; border-radius: 999px; border: 1px solid rgba(255, 209, 102, 0.35); font-size: 15px; }
    .st .season b { color: #ffd166; }

    /* Sections */
    .st .sec { margin-top: 64px; }
    .st .sec-head { display: flex; flex-wrap: wrap; align-items: baseline; gap: 6px 16px; margin-bottom: 20px; }
    .st .sec-title { font-family: 'Anton', sans-serif; font-size: 34px; line-height: 1; text-transform: uppercase; }
    .st .sec-sub { font-size: 15px; color: rgba(245, 236, 214, 0.55); }
    .st .sec-head .push { margin-left: auto; }
    .st .two { display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr); gap: 48px; }
    .st .tip { position: absolute; pointer-events: none; z-index: 5; padding: 8px 10px; border-radius: 8px; background: #0a0f24; border: 1px solid rgba(245, 236, 214, 0.18); font-size: 13px; line-height: 1.5; white-space: nowrap; box-shadow: 0 8px 28px rgba(0, 0, 0, 0.5); }
    .st .tip b { font-family: 'JetBrains Mono', monospace; }
    .st .readout { margin-top: 12px; font-size: 14px; color: rgba(245, 236, 214, 0.6); min-height: 21px; }
    .st .readout b { color: #f5ecd6; font-family: 'JetBrains Mono', monospace; }

    /* Rhythm */
    .st .weeks { position: relative; }
    .st .weeks svg { display: block; overflow: visible; }
    .st .heat { display: grid; gap: 3px; }
    .st .heat-cell { aspect-ratio: 1; border-radius: 3px; min-width: 0; }
    .st .heat-cell:hover { outline: 2px solid #f5ecd6; outline-offset: 1px; }
    .st .heat-day { font-size: 12px; color: rgba(245, 236, 214, 0.5); align-self: center; }
    .st .heat-hour { font-size: 11px; color: rgba(245, 236, 214, 0.45); font-family: 'JetBrains Mono', monospace; }
    .st .heat-scale { display: flex; align-items: center; gap: 8px; margin-top: 12px; font-size: 13px; color: rgba(245, 236, 214, 0.5); }
    .st .heat-scale i { display: block; width: 14px; height: 14px; border-radius: 3px; }

    /* Hall of fame */
    .st .seg { display: inline-flex; border-radius: 999px; border: 1px solid rgba(245, 236, 214, 0.18); padding: 3px; }
    .st .seg button { padding: 6px 14px; border-radius: 999px; font-size: 14px; font-weight: 600; color: rgba(245, 236, 214, 0.55); }
    .st .seg button.on { background: rgba(245, 236, 214, 0.12); color: #f5ecd6; }
    .st .awards { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); border-top: 1px solid rgba(245, 236, 214, 0.14); }
    .st .award { display: block; padding: 20px 20px 20px 0; border-bottom: 1px solid rgba(245, 236, 214, 0.1); min-width: 0; }
    .st .award:not(:nth-child(3n+1)) { padding-left: 20px; border-left: 1px solid rgba(245, 236, 214, 0.1); }
    .st .award:hover .award-who { text-decoration: underline; text-underline-offset: 4px; }
    .st .award-t { display: flex; align-items: center; gap: 10px; font-size: 13px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: rgba(245, 236, 214, 0.6); }
    .st .award-t span:first-child { font-size: 22px; letter-spacing: 0; }
    .st .award-row { display: flex; align-items: center; gap: 12px; margin-top: 14px; }
    .st .award-who { font-family: 'Anton', sans-serif; font-size: 30px; line-height: 1; text-transform: uppercase; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; }
    .st .award-v { margin-left: auto; font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: 20px; color: #3ec8ff; white-space: nowrap; }
    .st .award-s { margin-top: 8px; font-size: 14px; color: rgba(245, 236, 214, 0.55); }
    .st .award-f { margin-top: 2px; font-size: 13px; color: rgba(245, 236, 214, 0.38); }

    /* Records */
    .st .records { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    .st .record { display: block; padding: 18px; border-radius: 14px; background: rgba(245, 236, 214, 0.035); border: 1px solid rgba(245, 236, 214, 0.1); min-width: 0; transition: border-color 0.15s, background 0.15s; }
    .st a.record:hover { border-color: rgba(245, 236, 214, 0.35); background: rgba(245, 236, 214, 0.06); }
    .st .record-l { font-size: 13px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: rgba(245, 236, 214, 0.55); }
    .st .record-v { font-family: 'Anton', sans-serif; font-size: clamp(44px, 4.4vw, 64px); line-height: 1; margin-top: 12px; }
    .st .record-u { font-family: 'Bricolage Grotesque', sans-serif; font-size: 18px; color: rgba(245, 236, 214, 0.55); margin-left: 6px; }
    .st .record-who { margin-top: 10px; font-size: 16px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .st .record-d { margin-top: 3px; font-size: 14px; color: rgba(245, 236, 214, 0.5); }

    /* The race */
    .st .race { position: relative; }
    .st .race svg { display: block; overflow: visible; }
    .st .race-names { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
    .st .race-name { display: inline-flex; align-items: center; gap: 8px; padding: 5px 12px 5px 5px; border-radius: 999px; border: 1px solid rgba(245, 236, 214, 0.15); font-size: 14px; font-weight: 600; cursor: pointer; }
    .st .race-name.on { border-color: #ffd166; background: rgba(255, 209, 102, 0.1); }
    .st .race-name b { font-family: 'JetBrains Mono', monospace; color: rgba(245, 236, 214, 0.6); }

    /* The ladder */
    .st .ladder { position: relative; }
    .st .ladder-dot { position: absolute; transform: translate(-50%, -50%); display: block; border-radius: 999px; transition: transform 0.12s; }
    .st .ladder-dot:hover { transform: translate(-50%, -50%) scale(1.25); z-index: 3; }
    .st .ladder-dot .player-avatar { width: 34px; height: 34px; font-size: 12px; }
    .st .ladder-axis { position: absolute; left: 0; right: 0; height: 1px; background: rgba(245, 236, 214, 0.25); }
    .st .ladder-tick { position: absolute; transform: translateX(-50%); font-size: 12px; font-family: 'JetBrains Mono', monospace; color: rgba(245, 236, 214, 0.45); }
    .st .ladder-tick::before { content: ''; position: absolute; left: 50%; top: -9px; width: 1px; height: 6px; background: rgba(245, 236, 214, 0.3); }

    /* Seasons */
    .st .seasons { border-top: 1px solid rgba(245, 236, 214, 0.14); }
    .st .season-row { display: grid; grid-template-columns: 220px repeat(3, minmax(0, 1fr)) 20px; gap: 16px; align-items: center; padding: 16px 0; border-bottom: 1px solid rgba(245, 236, 214, 0.1); }
    .st a.season-row:hover { background: rgba(245, 236, 214, 0.03); }
    .st .season-name { font-family: 'Anton', sans-serif; font-size: 26px; text-transform: uppercase; line-height: 1; }
    .st .season-dates { margin-top: 6px; font-size: 13px; color: rgba(245, 236, 214, 0.5); }
    .st .podium { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .st .podium-rank { font-family: 'Anton', sans-serif; font-size: 22px; width: 18px; text-align: center; flex: none; }
    .st .podium-name { font-size: 16px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .st .podium-elo { font-family: 'JetBrains Mono', monospace; font-size: 13px; color: rgba(245, 236, 214, 0.5); }

    @media (max-width: 1023px) {
        .st .two { grid-template-columns: 1fr; gap: 48px; }
        .st .records { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .st .awards { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .st .award:not(:nth-child(3n+1)) { padding-left: 0; border-left: 0; }
        .st .award:nth-child(2n) { padding-left: 20px; border-left: 1px solid rgba(245, 236, 214, 0.1); }
    }
    @media (max-width: 767px) {
        .st .hero { grid-template-columns: 1fr; }
        .st .hero-side { grid-template-columns: 1fr 1fr 1fr; }
        .st .hero-stat { padding-right: 8px; }
        .st .hero-stat + .hero-stat { padding-left: 10px; }
        .st .hero-sl { font-size: 13px; }
        .st .hero-ss { display: none; }
        .st .sec { margin-top: 52px; }
        .st .sec-title { font-size: 28px; }
        .st .records { gap: 10px; }
        .st .record { padding: 14px; }
        .st .record-who { font-size: 14px; }
        .st .awards { grid-template-columns: 1fr; }
        .st .award:nth-child(n) { padding-left: 0; border-left: 0; }
        .st .season-row { grid-template-columns: minmax(0, 1fr) 20px; gap: 10px; }
        .st .season-row .podium { grid-column: 1; }
        .st .season-row .season-go { grid-column: 2; grid-row: 1; }
    }
</style>

<div class="st">
    {{-- ===== The office in numbers ===== --}}
    <div class="hero">
        <div>
            <div class="hero-k">{{ $totals['since'] ? 'Since '.$day($totals['since'], 'F Y') : 'The office' }}</div>
            <div class="hero-n" data-total-games>{{ number_format($totals['games']) }}</div>
            <div class="hero-l">{{ $totals['games'] === 1 ? 'game played' : 'games played' }}</div>
        </div>
        <div>
            <div class="hero-side">
                <div class="hero-stat">
                    <div class="hero-v">{{ number_format($totals['points']) }}</div>
                    <div class="hero-sl">Points</div>
                    <div class="hero-ss">{{ $totals['games'] ? round($totals['points'] / $totals['games'], 1).' a game' : '—' }}</div>
                </div>
                <div class="hero-stat">
                    <div class="hero-v">{{ number_format($hours) }}<span class="faint" style="font-size:0.5em">h</span></div>
                    <div class="hero-sl">At the table</div>
                    <div class="hero-ss">Timed games only</div>
                </div>
                <div class="hero-stat">
                    <div class="hero-v">{{ $totals['players'] }}</div>
                    <div class="hero-sl">Players</div>
                    <div class="hero-ss">Played at least once</div>
                </div>
            </div>
            @if ($office['season'])
                <div class="season"><b>{{ $office['season']['name'] }}</b><span>{{ number_format($office['season']['games']) }} games since {{ $day($office['season']['started_at'], 'M j') }}</span></div>
            @endif
        </div>
    </div>

    {{-- ===== Rhythm ===== --}}
    <section class="sec two">
        <div>
            <div class="sec-head">
                <h2 class="sec-title">Every week</h2>
                <span class="sec-sub">Games played, the last {{ count($office['weeks']) }} weeks</span>
            </div>
            <div class="weeks" x-ref="weeks" @mousemove="hoverWeek($event)" @mouseleave="weekIndex = null">
                <div x-html="weeksSvg()"></div>
            </div>
            <div class="readout">
                <template x-if="weekIndex !== null">
                    <span>Week of <span x-text="weekLabel(weeks[weekIndex].week_start)"></span>: <b x-text="weeks[weekIndex].games"></b> games<span x-show="weekIndex === weeks.length - 1"> so far</span></span>
                </template>
                <template x-if="weekIndex === null">
                    <span>Busiest: week of <span x-text="weekLabel(busiestWeek().week_start)"></span>, <b x-text="busiestWeek().games"></b> games · average <b x-text="weeklyAverage()"></b> a week</span>
                </template>
            </div>
        </div>
        <div>
            <div class="sec-head">
                <h2 class="sec-title">When we play</h2>
                <span class="sec-sub">Games started, by day and hour · last 6 months</span>
            </div>
            <div class="heat" :style="`grid-template-columns: 34px repeat(${heatHours().length}, minmax(0, 1fr))`">
                <template x-for="(row, d) in heatRows()" :key="d">
                    <div style="display:contents">
                        <span class="heat-day" x-text="row.label"></span>
                        <template x-for="h in heatHours()" :key="h">
                            <span class="heat-cell" :style="`background:${heatColor(row.counts[h])}`"
                                  @mouseenter="heatHover = { day: row.name, hour: h, games: row.counts[h] }" @mouseleave="heatHover = null"></span>
                        </template>
                    </div>
                </template>
                <span></span>
                <template x-for="h in heatHours()" :key="'h' + h">
                    <span class="heat-hour" x-text="h % 3 === 0 ? h + 'h' : ''"></span>
                </template>
            </div>
            <div class="readout">
                <template x-if="heatHover">
                    <span><span x-text="heatHover.day"></span>, <span x-text="heatHover.hour + ':00–' + (heatHover.hour + 1) + ':00'"></span>: <b x-text="heatHover.games"></b> games</span>
                </template>
                <template x-if="!heatHover && peakSlot()">
                    <span>Rush hour: <span x-text="peakSlot().day + 's, ' + peakSlot().hour + ':00'"></span> · <b x-text="peakSlot().games"></b> games</span>
                </template>
            </div>
        </div>
    </section>

    {{-- ===== Records ===== --}}
    <section class="sec">
        <div class="sec-head">
            <h2 class="sec-title">Records</h2>
            <span class="sec-sub">All time · free play doesn't count</span>
        </div>
        <div class="records">
            @if ($r = $records['longest_streak'])
                <a class="record" href="/games/ping-pong/players/{{ $r['player_id'] }}">
                    <div class="record-l">Win streak</div>
                    <div class="record-v" style="color:#ffd166">{{ $r['length'] }}<span class="record-u">in a row</span></div>
                    <div class="record-who">{{ $r['player'] }}</div>
                    <div class="record-d">Singles · {{ $day($r['date']) }}</div>
                </a>
            @endif
            @if ($r = $records['highest_elo'])
                <a class="record" href="/games/ping-pong/matches/{{ $r['match_id'] }}">
                    <div class="record-l">Peak ELO</div>
                    <div class="record-v">{{ $r['elo'] }}</div>
                    <div class="record-who">{{ $r['player'] }}</div>
                    <div class="record-d">{{ $day($r['date']) }}</div>
                </a>
            @endif
            @if ($r = $records['biggest_upset'])
                <a class="record" href="/games/ping-pong/matches/{{ $r['match_id'] }}">
                    <div class="record-l">Biggest upset</div>
                    <div class="record-v" style="color:#3ec8ff">{{ $r['gap'] }}<span class="record-u">ELO below</span></div>
                    <div class="record-who">{{ $r['winner'] }} won {{ $r['score'] }}</div>
                    <div class="record-d">{{ $r['left'] }} vs {{ $r['right'] }} · {{ $day($r['date']) }}</div>
                </a>
            @endif
            @if ($r = $records['biggest_comeback'])
                <a class="record" href="/games/ping-pong/matches/{{ $r['match_id'] }}">
                    <div class="record-l">Comeback</div>
                    <div class="record-v" style="color:#9be7c4">{{ $r['deficit'] }}<span class="record-u">points down</span></div>
                    <div class="record-who">{{ $r['winner'] }} won {{ $r['score'] }}</div>
                    <div class="record-d">{{ $r['left'] }} vs {{ $r['right'] }} · {{ $day($r['date']) }}</div>
                </a>
            @endif
            @if ($r = $records['longest_game'])
                <a class="record" href="/games/ping-pong/matches/{{ $r['match_id'] }}">
                    <div class="record-l">Longest game</div>
                    <div class="record-v">{{ $clock($r['seconds']) }}</div>
                    <div class="record-who">{{ $r['left'] }} vs {{ $r['right'] }}</div>
                    <div class="record-d">{{ $r['score'] }} · {{ $day($r['date']) }}</div>
                </a>
            @endif
            @if ($r = $records['most_points'])
                <a class="record" href="/games/ping-pong/matches/{{ $r['match_id'] }}">
                    <div class="record-l">Most points</div>
                    <div class="record-v" style="color:#ff5a4a">{{ $r['score'] }}</div>
                    <div class="record-who">{{ $r['left'] }} vs {{ $r['right'] }}</div>
                    <div class="record-d">{{ $r['points'] }} points · {{ $day($r['date']) }}</div>
                </a>
            @endif
            @if ($r = $records['busiest_day'])
                <div class="record">
                    <div class="record-l">Busiest day</div>
                    <div class="record-v">{{ $r['games'] }}<span class="record-u">games</span></div>
                    <div class="record-who">{{ \Illuminate\Support\Carbon::parse($r['date'])->format('l') }}</div>
                    <div class="record-d">{{ \Illuminate\Support\Carbon::parse($r['date'])->format('M j, Y') }}</div>
                </div>
            @endif
            @if ($totals['games'] > 0)
                <div class="record">
                    <div class="record-l">Average game</div>
                    <div class="record-v">{{ $totals['timed_games'] ? $clock((int) round($totals['seconds'] / $totals['timed_games'])) : '—' }}</div>
                    <div class="record-who">{{ round($totals['points'] / $totals['games'], 1) }} points</div>
                    <div class="record-d">{{ $totals['timed_games'] ? 'Over '.number_format($totals['timed_games']).' timed games' : 'No timed games yet' }}</div>
                </div>
            @endif
        </div>
        @if ($totals['games'] === 0)
            <p class="faint" style="padding:30px 0">No games yet: records start with the first one.</p>
        @endif
    </section>

    {{-- ===== Hall of Fame ===== --}}
    <section class="sec" x-show="awards.length > 0" x-cloak>
        <div class="sec-head">
            <h2 class="sec-title">Hall of Fame</h2>
            <span class="sec-sub">Singles, from the tagged points</span>
            <div class="seg push">
                <button type="button" :class="awardsWindow === 'month' && 'on'" @click="setAwardsWindow('month')">This month</button>
                <button type="button" :class="awardsWindow === 'all' && 'on'" @click="setAwardsWindow('all')">All time</button>
            </div>
        </div>
        <div class="awards">
            <template x-for="a in awards" :key="a.key">
                <a class="award" :href="'/games/ping-pong/awards/' + a.key + '?window=' + awardsWindow">
                    <div class="award-t"><span x-text="a.emoji"></span><span x-text="a.title"></span></div>
                    <div class="award-row">
                        <template x-if="a.holder_player_id">
                            <x-player-avatar-js name="a.holder_name" url="avatarOf(a.holder_player_id)" size="md" />
                        </template>
                        <span class="award-who" :class="!a.holder_player_id && 'faint'" x-text="a.holder_name || 'Unclaimed'"></span>
                        <span class="award-v" x-show="a.holder_player_id" x-text="a.value_label"></span>
                    </div>
                    <div class="award-s" x-text="a.runner_up_name ? 'Chased by ' + a.runner_up_name + ' · ' + a.runner_up_value_label : a.blurb"></div>
                    <div class="award-f" x-text="a.formula"></div>
                </a>
            </template>
        </div>
    </section>

    {{-- ===== The race ===== --}}
    <section class="sec" x-show="race.series.length > 0" x-cloak>
        <div class="sec-head">
            <h2 class="sec-title">The race</h2>
            <span class="sec-sub">This season's top {{ 8 }}, ELO at the end of each day</span>
        </div>
        <div class="race" x-ref="race" @mousemove="hoverRace($event)" @mouseleave="raceIndex = null">
            <div x-html="raceSvg()"></div>
            <template x-if="raceIndex !== null">
                <div class="tip" :style="raceTipStyle()">
                    <div class="faint" x-text="dayLabel(race.dates[raceIndex])"></div>
                    <template x-for="row in raceDay(raceIndex)" :key="row.player_id">
                        <div style="display:flex;gap:14px;justify-content:space-between" :style="row.player_id === raceFocus && 'color:#ffd166'">
                            <span x-text="row.player_name"></span><b x-text="row.value"></b>
                        </div>
                    </template>
                </div>
            </template>
        </div>
        <div class="race-names">
            <template x-for="s in race.series" :key="s.player_id">
                <span class="race-name" :class="raceFocus === s.player_id && 'on'"
                      @mouseenter="raceFocus = s.player_id" @click="raceFocus = raceFocus === s.player_id ? null : s.player_id">
                    <x-player-avatar-js name="s.player_name" url="avatarOf(s.player_id)" size="sm" />
                    <span x-text="s.player_name"></span><b x-text="s.elo_rating"></b>
                </span>
            </template>
        </div>
    </section>

    {{-- ===== The ladder ===== --}}
    <section class="sec" x-show="ladder.length > 0" x-cloak>
        <div class="sec-head">
            <h2 class="sec-title">The ladder</h2>
            <span class="sec-sub">Everyone on the leaderboard, by ELO</span>
        </div>
        <div class="ladder" x-ref="ladder" :style="`height:${ladderLayout().height}px`">
            <div class="ladder-axis" :style="`top:${ladderLayout().axis}px`"></div>
            <template x-for="t in ladderLayout().ticks" :key="t.elo">
                <span class="ladder-tick" :style="`left:${t.x}px;top:${ladderLayout().axis + 12}px`" x-text="t.elo"></span>
            </template>
            <template x-for="p in ladderLayout().dots" :key="p.player_id">
                <a class="ladder-dot" :href="'/games/ping-pong/players/' + p.player_id" :style="`left:${p.x}px;top:${p.y}px`"
                   @mouseenter="ladderHover = p" @mouseleave="ladderHover = null" :aria-label="p.player_name + ' ' + p.elo_rating">
                    <x-player-avatar-js name="p.player_name" url="p.avatar_url" size="md" />
                </a>
            </template>
        </div>
        <div class="readout">
            <template x-if="ladderHover">
                <span><span x-text="'#' + ladderHover.rank + ' ' + ladderHover.player_name"></span> · <b x-text="ladderHover.elo_rating"></b></span>
            </template>
            <template x-if="!ladderHover">
                <span><b x-text="ladder.length"></b> players · <b x-text="ladderSpread()"></b> ELO between first and last</span>
            </template>
        </div>
    </section>

    {{-- ===== Seasons ===== --}}
    @if (count($office['seasons']))
        <section class="sec">
            <div class="sec-head">
                <h2 class="sec-title">Past seasons</h2>
                <span class="sec-sub">Each one's final singles podium</span>
            </div>
            <div class="seasons">
                @foreach ($office['seasons'] as $season)
                    <a class="season-row" href="/games/ping-pong/seasons/{{ $season['id'] }}">
                        <div>
                            <div class="season-name">{{ $season['name'] }}</div>
                            <div class="season-dates">{{ $day($season['started_at'], 'M j') }} – {{ $day($season['ended_at']) }} · {{ $season['players'] }} ranked</div>
                        </div>
                        @foreach ($season['podium'] as $standing)
                            <div class="podium">
                                <span class="podium-rank" style="color:{{ ['#ffd166', '#d9dde6', '#e0a370'][$standing['rank'] - 1] ?? '#f5ecd6' }}">{{ $standing['rank'] }}</span>
                                <x-player-avatar :name="$standing['player']" :url="$standing['avatar_url']" size="md" />
                                <div class="min-w-0">
                                    <div class="podium-name">{{ $standing['player'] }}</div>
                                    <div class="podium-elo">{{ $standing['elo'] }}</div>
                                </div>
                            </div>
                        @endforeach
                        @for ($i = count($season['podium']); $i < 3; $i++)
                            <div class="hidden md:block"></div>
                        @endfor
                        <span class="season-go faint">→</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>

<script>
function ppStats(office) {
    return {
        API: '/games/ping-pong/api',
        weeks: office.weeks,
        heatmap: office.heatmap,
        weekIndex: null,
        heatHover: null,
        awards: [],
        awardsWindow: 'month',
        avatars: {},
        race: { dates: [], series: [] },
        raceIndex: null,
        raceFocus: null,
        ladder: [],
        ladderHover: null,
        width: { weeks: 600, race: 900, ladder: 900 },
        RACE_H: 320,
        RACE_PAD_L: 46,
        RACE_PAD_R: 120,

        async init() {
            this.measure();
            window.addEventListener('resize', () => this.measure());
            this.loadAwards();
            const [board, race] = await Promise.all([
                fetch(`${this.API}/leaderboard?mode=1v1`).then(r => r.json()).catch(() => []),
                fetch(`${this.API}/elo-history/top?mode=1v1&limit=8`).then(r => r.json()).catch(() => null),
            ]);
            this.ladder = (board || []).map((p, i) => ({ ...p, rank: i + 1 }));
            this.avatars = Object.fromEntries(this.ladder.map(p => [p.player_id, p.avatar_url]));
            if (race?.series) this.race = race;
            this.$nextTick(() => this.measure());
        },

        measure() {
            for (const key of ['weeks', 'race', 'ladder']) {
                const el = this.$refs[key];
                if (el && el.clientWidth) this.width[key] = el.clientWidth;
            }
        },

        avatarOf(id) {
            return this.avatars[id] ?? null;
        },

        dayLabel(date) {
            return new Date(date + 'T12:00:00').toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric' });
        },

        weekLabel(date) {
            return new Date(date + 'T12:00:00').toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
        },

        async loadAwards() {
            try {
                const res = await fetch(`${this.API}/awards?window=${this.awardsWindow}`);
                this.awards = (await res.json()).awards || [];
            } catch (e) {
                this.awards = [];
            }
        },

        setAwardsWindow(w) {
            if (this.awardsWindow === w) return;
            this.awardsWindow = w;
            this.loadAwards();
        },

        // ---- Every week ----
        WEEKS_H: 180,

        busiestWeek() {
            return this.weeks.reduce((best, w) => (w.games > best.games ? w : best), this.weeks[0]);
        },

        weeklyAverage() {
            const done = this.weeks.slice(0, -1);
            return done.length ? Math.round(done.reduce((s, w) => s + w.games, 0) / done.length) : 0;
        },

        weekSlot() {
            return this.width.weeks / this.weeks.length;
        },

        weeksSvg() {
            const W = this.width.weeks;
            const H = this.WEEKS_H;
            const max = Math.max(1, ...this.weeks.map(w => w.games));
            const step = this.weekSlot();
            const bar = Math.max(3, step - 4);
            const out = [`<svg width="${W}" height="${H + 24}" role="img" aria-label="Games per week">`];
            const avg = this.weeklyAverage();
            this.weeks.forEach((w, i) => {
                const h = w.games ? Math.max(4, (w.games / max) * H) : 0;
                const x = i * step + (step - bar) / 2;
                const last = i === this.weeks.length - 1;
                const color = last ? 'rgba(255,209,102,0.9)' : (this.weekIndex === i ? '#ff8a7d' : '#ff5a4a');
                if (h) out.push(`<rect x="${x.toFixed(1)}" y="${(H - h).toFixed(1)}" width="${bar.toFixed(1)}" height="${h.toFixed(1)}" rx="3" fill="${color}" ${last ? 'fill-opacity="0.7"' : ''}/>`);
                const d = new Date(w.week_start + 'T12:00:00');
                if (d.getDate() <= 7 && i < this.weeks.length - 1) {
                    out.push(`<text x="${x}" y="${H + 18}" font-size="12" fill="rgba(245,236,214,0.45)">${d.toLocaleDateString(undefined, { month: 'short' })}</text>`);
                }
            });
            if (avg) {
                const y = H - (avg / max) * H;
                out.push(`<line x1="0" x2="${W}" y1="${y}" y2="${y}" stroke="rgba(245,236,214,0.45)" stroke-dasharray="4 4"/>`);
                out.push(`<text x="${W}" y="${y - 6}" text-anchor="end" font-size="12" fill="rgba(245,236,214,0.6)">avg ${avg}</text>`);
            }
            out.push('</svg>');
            return out.join('');
        },

        hoverWeek(event) {
            const x = event.clientX - this.$refs.weeks.getBoundingClientRect().left;
            this.weekIndex = Math.max(0, Math.min(this.weeks.length - 1, Math.floor(x / this.weekSlot())));
        },

        // ---- When we play ----
        DAYS: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],

        /** Weekdays always; a weekend day only if someone played on it. */
        heatRows() {
            return this.heatmap
                .map((counts, d) => ({ name: this.DAYS[d], label: this.DAYS[d].slice(0, 3), counts }))
                .filter((row, d) => d < 5 || row.counts.some(c => c > 0));
        },

        /** The hours anyone plays, at least 8h to 18h. */
        heatHours() {
            let first = 8;
            let last = 18;
            this.heatmap.forEach(counts => counts.forEach((c, h) => {
                if (c > 0) {
                    first = Math.min(first, h);
                    last = Math.max(last, h);
                }
            }));
            return Array.from({ length: last - first + 1 }, (_, i) => first + i);
        },

        heatMax() {
            return Math.max(1, ...this.heatmap.flat());
        },

        heatColor(count) {
            if (!count) return 'rgba(245,236,214,0.04)';
            const t = Math.sqrt(count / this.heatMax());
            return `rgba(255,209,102,${(0.14 + t * 0.86).toFixed(2)})`;
        },

        peakSlot() {
            let best = null;
            this.heatmap.forEach((counts, d) => counts.forEach((games, hour) => {
                if (games > 0 && (!best || games > best.games)) best = { day: this.DAYS[d], hour, games };
            }));
            return best;
        },

        // ---- The race ----
        raceRange() {
            const all = this.race.series.flatMap(s => s.values.filter(v => v !== null));
            const lo = Math.floor((Math.min(...all) - 10) / 50) * 50;
            const hi = Math.ceil((Math.max(...all) + 10) / 50) * 50;
            return { lo, hi };
        },

        raceX(i) {
            const n = this.race.dates.length;
            const w = this.width.race - this.RACE_PAD_L - this.RACE_PAD_R;
            return this.RACE_PAD_L + (n <= 1 ? w / 2 : (i / (n - 1)) * w);
        },

        raceY(v) {
            const { lo, hi } = this.raceRange();
            return 8 + (1 - (v - lo) / (hi - lo)) * (this.RACE_H - 16);
        },

        raceSvg() {
            if (!this.race.series.length) return '';
            const W = this.width.race;
            const H = this.RACE_H;
            const { lo, hi } = this.raceRange();
            const step = (hi - lo) > 300 ? 100 : 50;
            const out = [`<svg width="${W}" height="${H + 26}" role="img" aria-label="ELO this season">`];
            for (let v = lo; v <= hi; v += step) {
                out.push(`<line x1="${this.RACE_PAD_L}" x2="${W - this.RACE_PAD_R}" y1="${this.raceY(v)}" y2="${this.raceY(v)}" stroke="rgba(245,236,214,${v === 1200 ? 0.3 : 0.07})" ${v === 1200 ? 'stroke-dasharray="4 4"' : ''}/>`);
                out.push(`<text x="${this.RACE_PAD_L - 8}" y="${this.raceY(v) + 4}" text-anchor="end" font-size="12" fill="rgba(245,236,214,0.4)" font-family="JetBrains Mono, monospace">${v}</text>`);
            }
            // Month ticks under the plot
            let lastMonth = null;
            this.race.dates.forEach((date, i) => {
                const d = new Date(date + 'T12:00:00');
                if (d.getMonth() !== lastMonth) {
                    lastMonth = d.getMonth();
                    out.push(`<text x="${this.raceX(i)}" y="${H + 18}" font-size="12" fill="rgba(245,236,214,0.45)">${d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' })}</text>`);
                }
            });
            const focus = this.raceFocus ?? this.race.series[0].player_id;
            const ordered = [...this.race.series].sort((a, b) => (a.player_id === focus) - (b.player_id === focus));
            ordered.forEach(s => {
                const on = s.player_id === focus;
                let path = '';
                s.values.forEach((v, i) => {
                    if (v === null) return;
                    path += (path ? ' L' : 'M') + this.raceX(i).toFixed(1) + ',' + this.raceY(v).toFixed(1);
                });
                out.push(`<path d="${path}" fill="none" stroke="${on ? '#ffd166' : 'rgba(245,236,214,0.28)'}" stroke-width="${on ? 3 : 1.5}" stroke-linejoin="round"/>`);
            });
            // End labels, nudged apart
            const ends = this.race.series.map(s => ({ s, y: this.raceY(s.values[s.values.length - 1] ?? s.elo_rating) })).sort((a, b) => a.y - b.y);
            for (let i = 1; i < ends.length; i++) ends[i].y = Math.max(ends[i].y, ends[i - 1].y + 16);
            const last = this.raceX(this.race.dates.length - 1);
            ends.forEach(({ s, y }) => {
                const on = s.player_id === focus;
                out.push(`<circle cx="${last}" cy="${this.raceY(s.values[s.values.length - 1] ?? s.elo_rating)}" r="${on ? 4.5 : 3}" fill="${on ? '#ffd166' : 'rgba(245,236,214,0.6)'}"/>`);
                out.push(`<text x="${last + 10}" y="${y + 4}" font-size="13" font-weight="${on ? 700 : 500}" fill="${on ? '#ffd166' : 'rgba(245,236,214,0.7)'}">${this.escape(s.player_name)} <tspan font-family="JetBrains Mono, monospace" fill-opacity="0.7">${s.elo_rating}</tspan></text>`);
            });
            if (this.raceIndex !== null) {
                const x = this.raceX(this.raceIndex);
                out.push(`<line x1="${x}" x2="${x}" y1="0" y2="${H}" stroke="rgba(245,236,214,0.45)"/>`);
            }
            out.push('</svg>');
            return out.join('');
        },

        escape(text) {
            return String(text).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        },

        hoverRace(event) {
            const n = this.race.dates.length;
            if (!n) return;
            const x = event.clientX - this.$refs.race.getBoundingClientRect().left;
            const w = this.width.race - this.RACE_PAD_L - this.RACE_PAD_R;
            if (x < this.RACE_PAD_L - 6 || x > this.width.race - this.RACE_PAD_R + 6) {
                this.raceIndex = null;
                return;
            }
            this.raceIndex = Math.max(0, Math.min(n - 1, Math.round(((x - this.RACE_PAD_L) / w) * (n - 1))));
        },

        raceDay(i) {
            return this.race.series
                .filter(s => s.values[i] !== null)
                .map(s => ({ player_id: s.player_id, player_name: s.player_name, value: s.values[i] }))
                .sort((a, b) => b.value - a.value);
        },

        raceTipStyle() {
            const x = this.raceX(this.raceIndex);
            const flip = x > this.width.race - 260;
            return `top:4px;${flip ? 'right:' + (this.width.race - x + 12) : 'left:' + (x + 12)}px`;
        },

        // ---- The ladder ----
        ladderSpread() {
            const elos = this.ladder.map(p => p.elo_rating);
            return elos.length ? Math.max(...elos) - Math.min(...elos) : 0;
        },

        /** Avatars on one ELO axis; ones that would overlap stack upward, alternating sides. */
        ladderLayout() {
            const W = this.width.ladder;
            const size = 38;
            const pad = size / 2 + 2;
            const elos = this.ladder.map(p => p.elo_rating);
            if (!elos.length) return { height: 0, axis: 0, dots: [], ticks: [] };
            const lo = Math.floor((Math.min(...elos) - 5) / 50) * 50;
            const hi = Math.ceil((Math.max(...elos) + 5) / 50) * 50;
            const x = (elo) => pad + ((elo - lo) / Math.max(1, hi - lo)) * (W - pad * 2);
            const lanes = [];
            const placed = [...this.ladder].sort((a, b) => a.elo_rating - b.elo_rating).map(p => {
                const px = x(p.elo_rating);
                let lane = 0;
                while (lanes[lane] !== undefined && px - lanes[lane] < size + 2) lane++;
                lanes[lane] = px;
                return { ...p, x: px, lane };
            });
            const height = lanes.length * (size + 4) + 40;
            const axis = height - 34;
            const dots = placed.map(p => ({ ...p, y: axis - size / 2 - 6 - p.lane * (size + 4) }));
            const step = (hi - lo) > 400 ? 100 : 50;
            const ticks = [];
            for (let elo = lo; elo <= hi; elo += step) ticks.push({ elo, x: x(elo) });
            return { height, axis, dots, ticks };
        },
    };
}
</script>
</div>
@endsection
