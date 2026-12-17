@extends('layouts.app')

@section('title', $playerA->name . ' vs ' . $playerB->name . ' - Ping Pong')
@section('main-class', 'px-4 py-4')

@section('content')
@include('games.ping-pong.partials.chrome', ['pageTitle' => 'Head to head'])

<div class="pph-stage relative rounded-3xl p-4 md:p-7 overflow-x-hidden"
     x-data="matchupPage({{ $playerA->id }}, {{ $playerB->id }})" x-init="load()">
<style>
    .mu { position: relative; color: #f5ecd6; --a: #ff5a4a; --b: #3ec8ff; }
    .mu [x-cloak] { display: none !important; }
    .mu .mono { font-family: 'JetBrains Mono', monospace; font-variant-numeric: tabular-nums; }
    .mu .faint { color: rgba(245, 236, 214, 0.45); }
    .mu .ca { color: var(--a); }
    .mu .cb { color: var(--b); }

    /* Face-off */
    .mu .vs { display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); align-items: center; gap: 28px; }
    .mu .side { display: flex; align-items: center; gap: 18px; min-width: 0; color: inherit; text-decoration: none; }
    .mu .side.is-b { flex-direction: row-reverse; text-align: right; }
    .mu .side .player-avatar { width: 84px; height: 84px; font-size: 28px; flex: none; }
    .mu .side-name { font-family: 'Anton', sans-serif; font-size: clamp(36px, 5vw, 80px); line-height: 0.9; text-transform: uppercase; overflow-wrap: anywhere; }
    .mu a.side:hover .side-name { text-decoration: underline; text-decoration-thickness: 3px; text-underline-offset: 6px; }
    .mu .side-elo { margin-top: 8px; font-size: 15px; color: rgba(245, 236, 214, 0.6); }
    .mu .side-elo b { font-family: 'JetBrains Mono', monospace; color: #f5ecd6; font-size: 18px; }
    .mu .record { text-align: center; }
    .mu .record-k { font-size: 13px; font-weight: 600; letter-spacing: 0.16em; text-transform: uppercase; color: rgba(245, 236, 214, 0.5); }
    .mu .record-v { font-family: 'Anton', sans-serif; font-size: clamp(64px, 8vw, 128px); line-height: 0.95; white-space: nowrap; }
    .mu .record-v .dash { color: rgba(245, 236, 214, 0.25); padding: 0 0.12em; }
    .mu .split { display: flex; height: 8px; border-radius: 4px; overflow: hidden; gap: 2px; margin: 10px auto 8px; width: min(100%, 320px); }
    .mu .split i { display: block; }
    .mu .record-s { font-size: 14px; color: rgba(245, 236, 214, 0.55); }

    .mu .facts { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin-top: 34px; border-top: 1px solid rgba(245, 236, 214, 0.14); border-bottom: 1px solid rgba(245, 236, 214, 0.14); }
    .mu .fact { padding: 16px 16px 16px 0; min-width: 0; }
    .mu .fact + .fact { padding-left: 16px; border-left: 1px solid rgba(245, 236, 214, 0.1); }
    .mu .fact-v { font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: clamp(24px, 2.6vw, 36px); line-height: 1.05; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .mu .fact-l { margin-top: 8px; font-size: 15px; font-weight: 600; }
    .mu .fact-s { margin-top: 3px; font-size: 14px; color: rgba(245, 236, 214, 0.55); }

    /* Sections */
    .mu .sec { margin-top: 52px; }
    .mu .sec-head { display: flex; flex-wrap: wrap; align-items: baseline; gap: 6px 16px; margin-bottom: 18px; }
    .mu .sec-title { font-family: 'Anton', sans-serif; font-size: 34px; line-height: 1; text-transform: uppercase; }
    .mu .sec-sub { font-size: 15px; color: rgba(245, 236, 214, 0.55); }
    .mu .empty { font-size: 15px; color: rgba(245, 236, 214, 0.5); padding: 40px 0; text-align: center; }

    /* Rivalry chart */
    .mu .chart { position: relative; }
    .mu .chart svg { display: block; overflow: visible; }
    .mu .guide { position: absolute; top: 0; width: 1px; background: rgba(245, 236, 214, 0.45); pointer-events: none; }
    .mu .tip { position: absolute; pointer-events: none; z-index: 5; padding: 8px 10px; border-radius: 8px; background: #0a0f24; border: 1px solid rgba(245, 236, 214, 0.18); font-size: 13px; line-height: 1.45; white-space: nowrap; box-shadow: 0 8px 28px rgba(0, 0, 0, 0.5); }
    .mu .tip b { font-family: 'JetBrains Mono', monospace; }
    .mu .legend { display: flex; flex-wrap: wrap; gap: 8px 20px; margin-top: 12px; font-size: 14px; color: rgba(245, 236, 214, 0.6); }
    .mu .legend i { display: inline-block; width: 10px; height: 10px; border-radius: 2px; margin-right: 7px; vertical-align: -1px; }

    /* Edges */
    .mu .two { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr); gap: 48px; }
    .mu .edge { display: grid; grid-template-columns: 64px minmax(0, 1fr) 150px minmax(0, 1fr) 64px; gap: 12px; align-items: center; padding: 11px 0; border-top: 1px solid rgba(245, 236, 214, 0.1); }
    .mu .edge-v { font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: 18px; }
    .mu .edge-v.is-a { text-align: right; }
    .mu .edge-l { text-align: center; font-size: 15px; font-weight: 600; }
    .mu .edge-l span { display: block; font-size: 13px; font-weight: 400; color: rgba(245, 236, 214, 0.5); }
    .mu .edge-track { height: 10px; border-radius: 5px; background: rgba(245, 236, 214, 0.07); display: flex; overflow: hidden; }
    .mu .edge-track.is-a { justify-content: flex-end; }
    .mu .edge-track i { display: block; height: 100%; border-radius: 5px; }
    .mu .edge.lead-a .edge-v.is-a, .mu .edge.lead-b .edge-v.is-b { color: #f5ecd6; }
    .mu .edge:not(.lead-a) .edge-v.is-a, .mu .edge:not(.lead-b) .edge-v.is-b { color: rgba(245, 236, 214, 0.5); }
    .mu .scores { display: flex; flex-direction: column; gap: 8px; }
    .mu .score-row { display: grid; grid-template-columns: 64px minmax(0, 1fr) 40px; gap: 12px; align-items: center; font-size: 15px; }
    .mu .score-row b { font-family: 'Anton', sans-serif; font-size: 22px; font-weight: 400; }
    .mu .score-bar { display: flex; height: 10px; border-radius: 5px; overflow: hidden; gap: 2px; }
    .mu .score-bar i { display: block; min-width: 3px; }

    /* Every meeting */
    .mu .games { border-top: 1px solid rgba(245, 236, 214, 0.14); }
    .mu .game { display: grid; grid-template-columns: 110px 130px minmax(0, 1fr) 80px 80px 20px; gap: 16px; align-items: center; padding: 10px 0; border-bottom: 1px solid rgba(245, 236, 214, 0.08); color: inherit; text-decoration: none; }
    .mu a.game:hover { background: rgba(245, 236, 214, 0.03); }
    .mu .game-head { font-size: 13px; color: rgba(245, 236, 214, 0.5); padding: 8px 0; }
    .mu .game-date { font-size: 15px; }
    .mu .game-score { font-family: 'Anton', sans-serif; font-size: 26px; line-height: 1; }
    .mu .game-score .dash { color: rgba(245, 236, 214, 0.25); padding: 0 4px; }
    .mu .game-score .lose { color: rgba(245, 236, 214, 0.45); }
    .mu .game-flow svg { display: block; width: 100%; height: 38px; }
    .mu .game-n { font-family: 'JetBrains Mono', monospace; font-size: 15px; text-align: right; color: rgba(245, 236, 214, 0.65); }
    .mu .game-go { color: rgba(245, 236, 214, 0.35); }
    .mu .more { margin-top: 16px; padding: 9px 18px; border-radius: 999px; border: 1px solid rgba(245, 236, 214, 0.2); background: transparent; color: #f5ecd6; font-size: 15px; font-weight: 600; cursor: pointer; }
    .mu .more:hover { border-color: rgba(245, 236, 214, 0.5); }
    .mu .note { margin-top: 12px; font-size: 14px; color: rgba(245, 236, 214, 0.55); }

    @media (max-width: 1023px) {
        .mu .two { grid-template-columns: 1fr; gap: 40px; }
    }
    @media (max-width: 767px) {
        .mu .vs { grid-template-columns: 1fr 1fr; gap: 18px 12px; }
        .mu .record { grid-column: 1 / -1; grid-row: 1; }
        .mu .side { flex-direction: column; align-items: flex-start; gap: 10px; }
        .mu .side.is-b { flex-direction: column; align-items: flex-end; }
        .mu .side .player-avatar { width: 56px; height: 56px; font-size: 20px; }
        .mu .side-name { font-size: 32px; }
        .mu .facts { grid-template-columns: 1fr 1fr; }
        .mu .fact:nth-child(3) { padding-left: 0; border-left: 0; }
        .mu .fact:nth-child(n+3) { border-top: 1px solid rgba(245, 236, 214, 0.1); }
        .mu .edge { grid-template-columns: 52px minmax(0, 1fr) 104px minmax(0, 1fr) 52px; gap: 8px; }
        .mu .edge-v { font-size: 15px; }
        .mu .edge-l { font-size: 13px; }
        .mu .game { grid-template-columns: 70px 92px minmax(0, 1fr) 20px; gap: 10px; }
        .mu .game-dur, .mu .game-elo, .mu .game-head .game-dur, .mu .game-head .game-elo { display: none; }
        .mu .game-score { font-size: 22px; }
        .mu .game-date { font-size: 13px; }
    }
</style>

<div class="mu">
    {{-- ===== Face-off ===== --}}
    <div class="vs">
        <a class="side is-a" href="/games/ping-pong/players/{{ $playerA->id }}">
            <x-player-avatar-js name="data?.player_a?.name ?? ''" url="data?.player_a?.avatar_url" size="lg" />
            <div class="min-w-0">
                <div class="side-name ca">{{ $playerA->name }}</div>
                <div class="side-elo" x-show="data?.player_a?.elo">ELO <b x-text="data?.player_a?.elo"></b></div>
            </div>
        </a>
        <div class="record">
            <div class="record-k">Head to head</div>
            <div class="record-v" x-show="data">
                <span class="ca" x-text="data?.record.a_wins"></span><span class="dash">–</span><span class="cb" x-text="data?.record.b_wins"></span>
            </div>
            <template x-if="data && data.record.games_total > 0">
                <div>
                    <div class="split">
                        <i :style="`flex:${data.record.a_wins};background:var(--a)`"></i>
                        <i :style="`flex:${data.record.b_wins};background:var(--b)`"></i>
                    </div>
                    <div class="record-s" x-text="data.record.games_total + (data.record.games_total === 1 ? ' game' : ' games') + (firstDate() ? ' since ' + firstDate() : '')"></div>
                </div>
            </template>
        </div>
        <a class="side is-b" href="/games/ping-pong/players/{{ $playerB->id }}">
            <x-player-avatar-js name="data?.player_b?.name ?? ''" url="data?.player_b?.avatar_url" size="lg" />
            <div class="min-w-0">
                <div class="side-name cb">{{ $playerB->name }}</div>
                <div class="side-elo" x-show="data?.player_b?.elo">ELO <b x-text="data?.player_b?.elo"></b></div>
            </div>
        </a>
    </div>

    <div class="empty" x-show="loading" x-cloak>Loading the rivalry…</div>
    <div class="empty" x-show="error" x-cloak x-text="error"></div>
    <template x-if="data && data.record.games_total === 0">
        <div class="empty">They haven't played each other yet.</div>
    </template>

    <template x-if="data && data.record.games_total > 0">
    <div>
        <div class="facts">
            <div class="fact">
                <div class="fact-v" :class="lastGame().winner === 'a' ? 'ca' : 'cb'" x-text="lastGame().score_a + '–' + lastGame().score_b"></div>
                <div class="fact-l">Last meeting</div>
                <div class="fact-s" x-text="nameOf(lastGame().winner) + ' won · ' + dayLabel(lastGame().played_at)"></div>
            </div>
            <div class="fact">
                <div class="fact-v" :class="currentRun().side === 'a' ? 'ca' : 'cb'" x-text="currentRun().count"></div>
                <div class="fact-l" x-text="currentRun().count === 1 ? 'Won the last one' : 'Won in a row'"></div>
                <div class="fact-s" x-text="nameOf(currentRun().side)"></div>
            </div>
            <div class="fact">
                <div class="fact-v"><span class="ca" x-text="recentWins(20).a"></span><span class="faint">–</span><span class="cb" x-text="recentWins(20).b"></span></div>
                <div class="fact-l" x-text="'Last ' + Math.min(20, history().length)"></div>
                <div class="fact-s" x-text="recentNote()"></div>
            </div>
            <div class="fact">
                <template x-if="nextOdds() !== null">
                    <div>
                        <div class="fact-v" :class="nextOdds() >= 0.5 ? 'ca' : 'cb'" x-text="Math.round(Math.max(nextOdds(), 1 - nextOdds()) * 100) + '%'"></div>
                        <div class="fact-l">Next game</div>
                        <div class="fact-s" x-text="nameOf(nextOdds() >= 0.5 ? 'a' : 'b') + ' favoured by ELO'"></div>
                    </div>
                </template>
                <template x-if="nextOdds() === null">
                    <div>
                        <div class="fact-v faint">—</div>
                        <div class="fact-l">Next game</div>
                        <div class="fact-s">No ELO this season yet</div>
                    </div>
                </template>
            </div>
        </div>

        {{-- ===== The rivalry over time ===== --}}
        <section class="sec">
            <div class="sec-head">
                <h2 class="sec-title">The rivalry</h2>
                <span class="sec-sub" x-text="'Share of wins over the last ' + ROLL + ' games, game by game'"></span>
            </div>
            <div class="chart" x-ref="chart" @mousemove="hover($event)" @mouseleave="hoverIndex = null" @click="openHovered()"
                 :style="hoverIndex !== null && 'cursor:pointer'">
                <div x-html="rivalrySvg()"></div>
                <template x-if="hoverIndex !== null">
                    <div>
                        <div class="guide" :style="`left:${chartX(hoverIndex)}px;height:${CHART_H + BARCODE_GAP + BARCODE_H}px`"></div>
                        <div class="tip" :style="tipStyle()">
                            <div><span class="faint" x-text="'Game ' + (hoverIndex + 1) + ' · ' + dayLabel(history()[hoverIndex].played_at)"></span></div>
                            <div><b :class="history()[hoverIndex].winner === 'a' ? 'ca' : 'cb'" x-text="history()[hoverIndex].score_a + '–' + history()[hoverIndex].score_b"></b> <span x-text="nameOf(history()[hoverIndex].winner) + ' won'"></span></div>
                            <div class="faint" x-text="rollingLabel(hoverIndex)"></div>
                        </div>
                    </div>
                </template>
            </div>
            <div class="legend">
                <span><i style="background:var(--a)"></i>{{ $playerA->name }} won</span>
                <span><i style="background:var(--b)"></i>{{ $playerB->name }} won</span>
                <span>Above the middle line: {{ $playerA->name }} winning more of the last <span x-text="ROLL"></span></span>
            </div>
        </section>

        {{-- ===== Edges ===== --}}
        <template x-if="lanes.length > 0">
            <section class="sec two">
                <div>
                    <div class="sec-head">
                        <h2 class="sec-title">Edges</h2>
                        <span class="sec-sub" x-text="'Point by point, their last ' + firstPageCount + ' charted games'"></span>
                    </div>
                    <template x-for="edge in edges()" :key="edge.label">
                        <div class="edge" :class="edge.lead ? 'lead-' + edge.lead : ''">
                            <span class="edge-v is-a" x-text="edge.aText"></span>
                            <div class="edge-track is-a"><i :style="`width:${edge.aShare * 100}%;background:var(--a);opacity:${edge.lead === 'a' ? 1 : 0.45}`"></i></div>
                            <div class="edge-l"><span x-text="edge.label" style="display:inline;font-size:inherit;font-weight:inherit;color:inherit"></span><span x-text="edge.note"></span></div>
                            <div class="edge-track"><i :style="`width:${edge.bShare * 100}%;background:var(--b);opacity:${edge.lead === 'b' ? 1 : 0.45}`"></i></div>
                            <span class="edge-v is-b" x-text="edge.bText"></span>
                        </div>
                    </template>
                </div>
                <div>
                    <div class="sec-head">
                        <h2 class="sec-title">Scorelines</h2>
                        <span class="sec-sub">How their games end</span>
                    </div>
                    <div class="scores">
                        <template x-for="line in scorelines()" :key="line.score">
                            <div class="score-row">
                                <b x-text="line.score"></b>
                                <div class="score-bar">
                                    <i :style="`flex:${line.a};background:var(--a)`" x-show="line.a" :title="'{{ addslashes($playerA->name) }} ' + line.a"></i>
                                    <i :style="`flex:${line.b};background:var(--b)`" x-show="line.b" :title="'{{ addslashes($playerB->name) }} ' + line.b"></i>
                                    <i :style="`flex:${scorelineMax() - line.a - line.b};background:transparent`"></i>
                                </div>
                                <span class="mono faint" x-text="line.a + line.b + '×'"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </section>
        </template>

        {{-- ===== Every meeting ===== --}}
        <section class="sec">
            <div class="sec-head">
                <h2 class="sec-title">Every meeting</h2>
                <span class="sec-sub">Newest first · the line follows who led, point by point</span>
            </div>
            <template x-if="lanes.length === 0">
                <p class="empty">None of their games were scored point by point.</p>
            </template>
            <template x-if="lanes.length > 0">
                <div class="games">
                    <div class="game game-head">
                        <span>Date</span><span>Score</span><span>Who led</span><span class="game-dur" style="text-align:right">Length</span><span class="game-elo" style="text-align:right" x-text="'ELO ' + data.player_a.name.split(' ')[0]"></span><span></span>
                    </div>
                    <template x-for="(lane, index) in lanes" :key="lane.match_id">
                        <a class="game" :href="'/games/ping-pong/matches/' + lane.match_id">
                            <span class="game-date" x-text="rowDate(index)"></span>
                            <span class="game-score">
                                <span :class="lane.winner === 'a' ? 'ca' : 'lose'" x-text="lane.score_a"></span><span class="dash">–</span><span :class="lane.winner === 'b' ? 'cb' : 'lose'" x-text="lane.score_b"></span>
                            </span>
                            <span class="game-flow" x-html="flowSvg(lane)"></span>
                            <span class="game-n game-dur" x-text="duration(lane.duration_seconds)"></span>
                            <span class="game-n game-elo" :class="lane.elo_delta_a > 0 ? 'ca' : ''" x-text="lane.elo_delta_a === null ? '—' : (lane.elo_delta_a > 0 ? '+' : '') + lane.elo_delta_a"></span>
                            <span class="game-go">→</span>
                        </a>
                    </template>
                </div>
            </template>
            <button type="button" class="more" x-show="hasOlder()" @click="loadOlder()" :disabled="loadingMore"
                    x-text="loadingMore ? 'Loading…' : 'Older games'"></button>
            <p class="note" x-show="data.record.games_total > data.games_with_points"
               x-text="(data.record.games_total - data.games_with_points) + ' older games were logged as a final score only: they count in the record and the rivalry, not here.'"></p>
        </section>
    </div>
    </template>
</div>

<script>
function matchupPage(playerAId, playerBId) {
    return {
        ROLL: 20,
        CHART_H: 220,
        BARCODE_H: 22,
        BARCODE_GAP: 14,
        PAD_L: 44,
        data: null,
        lanes: [],
        firstPageCount: 0,
        loading: true,
        loadingMore: false,
        error: null,
        offset: 0,
        limit: 30,
        width: 900,
        hoverIndex: null,

        async load() {
            try {
                const res = await fetch(`/games/ping-pong/api/matchup/${playerAId}/${playerBId}?limit=${this.limit}&offset=0`);
                if (!res.ok) throw new Error('Could not load this rivalry.');
                this.data = await res.json();
                this.lanes = [...this.data.lanes].reverse();
                this.firstPageCount = this.lanes.length;
            } catch (e) {
                this.error = e.message;
            }
            this.loading = false;
            this.$nextTick(() => this.measure());
            window.addEventListener('resize', () => this.measure());
        },

        async loadOlder() {
            if (this.loadingMore || !this.hasOlder()) return;
            this.loadingMore = true;
            try {
                const next = this.offset + this.limit;
                const res = await fetch(`/games/ping-pong/api/matchup/${playerAId}/${playerBId}?limit=${this.limit}&offset=${next}`);
                if (res.ok) {
                    const page = await res.json();
                    this.offset = next;
                    this.lanes = [...this.lanes, ...[...page.lanes].reverse()];
                }
            } finally {
                this.loadingMore = false;
            }
        },

        hasOlder() {
            return !!this.data && this.offset + this.limit < this.data.window.total;
        },

        measure() {
            const el = this.$refs.chart;
            if (el && el.clientWidth) this.width = el.clientWidth;
        },

        history() {
            return this.data?.history ?? [];
        },

        nameOf(side) {
            return side === 'a' ? this.data.player_a.name : this.data.player_b.name;
        },

        dayLabel(iso) {
            if (!iso) return '—';
            const date = new Date(iso);
            const sameYear = date.getFullYear() === new Date().getFullYear();
            return date.toLocaleDateString(undefined, sameYear ? { month: 'short', day: 'numeric' } : { month: 'short', day: 'numeric', year: 'numeric' });
        },

        firstDate() {
            const first = this.history()[0]?.played_at;
            return first ? new Date(first).toLocaleDateString(undefined, { month: 'short', year: 'numeric' }) : null;
        },

        duration(seconds) {
            if (seconds === null || seconds === undefined) return '—';
            return Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
        },

        lastGame() {
            const h = this.history();
            return h[h.length - 1];
        },

        /** Who won the latest games in a row, and how many. */
        currentRun() {
            const h = this.history();
            const side = h[h.length - 1].winner;
            let count = 0;
            for (let i = h.length - 1; i >= 0 && h[i].winner === side; i--) count++;
            return { side, count };
        },

        recentWins(n) {
            const last = this.history().slice(-n);
            const a = last.filter(g => g.winner === 'a').length;
            return { a, b: last.length - a };
        },

        /** The last 20 against the whole record: who has the hand lately. */
        recentNote() {
            const h = this.history();
            if (h.length < 10) return 'Too few games to tell';
            const recent = this.recentWins(20);
            const recentShare = recent.a / (recent.a + recent.b);
            const allShare = this.data.record.a_wins / this.data.record.games_total;
            const diff = recentShare - allShare;
            if (Math.abs(diff) < 0.08) return 'In line with the record';
            return this.nameOf(diff > 0 ? 'a' : 'b') + ' better than usual';
        },

        /** A's chance to win the next game from this season's ELOs, or null. */
        nextOdds() {
            const a = this.data?.player_a?.elo;
            const b = this.data?.player_b?.elo;
            if (!a || !b) return null;
            return 1 / (1 + Math.pow(10, (b - a) / 400));
        },

        /** A's share of the last ROLL games at each game (fewer at the start). */
        rolling() {
            const h = this.history();
            let wins = 0;
            return h.map((g, i) => {
                if (g.winner === 'a') wins++;
                if (i >= this.ROLL && h[i - this.ROLL].winner === 'a') wins--;
                return wins / Math.min(i + 1, this.ROLL);
            });
        },

        lineStart() {
            return this.history().length >= this.ROLL * 2 ? this.ROLL - 1 : 0;
        },

        /** The date on a meeting's row, only where the day changes (they play several a day). */
        rowDate(index) {
            const day = (lane) => lane?.played_at ? new Date(lane.played_at).toDateString() : null;
            return index > 0 && day(this.lanes[index]) === day(this.lanes[index - 1]) ? '' : this.dayLabel(this.lanes[index].played_at);
        },

        rollingLabel(i) {
            const n = Math.min(i + 1, this.ROLL);
            const share = this.rolling()[i];
            const a = Math.round(share * n);
            return `Last ${n}: ${this.data.player_a.name} ${a}–${n - a}`;
        },

        plotWidth() {
            return Math.max(100, this.width - this.PAD_L);
        },

        chartX(i) {
            const n = this.history().length;
            return this.PAD_L + (n === 1 ? this.plotWidth() / 2 : (i / (n - 1)) * this.plotWidth());
        },

        rivalrySvg() {
            const h = this.history();
            if (!h.length) return '';
            const W = this.width;
            const H = this.CHART_H;
            const total = H + this.BARCODE_GAP + this.BARCODE_H + 26;
            const y = (share) => 8 + (1 - share) * (H - 16);
            const mid = y(0.5);
            const roll = this.rolling();
            // A long rivalry starts its line once a full window is in: the first few games alone swing 0–100%.
            const from = this.lineStart();
            const pts = roll.slice(from).map((s, i) => `${this.chartX(i + from).toFixed(1)},${y(s).toFixed(1)}`);
            const area = `M${this.chartX(from).toFixed(1)},${mid} L${pts.join(' L')} L${this.chartX(h.length - 1).toFixed(1)},${mid} Z`;
            const out = [`<svg width="${W}" height="${total}" role="img" aria-label="Share of wins over time">`,
                `<defs><clipPath id="muTop"><rect x="0" y="0" width="${W}" height="${mid}"/></clipPath><clipPath id="muBot"><rect x="0" y="${mid}" width="${W}" height="${H}"/></clipPath></defs>`];

            for (const share of [1, 0.75, 0.25, 0]) {
                out.push(`<line x1="${this.PAD_L}" x2="${W}" y1="${y(share)}" y2="${y(share)}" stroke="rgba(245,236,214,0.07)"/>`);
                out.push(`<text x="${this.PAD_L - 8}" y="${y(share) + 4}" text-anchor="end" font-size="12" fill="rgba(245,236,214,0.4)" font-family="JetBrains Mono, monospace">${Math.round(share * 100)}%</text>`);
            }
            out.push(`<path d="${area}" fill="rgba(255,90,74,0.22)" clip-path="url(#muTop)"/>`);
            out.push(`<path d="${area}" fill="rgba(62,200,255,0.2)" clip-path="url(#muBot)"/>`);
            out.push(`<line x1="${this.PAD_L}" x2="${W}" y1="${mid}" y2="${mid}" stroke="rgba(245,236,214,0.4)" stroke-dasharray="4 4"/>`);
            out.push(`<text x="${this.PAD_L - 8}" y="${mid + 4}" text-anchor="end" font-size="12" fill="rgba(245,236,214,0.6)" font-family="JetBrains Mono, monospace">even</text>`);
            out.push(`<polyline points="${pts.join(' ')}" fill="none" stroke="#f5ecd6" stroke-width="2" stroke-linejoin="round"/>`);
            const end = roll[roll.length - 1];
            out.push(`<circle cx="${this.chartX(h.length - 1)}" cy="${y(end)}" r="4.5" fill="${end >= 0.5 ? '#ff5a4a' : '#3ec8ff'}" stroke="#06081b" stroke-width="2"/>`);

            // Every game as a tick, in the winner's colour
            const top = H + this.BARCODE_GAP;
            const tick = Math.max(1, Math.min(8, this.plotWidth() / h.length - 1));
            h.forEach((g, i) => {
                out.push(`<rect x="${(this.chartX(i) - tick / 2).toFixed(1)}" y="${top}" width="${tick.toFixed(1)}" height="${this.BARCODE_H}" fill="${g.winner === 'a' ? '#ff5a4a' : '#3ec8ff'}"/>`);
            });

            // Month labels under the ticks, never closer than 70 px
            let lastLabelX = -Infinity;
            let lastMonth = null;
            h.forEach((g, i) => {
                if (!g.played_at) return;
                const d = new Date(g.played_at);
                const key = d.getFullYear() * 12 + d.getMonth();
                if (key === lastMonth) return;
                lastMonth = key;
                const x = this.chartX(i);
                if (x - lastLabelX < 70) return;
                lastLabelX = x;
                const label = d.toLocaleDateString(undefined, d.getMonth() === 0 || i === 0 ? { month: 'short', year: '2-digit' } : { month: 'short' });
                out.push(`<text x="${x}" y="${top + this.BARCODE_H + 18}" font-size="12" fill="rgba(245,236,214,0.45)">${label}</text>`);
            });
            out.push('</svg>');
            return out.join('');
        },

        hover(event) {
            const h = this.history();
            if (!h.length) return;
            const rect = this.$refs.chart.getBoundingClientRect();
            const x = event.clientX - rect.left;
            if (x < this.PAD_L - 6) {
                this.hoverIndex = null;
                return;
            }
            const n = h.length;
            const i = n === 1 ? 0 : Math.round(((x - this.PAD_L) / this.plotWidth()) * (n - 1));
            this.hoverIndex = Math.max(0, Math.min(n - 1, i));
        },

        tipStyle() {
            const x = this.chartX(this.hoverIndex);
            const flip = x > this.width - 240;
            return `top:8px;${flip ? 'right:' + (this.width - x + 12) : 'left:' + (x + 12)}px`;
        },

        openHovered() {
            if (this.hoverIndex === null) return;
            window.location.href = '/games/ping-pong/matches/' + this.history()[this.hoverIndex].match_id;
        },

        /** Side-by-side comparisons over the charted window. */
        edges() {
            const s = this.data.summary;
            const out = [];
            const row = (label, note, a, b, aText, bText) => {
                const max = Math.max(a, b) || 1;
                out.push({ label, note, aShare: a / max, bShare: b / max, aText, bText, lead: a === b ? null : (a > b ? 'a' : 'b') });
            };
            const pts = s.points_won_a + s.points_won_b;
            if (pts) row('Points won', pts + ' points', s.points_won_a, s.points_won_b, Math.round(s.points_won_a / pts * 100) + '%', Math.round(s.points_won_b / pts * 100) + '%');
            if (s.serve_hold_a !== null && s.serve_hold_b !== null) row('Serve held', 'points won on own serve', s.serve_hold_a, s.serve_hold_b, Math.round(s.serve_hold_a * 100) + '%', Math.round(s.serve_hold_b * 100) + '%');
            if (s.deuce_games) row('Deuce games', s.deuce_games + ' past 10–10', s.deuce_wins_a, s.deuce_games - s.deuce_wins_a, String(s.deuce_wins_a), String(s.deuce_games - s.deuce_wins_a));
            const runs = this.bestRuns();
            row('Longest run', 'points in a row', runs.a, runs.b, String(runs.a), String(runs.b));
            const comebacks = this.bestComebacks();
            row('Biggest comeback', 'points down, still won', comebacks.a, comebacks.b, comebacks.a ? '−' + comebacks.a : '—', comebacks.b ? '−' + comebacks.b : '—');
            return out;
        },

        /** Each side's longest run of points in the first page of charted games. */
        bestRuns() {
            const best = { a: 0, b: 0 };
            this.lanes.slice(0, this.firstPageCount).forEach(lane => {
                let side = null;
                let n = 0;
                lane.dots.forEach(d => {
                    n = d.scorer === side ? n + 1 : 1;
                    side = d.scorer;
                    best[side] = Math.max(best[side], n);
                });
            });
            return best;
        },

        bestComebacks() {
            const best = { a: 0, b: 0 };
            this.lanes.slice(0, this.firstPageCount).forEach(lane => {
                const deficit = Math.max(0, ...lane.dots.map(d => lane.winner === 'a' ? -d.margin : d.margin));
                best[lane.winner] = Math.max(best[lane.winner], deficit);
            });
            return best;
        },

        /** The most common final scores (winner's score first), split by who won them. */
        scorelines() {
            const map = {};
            this.history().forEach(g => {
                const hi = Math.max(g.score_a, g.score_b);
                const lo = Math.min(g.score_a, g.score_b);
                const key = hi + '–' + lo;
                map[key] = map[key] || { score: key, a: 0, b: 0, lo };
                map[key][g.winner]++;
            });
            return Object.values(map).sort((x, y) => (y.a + y.b) - (x.a + x.b) || y.lo - x.lo).slice(0, 7);
        },

        scorelineMax() {
            return Math.max(...this.scorelines().map(l => l.a + l.b));
        },

        /** A game's lead, point by point: above the line A ahead (red), below B (cyan). */
        flowSvg(lane) {
            const dots = lane.dots;
            if (!dots.length) return '';
            const W = 300;
            const H = 38;
            const mid = H / 2;
            const scale = (mid - 3) / Math.max(4, ...dots.map(d => Math.abs(d.margin)));
            const x = (i) => (dots.length === 1 ? W / 2 : 2 + (i / dots.length) * (W - 4));
            const pts = [`${x(0).toFixed(1)},${mid}`, ...dots.map((d, i) => `${x(i + 1).toFixed(1)},${(mid - d.margin * scale).toFixed(1)}`)];
            const area = `M${pts.join(' L')} L${x(dots.length).toFixed(1)},${mid} Z`;
            const id = 'muf' + lane.match_id;
            return `<svg viewBox="0 0 ${W} ${H}" preserveAspectRatio="none" aria-hidden="true">`
                + `<defs><clipPath id="${id}t"><rect x="0" y="0" width="${W}" height="${mid}"/></clipPath><clipPath id="${id}b"><rect x="0" y="${mid}" width="${W}" height="${mid}"/></clipPath></defs>`
                + `<line x1="0" x2="${W}" y1="${mid}" y2="${mid}" stroke="rgba(245,236,214,0.15)" vector-effect="non-scaling-stroke"/>`
                + `<path d="${area}" fill="rgba(255,90,74,0.55)" clip-path="url(#${id}t)"/>`
                + `<path d="${area}" fill="rgba(62,200,255,0.5)" clip-path="url(#${id}b)"/>`
                + `</svg>`;
        },
    };
}
</script>
</div>
@endsection
