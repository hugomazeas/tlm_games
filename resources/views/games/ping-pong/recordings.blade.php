@extends('layouts.app')

@section('title', 'Recordings - Ping Pong')
@section('main-class', 'px-4 py-4')

@section('content')
@include('games.ping-pong.partials.chrome', ['pageTitle' => 'Recordings'])

<div class="pph-stage relative rounded-3xl p-4 md:p-7 overflow-x-hidden" x-data="recordingsPage()" x-init="init()">
<style>
    .rc { position: relative; color: #f5ecd6; --a: #ff5a4a; --b: #3ec8ff; }
    .rc [x-cloak] { display: none !important; }
    .rc a { color: inherit; text-decoration: none; }
    .rc .mono { font-family: 'JetBrains Mono', monospace; font-variant-numeric: tabular-nums; }
    .rc .faint { color: rgba(245, 236, 214, 0.5); }

    /* Header */
    .rc .top { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 20px 40px; }
    .rc .title { font-family: 'Anton', sans-serif; font-size: clamp(56px, 8vw, 120px); line-height: 0.88; text-transform: uppercase; }
    .rc .title span { color: #ff5a4a; }
    .rc .nums { display: flex; gap: 0; border-top: 1px solid rgba(245, 236, 214, 0.14); }
    .rc .num { padding: 14px 22px 0 0; }
    .rc .num + .num { padding-left: 22px; border-left: 1px solid rgba(245, 236, 214, 0.1); }
    .rc .num-v { font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: clamp(26px, 2.8vw, 40px); line-height: 1; }
    .rc .num-l { margin-top: 8px; font-size: 14px; color: rgba(245, 236, 214, 0.55); }
    .rc .live { display: flex; align-items: center; gap: 14px; margin-top: 26px; padding: 14px 18px; border-radius: 14px; border: 1px solid rgba(255, 90, 74, 0.45); background: rgba(255, 90, 74, 0.08); font-size: 16px; font-weight: 600; }
    .rc .live:hover { background: rgba(255, 90, 74, 0.15); }
    .rc .live-dot { width: 10px; height: 10px; border-radius: 50%; background: #ff5a4a; box-shadow: 0 0 0 0 rgba(255, 90, 74, 0.6); animation: rcPulse 1.6s infinite; flex: none; }
    .rc .live b { margin-left: auto; color: #ff5a4a; white-space: nowrap; }
    @keyframes rcPulse { 70% { box-shadow: 0 0 0 10px rgba(255, 90, 74, 0); } 100% { box-shadow: 0 0 0 0 rgba(255, 90, 74, 0); } }

    /* Filter */
    .rc .filter { margin-top: 40px; }
    .rc .filter-k { font-size: 13px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: rgba(245, 236, 214, 0.5); margin-bottom: 10px; }
    .rc .chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .rc .chip { display: inline-flex; align-items: center; gap: 8px; padding: 5px 12px 5px 5px; border-radius: 999px; border: 1px solid rgba(245, 236, 214, 0.15); font-size: 14px; font-weight: 600; color: rgba(245, 236, 214, 0.85); cursor: pointer; transition: border-color 0.12s, background 0.12s; }
    .rc .chip:hover { border-color: rgba(245, 236, 214, 0.4); }
    .rc .chip b { font-family: 'JetBrains Mono', monospace; font-weight: 500; font-size: 12px; color: rgba(245, 236, 214, 0.45); }
    .rc .chip.on-a { border-color: var(--a); background: rgba(255, 90, 74, 0.14); color: #f5ecd6; }
    .rc .chip.on-b { border-color: var(--b); background: rgba(62, 200, 255, 0.14); color: #f5ecd6; }
    .rc .chip-more { padding: 6px 14px; color: rgba(245, 236, 214, 0.6); }
    .rc .focus { display: flex; flex-wrap: wrap; align-items: baseline; gap: 6px 18px; margin-top: 22px; }
    .rc .focus-t { font-family: 'Anton', sans-serif; font-size: 34px; line-height: 1; text-transform: uppercase; }
    .rc .focus-s { font-size: 15px; color: rgba(245, 236, 214, 0.6); }
    .rc .focus-s b { font-family: 'JetBrains Mono', monospace; color: #f5ecd6; }
    .rc .clear { font-size: 14px; font-weight: 600; color: rgba(245, 236, 214, 0.6); text-decoration: underline; text-underline-offset: 3px; cursor: pointer; }

    /* Tape grid */
    .rc .day { margin-top: 40px; }
    .rc .day-h { display: flex; align-items: baseline; gap: 12px; padding-bottom: 10px; margin-bottom: 16px; border-bottom: 1px solid rgba(245, 236, 214, 0.14); }
    .rc .day-t { font-family: 'Anton', sans-serif; font-size: 26px; text-transform: uppercase; line-height: 1; }
    .rc .day-n { font-size: 14px; color: rgba(245, 236, 214, 0.5); }
    .rc .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 22px 18px; }
    .rc .tape { position: relative; min-width: 0; }
    .rc .thumb { position: relative; display: block; aspect-ratio: 2 / 1; border-radius: 12px; overflow: hidden; background: #03040e; border: 1px solid rgba(245, 236, 214, 0.1); }
    .rc .thumb { transition: border-color 0.15s, transform 0.15s; }
    .rc .thumb:hover { border-color: rgba(245, 236, 214, 0.45); transform: translateY(-2px); }
    .rc .half { position: absolute; top: 0; bottom: 0; width: 50%; }
    .rc .half.is-a { left: 0; background: linear-gradient(135deg, rgba(255, 90, 74, 0.2), rgba(255, 90, 74, 0.03)); }
    .rc .half.is-b { right: 0; background: linear-gradient(225deg, rgba(62, 200, 255, 0.2), rgba(62, 200, 255, 0.03)); }
    .rc .won-a .half.is-a { background: linear-gradient(135deg, rgba(255, 90, 74, 0.42), rgba(255, 90, 74, 0.08)); }
    .rc .won-b .half.is-b { background: linear-gradient(225deg, rgba(62, 200, 255, 0.4), rgba(62, 200, 255, 0.08)); }
    .rc .thumb-score { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-family: 'Anton', sans-serif; font-size: clamp(54px, 5vw, 72px); line-height: 1; pointer-events: none; }
    .rc .thumb-score .ca { color: var(--a); }
    .rc .thumb-score .cb { color: var(--b); }
    .rc .thumb-score .lose { color: rgba(245, 236, 214, 0.55); }
    .rc .thumb-score .dash { color: rgba(245, 236, 214, 0.25); padding: 0 6px; }
    .rc .play { position: absolute; top: 10px; right: 10px; width: 30px; height: 30px; border-radius: 50%; background: rgba(245, 236, 214, 0.92); color: #06081b; font-size: 11px; display: flex; align-items: center; justify-content: center; padding-left: 2px; opacity: 0; transition: opacity 0.15s; }
    .rc .thumb:hover .play { opacity: 1; }
    .rc .badge { position: absolute; bottom: 8px; padding: 2px 7px; border-radius: 6px; background: rgba(3, 4, 14, 0.82); font-family: 'JetBrains Mono', monospace; font-size: 12px; font-weight: 700; }
    .rc .badge.dur { right: 8px; }
    .rc .badge.cams { left: 8px; color: #ffd166; }
    .rc .tape-row { display: flex; align-items: center; gap: 10px; margin-top: 10px; }
    .rc .tape-names { min-width: 0; font-size: 15px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .rc .tape-names .vs { color: rgba(245, 236, 214, 0.35); font-weight: 400; padding: 0 4px; }
    .rc .tape-meta { margin-top: 3px; font-size: 13px; color: rgba(245, 236, 214, 0.45); display: flex; gap: 10px; }
    .rc .tape-menu { margin-left: auto; flex: none; width: 28px; height: 28px; border-radius: 8px; color: rgba(245, 236, 214, 0.4); font-size: 18px; line-height: 1; }
    .rc .tape-menu:hover { background: rgba(245, 236, 214, 0.08); color: #f5ecd6; }
    .rc .confirm { position: absolute; inset: 0 0 auto 0; aspect-ratio: 2 / 1; border-radius: 12px; background: rgba(3, 4, 14, 0.92); border: 1px solid rgba(255, 90, 74, 0.5); display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; padding: 14px; text-align: center; font-size: 15px; z-index: 2; }
    .rc .confirm div { display: flex; gap: 8px; }
    .rc .btn { padding: 7px 16px; border-radius: 999px; font-size: 14px; font-weight: 700; }
    .rc .btn-del { background: #ff5a4a; color: #06081b; }
    .rc .btn-keep { border: 1px solid rgba(245, 236, 214, 0.25); color: #f5ecd6; }
    .rc .more { display: block; margin: 36px auto 0; padding: 11px 26px; border-radius: 999px; border: 1px solid rgba(245, 236, 214, 0.25); font-size: 15px; font-weight: 700; color: #f5ecd6; }
    .rc .more:hover { border-color: rgba(245, 236, 214, 0.6); }
    .rc .empty { padding: 70px 0; text-align: center; }
    .rc .empty-t { font-family: 'Anton', sans-serif; font-size: 34px; text-transform: uppercase; }
    .rc .empty-s { margin-top: 8px; font-size: 15px; color: rgba(245, 236, 214, 0.55); }

    @media (max-width: 767px) {
        .rc .nums { width: 100%; }
        .rc .num { flex: 1; padding-right: 10px; }
        .rc .num + .num { padding-left: 12px; }
        .rc .num-v { font-size: 22px; white-space: nowrap; }
        .rc .chips { flex-wrap: nowrap; overflow-x: auto; margin: 0 -16px; padding: 0 16px 4px; scrollbar-width: none; }
        .rc .chip { flex: none; }
        .rc .grid { grid-template-columns: 1fr; }
        .rc .focus-t { font-size: 28px; }
    }
</style>

<div class="rc">
    <div class="top">
        <h2 class="title">The<br><span>tape</span> room</h2>
        <div class="nums" x-show="!loading" x-cloak>
            <div class="num"><div class="num-v" x-text="recordings.length.toLocaleString()"></div><div class="num-l">Games on tape</div></div>
            <div class="num"><div class="num-v" x-text="Math.round(totalSeconds() / 3600) + 'h'"></div><div class="num-l">Of ping pong</div></div>
            <div class="num"><div class="num-v" x-text="(totalBytes() / 1e9).toFixed(1) + ' GB'"></div><div class="num-l">On disk</div></div>
        </div>
    </div>

    <template x-if="live">
        <a class="live" href="/games/ping-pong/watch">
            <span class="live-dot"></span>
            <span>A game is being recorded right now</span>
            <b>Watch live →</b>
        </a>
    </template>

    <div class="empty" x-show="loading">
        <div class="empty-s">Loading the tapes…</div>
    </div>

    <template x-if="!loading && recordings.length === 0">
        <div class="empty">
            <div class="empty-t">No tapes yet</div>
            <div class="empty-s">Games show up here once the table's camera records them.</div>
        </div>
    </template>

    <template x-if="!loading && recordings.length > 0">
    <div>
        <div class="filter">
            <div class="filter-k" x-text="['Find a player', 'Add a second player for their games together', 'Their games together'][picked.length]"></div>
            <div class="chips">
                <template x-for="p in shownPlayers()" :key="p.id">
                    <button type="button" class="chip" :class="pickedClass(p.id)" @click="toggle(p.id)">
                        <x-player-avatar-js name="p.name" url="avatarOf(p.id)" size="md" />
                        <span x-text="p.name"></span><b x-text="p.games"></b>
                    </button>
                </template>
                <button type="button" class="chip chip-more" x-show="!showAllPlayers && players().length > PLAYER_CHIPS" @click="showAllPlayers = true"
                        x-text="'+ ' + (players().length - PLAYER_CHIPS) + ' more'"></button>
            </div>

            <template x-if="picked.length">
                <div class="focus">
                    <span class="focus-t" x-html="focusTitle()"></span>
                    <span class="focus-s" x-html="focusLine()"></span>
                    <button type="button" class="clear" @click="picked = []; limit = PAGE">Everyone</button>
                </div>
            </template>
        </div>

        <template x-for="group in groups()" :key="group.key">
            <section class="day">
                <div class="day-h">
                    <span class="day-t" x-text="group.label"></span>
                    <span class="day-n" x-text="group.items.length + (group.items.length === 1 ? ' game' : ' games')"></span>
                </div>
                <div class="grid">
                    <template x-for="rec in group.items" :key="rec.id">
                        <article class="tape">
                            <a class="thumb" :class="leftWon(rec) ? 'won-a' : 'won-b'" :href="'/games/ping-pong/matches/' + rec.match_id"
                               :aria-label="'Watch ' + rec.player_left + ' vs ' + rec.player_right + ', ' + rec.player_left_score + '–' + rec.player_right_score">
                                <span class="half is-a"></span><span class="half is-b"></span>
                                <span class="thumb-score">
                                    <span :class="leftWon(rec) ? 'ca' : 'lose'" x-text="rec.player_left_score"></span><span class="dash">–</span><span :class="leftWon(rec) ? 'lose' : 'cb'" x-text="rec.player_right_score"></span>
                                </span>
                                <span class="play" aria-hidden="true">▶</span>
                                <span class="badge cams" x-show="rec.wide_video_url">2 cams</span>
                                <span class="badge dur" x-show="rec.duration_seconds" x-text="clock(rec.duration_seconds)"></span>
                            </a>
                            <div class="tape-row">
                                <div class="min-w-0">
                                    <div class="tape-names"><span x-text="rec.player_left || '?'"></span><span class="vs">vs</span><span x-text="rec.player_right || '?'"></span></div>
                                    <div class="tape-meta"><span x-text="timeOf(rec.created_at)"></span><span x-show="rec.file_size" x-text="(rec.file_size / 1048576).toFixed(0) + ' MB'"></span></div>
                                </div>
                                <button type="button" class="tape-menu" title="Delete this recording" aria-label="Delete this recording" @click="confirmId = rec.id">×</button>
                            </div>
                            <template x-if="confirmId === rec.id">
                                <div class="confirm">
                                    <span>Delete this recording for good?<br><span class="faint">The game and its score stay.</span></span>
                                    <div>
                                        <button type="button" class="btn btn-del" @click="deleteRecording(rec.id)">Delete</button>
                                        <button type="button" class="btn btn-keep" @click="confirmId = null">Keep</button>
                                    </div>
                                </div>
                            </template>
                        </article>
                    </template>
                </div>
            </section>
        </template>

        <template x-if="filtered().length === 0">
            <div class="empty"><div class="empty-t">No tapes together</div><div class="empty-s">None of their games were recorded.</div></div>
        </template>

        <button type="button" class="more" x-show="filtered().length > limit" @click="limit += PAGE"
                x-text="'Show more · ' + (filtered().length - limit).toLocaleString() + ' left'"></button>
    </div>
    </template>
</div>

<script>
function recordingsPage() {
    return {
        PAGE: 36,
        PLAYER_CHIPS: 12,
        recordings: [],
        loading: true,
        live: false,
        picked: [],
        limit: 36,
        showAllPlayers: false,
        confirmId: null,
        avatars: {},
        csrf: document.querySelector('meta[name="csrf-token"]')?.content,

        async init() {
            const [recordings, live, players] = await Promise.all([
                fetch('/games/ping-pong/api/recordings').then(r => r.ok ? r.json() : []).catch(() => []),
                fetch('/games/ping-pong/api/recordings/live').then(r => r.ok ? r.json() : null).catch(() => null),
                fetch('/games/ping-pong/api/players').then(r => r.ok ? r.json() : []).catch(() => []),
            ]);
            this.recordings = recordings;
            this.live = !!live?.active;
            this.avatars = Object.fromEntries(players.map(p => [p.id, p.avatar_url]));
            const wanted = new URLSearchParams(location.search).getAll('player').map(Number).filter(Boolean);
            this.picked = wanted.slice(0, 2);
            this.loading = false;
        },

        avatarOf(id) {
            return this.avatars[id] ?? null;
        },

        totalSeconds() {
            return this.recordings.reduce((sum, r) => sum + (r.duration_seconds || 0), 0);
        },

        totalBytes() {
            return this.recordings.reduce((sum, r) => sum + (r.file_size || 0), 0);
        },

        /** Everyone on tape, most recorded first. */
        players() {
            const counts = {};
            this.recordings.forEach(r => {
                [[r.player_left_id, r.player_left], [r.player_right_id, r.player_right]].forEach(([id, name]) => {
                    if (!id) return;
                    counts[id] = counts[id] || { id, name, games: 0 };
                    counts[id].games++;
                });
            });
            return Object.values(counts).sort((a, b) => b.games - a.games);
        },

        shownPlayers() {
            const all = this.players();
            if (this.showAllPlayers) return all;
            const top = all.slice(0, this.PLAYER_CHIPS);
            // A picked player always keeps their chip.
            all.filter(p => this.picked.includes(p.id) && !top.includes(p)).forEach(p => top.push(p));
            return top;
        },

        toggle(id) {
            if (this.picked.includes(id)) {
                this.picked = this.picked.filter(p => p !== id);
            } else {
                this.picked = this.picked.length >= 2 ? [this.picked[0], id] : [...this.picked, id];
            }
            this.limit = this.PAGE;
            const url = new URL(location.href);
            url.searchParams.delete('player');
            this.picked.forEach(p => url.searchParams.append('player', p));
            history.replaceState(null, '', url);
        },

        pickedClass(id) {
            const at = this.picked.indexOf(id);
            return at === 0 ? 'on-a' : (at === 1 ? 'on-b' : '');
        },

        plays(rec, id) {
            return rec.player_left_id === id || rec.player_right_id === id;
        },

        filtered() {
            return this.recordings.filter(r => this.picked.every(id => this.plays(r, id)));
        },

        nameOf(id) {
            return this.players().find(p => p.id === id)?.name ?? '?';
        },

        winnerId(rec) {
            return this.leftWon(rec) ? rec.player_left_id : rec.player_right_id;
        },

        escape(text) {
            return String(text).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        },

        focusTitle() {
            const [a, b] = this.picked;
            const name = (id, color) => `<span style="color:${color}">${this.escape(this.nameOf(id))}</span>`;
            return b ? `${name(a, 'var(--a)')} <span class="faint">vs</span> ${name(b, 'var(--b)')}` : name(a, 'var(--a)');
        },

        /** On tape: how many, and who won them. */
        focusLine() {
            const games = this.filtered();
            const [a, b] = this.picked;
            const aWins = games.filter(r => this.winnerId(r) === a).length;
            const hours = (games.reduce((s, r) => s + (r.duration_seconds || 0), 0) / 3600).toFixed(1);
            const record = b
                ? `<b>${aWins}–${games.length - aWins}</b> between them`
                : `<b>${aWins}–${games.length - aWins}</b> in those games`;
            return `<b>${games.length.toLocaleString()}</b> ${games.length === 1 ? 'game' : 'games'} on tape · ${hours}h · ${record}`;
        },

        leftWon(rec) {
            return rec.player_left_score > rec.player_right_score;
        },

        /** The shown tapes, by day, newest first. */
        groups() {
            const out = [];
            this.filtered().slice(0, this.limit).forEach(rec => {
                const date = new Date(rec.created_at);
                const key = date.toDateString();
                let group = out[out.length - 1];
                if (!group || group.key !== key) {
                    group = { key, label: this.dayLabel(date), items: [] };
                    out.push(group);
                }
                group.items.push(rec);
            });
            return out;
        },

        dayLabel(date) {
            const today = new Date();
            const yesterday = new Date(Date.now() - 86400000);
            if (date.toDateString() === today.toDateString()) return 'Today';
            if (date.toDateString() === yesterday.toDateString()) return 'Yesterday';
            const sameYear = date.getFullYear() === today.getFullYear();
            return date.toLocaleDateString(undefined, sameYear ? { weekday: 'long', month: 'short', day: 'numeric' } : { month: 'short', day: 'numeric', year: 'numeric' });
        },

        timeOf(iso) {
            return iso ? new Date(iso).toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' }) : '';
        },

        clock(seconds) {
            return Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
        },

        async deleteRecording(id) {
            try {
                const res = await fetch('/games/ping-pong/api/recordings/' + id, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                });
                if (res.ok) {
                    this.recordings = this.recordings.filter(r => r.id !== id);
                }
            } catch (e) {
                console.error('Failed to delete recording:', e);
            }
            this.confirmId = null;
        },
    };
}
</script>
</div>
@endsection
