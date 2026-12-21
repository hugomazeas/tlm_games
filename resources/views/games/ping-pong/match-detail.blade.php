@extends('layouts.app')

@section('title', 'Match Detail - Ping Pong')
@section('main-class', 'px-4 py-4')

@section('content')
@include('games.ping-pong.partials.chrome', ['pageTitle' => 'Match Detail'])

<div class="pph-stage relative rounded-3xl p-4 md:p-7 overflow-x-hidden">

<style>
    /* Cards and section heads, in the hero's tokens */
    .md .md-card {
        border: 1px solid rgba(245, 236, 214, 0.15);
        background: linear-gradient(180deg, rgba(245, 236, 214, 0.035), rgba(245, 236, 214, 0.01));
        border-radius: 1rem;
        padding: 20px;
        margin-bottom: 24px;
    }
    @media (min-width: 768px) { .md .md-card { padding: 24px; } }
    .md .md-head { display: flex; flex-wrap: wrap; align-items: baseline; gap: 6px 10px; margin-bottom: 16px; }
    .md .md-title { font-family: 'Anton', sans-serif; font-size: 22px; letter-spacing: 0.04em; text-transform: uppercase; color: #f5ecd6; }
    .md .md-eyebrow { font-family: 'JetBrains Mono', monospace; font-size: 10px; letter-spacing: 0.24em; text-transform: uppercase; color: rgba(245, 236, 214, 0.45); }
    .md .md-mono { font-family: 'JetBrains Mono', monospace; }
    .md .md-muted { color: rgba(245, 236, 214, 0.5); }
    .md .md-label { font-family: 'JetBrains Mono', monospace; font-size: 10px; letter-spacing: 0.16em; text-transform: uppercase; color: rgba(245, 236, 214, 0.45); }
    .md .md-dot { display: inline-block; width: 8px; height: 8px; border-radius: 999px; flex-shrink: 0; }
    .md .md-dot.left { background: #ff5a4a; }
    .md .md-dot.right { background: #3ec8ff; }
    .md .md-loading { text-align: center; padding: 40px; color: rgba(245, 236, 214, 0.45); }

    /* Facts under a section head */
    .md .md-facts { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 18px; }
    .md .md-fact {
        font-family: 'JetBrains Mono', monospace;
        font-size: 11px;
        padding: 4px 10px;
        border-radius: 999px;
        border: 1px solid rgba(245, 236, 214, 0.14);
        background: rgba(245, 236, 214, 0.04);
        color: rgba(245, 236, 214, 0.8);
        display: inline-flex; align-items: center; gap: 6px;
    }

    /* Match flow */
    .md .flow-wrap { position: relative; touch-action: pan-y; }
    .md .flow-wrap svg { display: block; overflow: visible; }
    .md .flow-wrap.seekable { cursor: pointer; }
    .md .flow-cross {
        position: absolute; width: 1px; pointer-events: none;
        background: rgba(245, 236, 214, 0.35);
    }
    .md .flow-tip {
        position: absolute; z-index: 5; width: 230px; pointer-events: none;
        padding: 10px 12px;
        border-radius: 10px;
        border: 1px solid rgba(245, 236, 214, 0.16);
        background: rgba(6, 8, 27, 0.96);
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.45);
        font-size: 12px; line-height: 1.5; color: rgba(245, 236, 214, 0.82);
    }
    .md .flow-tip .tip-head { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; margin-bottom: 4px; }
    .md .flow-tip .tip-score { font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: 15px; color: #f5ecd6; }
    .md .flow-legend { display: flex; flex-wrap: wrap; gap: 6px 16px; margin-top: 12px; font-size: 11px; color: rgba(245, 236, 214, 0.6); }
    .md .flow-legend span { display: inline-flex; align-items: center; gap: 6px; }
    .md .key-dot { width: 9px; height: 9px; border-radius: 999px; background: rgba(245, 236, 214, 0.85); }
    .md .key-ring { width: 9px; height: 9px; border-radius: 999px; border: 2px solid rgba(245, 236, 214, 0.85); }
    .md .key-small { width: 5px; height: 5px; border-radius: 999px; background: rgba(245, 236, 214, 0.45); }

    .md details.md-table { margin-top: 14px; }
    .md details.md-table summary { cursor: pointer; font-family: 'JetBrains Mono', monospace; font-size: 11px; letter-spacing: 0.08em; color: rgba(245, 236, 214, 0.55); }
    .md details.md-table summary:hover { color: #f5ecd6; }
    .md .md-table-scroll { overflow-x: auto; margin-top: 10px; }
    .md table.points { width: 100%; border-collapse: collapse; font-size: 12px; }
    .md table.points th { text-align: left; font-weight: 600; font-family: 'JetBrains Mono', monospace; font-size: 10px; letter-spacing: 0.1em; text-transform: uppercase; color: rgba(245, 236, 214, 0.45); padding: 6px 8px; border-bottom: 1px solid rgba(245, 236, 214, 0.12); }
    .md table.points td { padding: 6px 8px; border-bottom: 1px solid rgba(245, 236, 214, 0.06); font-variant-numeric: tabular-nums; white-space: nowrap; }

    /* How the points were won: a butterfly, each point counted once */
    .md .won-verdict { margin: -4px 0 18px; font-size: 15px; color: rgba(245, 236, 214, 0.75); }
    .md .won-grid { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); gap: 28px; }
    .md .bf-names { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 10px; }
    .md .bf-row { display: grid; grid-template-columns: 30px 1fr 132px 1fr 30px; align-items: center; gap: 8px; padding: 3px 0; }
    .md .bf-row.sub .bf-label { color: rgba(245, 236, 214, 0.5); font-size: 11px; }
    .md .bf-row.group { margin-top: 10px; }
    .md .bf-row.group .bf-label { color: #f5ecd6; font-weight: 700; font-size: 12px; }
    .md .bf-label { text-align: center; font-size: 12px; }
    .md .bf-count { font-family: 'JetBrains Mono', monospace; font-size: 12px; color: rgba(245, 236, 214, 0.85); }
    .md .bf-count.l { text-align: right; }
    .md .bf-track { height: 8px; display: flex; }
    .md .bf-track.l { justify-content: flex-end; }
    .md .bf-bar { height: 100%; border-radius: 4px; min-width: 0; transition: width 0.4s ease; }
    .md .bf-bar.left { background: #ff5a4a; }
    .md .bf-bar.right { background: #3ec8ff; }
    .md .bf-row.sub .bf-bar { opacity: 0.55; }
    .md .bf-flags { display: grid; grid-template-columns: 1fr 132px 1fr; gap: 8px; margin-top: 16px; }
    .md .bf-flags .flags:last-child { grid-column: 3; }
    @media (max-width: 520px) { .md .bf-flags { grid-template-columns: 1fr 96px 1fr; } }
    .md .bf-flags .flags { display: flex; flex-wrap: wrap; gap: 4px; }
    .md .bf-flags .flags.l { justify-content: flex-end; }
    .md .flag { font-family: 'JetBrains Mono', monospace; font-size: 10px; padding: 3px 8px; border-radius: 6px; background: rgba(245, 236, 214, 0.06); color: rgba(245, 236, 214, 0.7); }

    .md .serve-side + .serve-side { margin-top: 16px; }
    .md .serve-name { display: flex; align-items: center; gap: 8px; font-weight: 700; color: #f5ecd6; margin-bottom: 8px; }
    .md .serve-line { display: grid; grid-template-columns: 80px 1fr 64px; align-items: center; gap: 10px; margin-top: 6px; font-size: 12px; }
    .md .serve-track { height: 8px; border-radius: 4px; background: rgba(245, 236, 214, 0.07); overflow: hidden; }
    .md .serve-fill { height: 100%; border-radius: 4px; }
    .md .serve-fill.left { background: #ff5a4a; }
    .md .serve-fill.right { background: #3ec8ff; }

    /* Header: headline, box score, the leaderboard around them, every point */
    .md .hdr { padding: 4px 2px 0; margin-bottom: 28px; }
    .md .hdr-meta { font-size: 16px; color: rgba(245, 236, 214, 0.65); }
    .md .hdr-notes { margin-top: 6px; font-size: 16px; color: #ffd166; }
    .md .hdr-notes a { color: #ffd166; text-decoration: none; border-bottom: 1px solid rgba(255, 209, 102, 0.4); }
    .md .hdr-main { display: grid; grid-template-columns: minmax(0, 1fr); gap: 32px; margin-top: 18px; }
    .md .hdr-main.with-ladder { grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr); align-items: start; }
    .md .hdr-headline { margin: 0; }
    .md .hdr-winner { display: block; font-family: 'Anton', sans-serif; font-size: clamp(44px, 6.4vw, 92px); line-height: 0.92; text-transform: uppercase; letter-spacing: 0.005em; overflow-wrap: anywhere; }
    .md .hdr-winner.left { color: #ff5a4a; }
    .md .hdr-winner.right { color: #3ec8ff; }
    .md .hdr-rest { display: block; margin-top: 12px; font-size: clamp(22px, 2.4vw, 32px); font-weight: 600; color: #f5ecd6; }

    .md .box { margin-top: 28px; border-top: 1px solid rgba(245, 236, 214, 0.14); }
    .md .box-row { display: grid; grid-template-columns: 4px minmax(0, 1fr) auto 150px; align-items: center; gap: 18px; padding: 14px 0; border-bottom: 1px solid rgba(245, 236, 214, 0.14); }
    .md .box-bar { align-self: stretch; border-radius: 2px; }
    .md .box-row.left .box-bar { background: #ff5a4a; }
    .md .box-row.right .box-bar { background: #3ec8ff; }
    .md .box-main { min-width: 0; }
    .md .box-who { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .md .box-name { font-weight: 700; font-size: 24px; color: #f5ecd6; text-decoration: none; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    a.box-name:hover { text-decoration: underline; }
    .md .box-elo { display: flex; flex-direction: column; gap: 3px; margin-top: 6px; font-family: 'JetBrains Mono', monospace; font-size: 16px; color: rgba(245, 236, 214, 0.65); }
    .md .box-elo b { color: #f5ecd6; }
    .md .box-chg { font-weight: 700; margin-left: 6px; }
    .md .box-chg.up { color: #9be7c4; }
    .md .box-chg.down { color: #ff8a7d; }
    .md .box-bonus { margin-left: 8px; font-size: 13px; color: #ffd166; }
    .md .box-sub { font-size: 14px; color: rgba(245, 236, 214, 0.55); }
    .md .box-run { text-align: right; }
    .md .box-pips { display: flex; justify-content: flex-end; gap: 3px; }
    .md .box-pips i { width: 8px; height: 18px; border-radius: 2px; }
    .md .box-row.left .box-pips i { background: #ff5a4a; }
    .md .box-row.right .box-pips i { background: #3ec8ff; }
    .md .box-run-label { margin-top: 5px; font-size: 14px; color: rgba(245, 236, 214, 0.65); white-space: nowrap; }
    .md .box-score { font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: 128px; line-height: 0.82; letter-spacing: -0.04em; text-align: right; color: #f5ecd6; }
    .md .box-row.lost .box-name, .md .box-row.lost .box-score { color: rgba(245, 236, 214, 0.45); }
    .md .box-link { display: inline-block; margin-top: 12px; font-size: 16px; color: rgba(245, 236, 214, 0.7); text-decoration: none; }
    .md .box-link:hover { color: #f5ecd6; }

    .md .hdr-ladder { padding-left: 28px; border-left: 1px solid rgba(245, 236, 214, 0.1); }
    .md .hdr-ladder-title { font-size: 18px; font-weight: 700; color: #f5ecd6; margin-bottom: 10px; }
    .md .hdr-ladder-size { font-weight: 400; color: rgba(245, 236, 214, 0.5); }
    .md .ladder-wrap svg { display: block; overflow: visible; }

    @media (max-width: 640px) {
        .md .box-row { grid-template-columns: 4px minmax(0, 1fr) 96px; row-gap: 10px; gap: 12px; }
        .md .box-bar { grid-row: 1 / span 2; }
        .md .box-main { grid-column: 2; grid-row: 1; }
        .md .box-run { grid-column: 2; grid-row: 2; text-align: left; }
        .md .box-pips { justify-content: flex-start; }
        .md .box-score { grid-column: 3; grid-row: 1 / span 2; font-size: 84px; }
        .md .box-name { font-size: 20px; }
        .md .box-elo { font-size: 14px; }
    }

    /* Recording */
    .md .recording-layout { display: grid; grid-template-columns: 1fr 300px; gap: 16px; align-items: start; }
    .md .recording-layout.both { grid-template-columns: 1fr; }
    .md .recording-videos { display: grid; gap: 12px; }
    .md .recording-videos.both { grid-template-columns: 1fr 1fr; }
    .md .video-wrap { position: relative; width: 100%; aspect-ratio: 16/9; background: #000; border-radius: 12px; overflow: hidden; }
    .md .video-wrap video { width: 100%; height: 100%; object-fit: contain; }
    .md .angle-picker { display: inline-flex; gap: 4px; margin-bottom: 12px; padding: 3px; border-radius: 999px; border: 1px solid rgba(245, 236, 214, 0.14); }
    .md .angle-picker button { padding: 5px 14px; border: 0; border-radius: 999px; background: transparent; color: rgba(245, 236, 214, 0.65); font-size: 12px; cursor: pointer; }
    .md .angle-picker button:hover { color: #f5ecd6; }
    .md .angle-picker button.active { background: #f5ecd6; color: #06081b; font-weight: 700; }
    .md .timeline-panel { max-height: 450px; overflow-y: auto; border: 1px solid rgba(245, 236, 214, 0.1); border-radius: 12px; background: rgba(245, 236, 214, 0.02); }
    .md .timeline-panel::-webkit-scrollbar { width: 4px; }
    .md .timeline-panel::-webkit-scrollbar-thumb { background: rgba(245, 236, 214, 0.15); border-radius: 2px; }
    .md .csv-link { color: #ffd166; text-decoration: none; white-space: nowrap; }
    .md .csv-link:hover { text-decoration: underline; }
    .md .timeline-header { position: sticky; top: 0; z-index: 1; display: flex; justify-content: space-between; gap: 10px; padding: 11px 14px; background: rgba(8, 11, 30, 0.97); border-bottom: 1px solid rgba(245, 236, 214, 0.08); }
    .md .timeline-item { display: flex; align-items: center; gap: 10px; padding: 7px 14px; cursor: pointer; border-bottom: 1px solid rgba(245, 236, 214, 0.04); transition: background 0.15s; }
    .md .timeline-item:hover { background: rgba(245, 236, 214, 0.05); }
    .md .timeline-item.active { background: rgba(255, 209, 102, 0.1); }
    .md .timeline-item .pt-num { font-family: 'JetBrains Mono', monospace; font-size: 10px; color: rgba(245, 236, 214, 0.3); min-width: 18px; text-align: right; }
    .md .timeline-item .pt-score { font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: 13px; color: #f5ecd6; min-width: 44px; }
    .md .timeline-item .pt-how { flex: 1; font-size: 11px; color: rgba(245, 236, 214, 0.5); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .md .timeline-item .pt-time { font-family: 'JetBrains Mono', monospace; font-size: 11px; color: rgba(245, 236, 214, 0.35); }

    .md .clip-bar { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px; padding: 12px 14px; margin-bottom: 14px; border: 1px solid rgba(245, 236, 214, 0.1); border-radius: 12px; background: rgba(245, 236, 214, 0.03); }
    .md .clip-field { display: flex; flex-direction: column; gap: 4px; min-width: 120px; }
    .md .clip-input-wrap { display: flex; gap: 4px; }
    .md .clip-bar input, .md .clip-bar select { background: rgba(0, 0, 0, 0.3); color: #f5ecd6; border: 1px solid rgba(245, 236, 214, 0.14); border-radius: 8px; padding: 7px 9px; font-size: 0.9rem; font-family: inherit; min-width: 0; flex: 1; }
    .md .clip-bar input[type="number"] { width: 82px; font-variant-numeric: tabular-nums; }
    .md .clip-bar input:focus, .md .clip-bar select:focus { outline: none; border-color: #ffd166; }
    .md .clip-bar .mark-btn { padding: 0 10px; background: transparent; color: rgba(245, 236, 214, 0.8); border: 1px solid rgba(245, 236, 214, 0.2); border-radius: 8px; cursor: pointer; font-size: 0.8rem; font-weight: 700; }
    .md .clip-bar .mark-btn:hover { border-color: rgba(245, 236, 214, 0.5); color: #f5ecd6; }
    .md .clip-bar .save-btn { padding: 8px 18px; background: #f5ecd6; color: #06081b; border: none; border-radius: 999px; font-weight: 700; font-size: 0.85rem; cursor: pointer; }
    .md .clip-bar .save-btn:hover:not(:disabled) { background: #fff; }
    .md .clip-bar .save-btn:disabled { opacity: 0.4; cursor: not-allowed; }
    .md .clip-msg { flex-basis: 100%; font-size: 0.85rem; padding: 6px 10px; border-radius: 8px; }
    .md .clip-msg.ok { background: rgba(155, 231, 196, 0.12); color: #9be7c4; }
    .md .clip-msg.err { background: rgba(255, 90, 74, 0.12); color: #ff8a7d; }
    .md .clips-strip { margin-top: 16px; padding-top: 14px; border-top: 1px solid rgba(245, 236, 214, 0.08); }
    .md .clips-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 10px; margin-top: 10px; }
    .md .clip-card { display: flex; flex-direction: column; gap: 4px; padding: 10px 12px; font-size: 0.85rem; border: 1px solid rgba(245, 236, 214, 0.1); border-radius: 10px; background: rgba(245, 236, 214, 0.03); }
    .md .clip-card .clip-player { font-weight: 700; color: #f5ecd6; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .md .clip-card .clip-times { font-family: 'JetBrains Mono', monospace; color: rgba(245, 236, 214, 0.55); font-size: 0.78rem; }
    .md .clip-card .clip-actions { display: flex; justify-content: space-between; align-items: center; margin-top: 4px; }
    .md .clip-card a { color: #ffd166; text-decoration: none; font-weight: 600; font-size: 0.82rem; }
    .md .clip-card a:hover { text-decoration: underline; }
    .md .clip-card .delete-btn { background: transparent; border: none; color: rgba(245, 236, 214, 0.35); cursor: pointer; font-size: 1rem; line-height: 1; padding: 2px 6px; border-radius: 4px; }
    .md .clip-card .delete-btn:hover { color: #ff8a7d; background: rgba(255, 90, 74, 0.12); }

    /* Ball tracking */
    .md .ball-stats { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; align-items: center; }
    .md .ball-stats canvas { display: block; width: 100%; border-radius: 8px; }
    .md .ball-stat-list { display: grid; gap: 10px; }
    .md .stat-tile { padding: 12px 14px; border: 1px solid rgba(245, 236, 214, 0.1); border-radius: 12px; background: rgba(245, 236, 214, 0.03); }
    .md .stat-tile .value { font-size: 1.5rem; font-weight: 800; color: #f5ecd6; margin-top: 2px; }

    @media (max-width: 900px) {
        .md .recording-layout { grid-template-columns: 1fr; }
        .md .recording-videos.both { grid-template-columns: 1fr; }
        .md .timeline-panel { max-height: 300px; }
        .md .ball-stats, .md .won-grid, .md .hdr-main.with-ladder { grid-template-columns: 1fr; }
        .md .hdr-ladder { padding-left: 0; border-left: 0; padding-top: 20px; border-top: 1px solid rgba(245, 236, 214, 0.1); }
    }
    @media (max-width: 520px) {
        .md .bf-row { grid-template-columns: 24px 1fr 96px 1fr 24px; gap: 6px; }
    }
</style>

<div class="md" x-data="matchDetail()" x-init="init()">

    {{-- Countdown bar (editorial chip) --}}
    <div class="flex items-center justify-end gap-2 mb-4" x-show="fromGame" x-cloak>
        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full border border-[#f5ecd6]/15 bg-[#f5ecd6]/[0.04]">
            <span class="pph-flicker w-1.5 h-1.5 rounded-full bg-[#ffd166]"></span>
            <span class="pph-mono text-[10px] tracking-[0.18em] uppercase text-[#f5ecd6]/70">Lobby in</span>
            <span class="pph-mono font-bold text-[12px] text-[#f5ecd6] tabular-nums" x-text="countdown + 's'"></span>
        </div>
        <button class="px-3 py-1.5 rounded-full bg-[#f5ecd6] text-[#06081b] pph-mono text-[10px] uppercase tracking-[0.18em] font-bold border-0 cursor-pointer hover:bg-white transition"
                @click="window.location.href='/games/ping-pong'">Go now</button>
    </div>

    <div class="md-loading" x-show="loading">Loading match data...</div>

    <template x-if="match">
        <div>
            {{-- ====== Header: the result as a box score ====== --}}
            <section class="hdr">
                <div class="hdr-meta" x-text="metaLine()"></div>
                <div class="hdr-notes" x-show="match.tournament_id || match.free_play || match.logged_at">
                    <template x-if="match.tournament_id">
                        <a :href="'/games/ping-pong/tournaments/' + match.tournament_id">Tournament match: no ELO, not in the official stats →</a>
                    </template>
                    <span x-show="match.free_play">Free play: no ELO change, not in streaks.</span>
                    <span x-show="match.logged_at">Logged after the game: the final score only, no point-by-point stats.</span>
                </div>

                <div class="hdr-main" :class="{ 'with-ladder': ladder() }">
                    <div class="min-w-0">
                        <template x-if="winnerSide()">
                            <h1 class="hdr-headline">
                                <span class="hdr-winner" :class="winnerSide()" x-text="sideName(winnerSide())"></span>
                                <span class="hdr-rest">beat <span x-text="sideName(loserSide())"></span></span>
                            </h1>
                        </template>
                        <template x-if="!winnerSide()">
                            <h1 class="hdr-headline"><span class="hdr-rest" x-text="sideName('left') + ' vs ' + sideName('right')"></span></h1>
                        </template>

                    <div class="box" role="table" aria-label="Final score">
                        <template x-for="side in ['left', 'right']" :key="side">
                            <div class="box-row" role="row" :class="[side, winnerSide() && winnerSide() !== side ? 'lost' : '']">
                                <span class="box-bar" aria-hidden="true"></span>
                                <div class="box-main" role="cell">
                                <div class="box-who">
                                    <x-player-avatar-js name="match['player_' + side]?.name" url="match['player_' + side]?.avatar_url" size="md" />
                                    <template x-if="match.mode === '2v2' && match['team_' + side + '_player2']">
                                        <x-player-avatar-js name="match['team_' + side + '_player2']?.name" url="match['team_' + side + '_player2']?.avatar_url" size="md" />
                                    </template>
                                    <template x-if="match.mode === '1v1'">
                                        <a class="box-name" :href="'/games/ping-pong/players/' + match['player_' + side + '_id']" x-text="sideName(side)"></a>
                                    </template>
                                    <template x-if="match.mode !== '1v1'">
                                        <span class="box-name" x-text="sideName(side)"></span>
                                    </template>
                                </div>
                                <div class="box-elo">
                                    <template x-if="match.elo_changes">
                                        <span>
                                            <span x-text="eloBefore(side)"></span> → <b x-text="eloAfter(side)"></b>
                                            <span class="box-chg" :class="eloChange(side) >= 0 ? 'up' : 'down'" x-text="signed(eloChange(side))" :title="bonusText(side)"></span>
                                            <span class="box-bonus" x-show="bonusText(side)" x-text="bonusText(side).replace('incl. ', '')"></span>
                                        </span>
                                    </template>
                                    <template x-if="match.mode === '2v2' && match.elo_changes?.[side]?.player1">
                                        <span class="box-sub" x-text="match['player_' + side]?.name + ' ' + match.elo_changes[side].player1.before + ' → ' + match.elo_changes[side].player1.after + ' · ' + match['team_' + side + '_player2']?.name + ' ' + match.elo_changes[side].player2.before + ' → ' + match.elo_changes[side].player2.after"></span>
                                    </template>
                                </div>
                                </div>
                                {{-- Their longest run of points in a row --}}
                                <div class="box-run" role="cell">
                                    <template x-if="report?.runs?.[side]?.length >= 2">
                                        <div :title="'Longest run: ' + report.runs[side].length + ' points in a row, ' + scoreAt(report.runs[side].from - 1) + ' → ' + scoreAt(report.runs[side].to)">
                                            <div class="box-pips">
                                                <template x-for="k in Math.min(report.runs[side].length, 11)" :key="k"><i></i></template>
                                            </div>
                                            <div class="box-run-label" x-text="report.runs[side].length + ' in a row'"></div>
                                        </div>
                                    </template>
                                </div>
                                <div class="box-score" role="cell" x-text="match['player_' + side + '_score']"></div>
                            </div>
                        </template>
                        <template x-if="match.mode === '1v1'">
                            <a class="box-link" :href="'/games/ping-pong/matchup/' + match.player_left_id + '/' + match.player_right_id">Every game between them →</a>
                        </template>
                    </div>
                    </div>

                    {{-- Where the result moved both players, among the players around them --}}
                    <template x-if="ladder()">
                        <div class="hdr-ladder">
                            <div class="hdr-ladder-title">Leaderboard after the match <span class="hdr-ladder-size" x-text="'· ' + ladder().size + ' players'"></span></div>
                            <div class="ladder-wrap" x-ref="ladder" x-init="$nextTick(() => renderLadder())" role="img" :aria-label="ladderAria()"></div>
                        </div>
                    </template>
                </div>
            </section>

            {{-- ====== Recording + point list ====== --}}
            <template x-if="match.recording && match.recording.status === 'completed' && match.recording.video_url">
                <section class="md-card" x-ref="recording">
                    <div class="md-head">
                        <span class="md-title">Recording</span>
                        <span class="md-eyebrow">Click a point to jump to it</span>
                    </div>

                    <div class="clip-bar">
                        <div class="clip-field">
                            <label class="md-label">Start (s)</label>
                            <div class="clip-input-wrap">
                                <input type="number" step="0.1" min="0" x-model="clipStart" placeholder="0.0">
                                <button type="button" class="mark-btn" @click="markClipTime('start')" title="Use current video time">Now</button>
                            </div>
                        </div>
                        <div class="clip-field">
                            <label class="md-label">End (s)</label>
                            <div class="clip-input-wrap">
                                <input type="number" step="0.1" min="0" x-model="clipEnd" placeholder="0.0">
                                <button type="button" class="mark-btn" @click="markClipTime('end')" title="Use current video time">Now</button>
                            </div>
                        </div>
                        <div class="clip-field" style="flex: 1; min-width: 180px;">
                            <label class="md-label">Highlight for</label>
                            <select x-model="clipPlayerId">
                                <option value="">Select player…</option>
                                <template x-for="p in participants()" :key="p.id">
                                    <option :value="p.id" x-text="p.name"></option>
                                </template>
                            </select>
                        </div>
                        <button type="button" class="save-btn" @click="createClip()"
                                :disabled="savingClip || !clipPlayerId || clipStart === '' || clipEnd === ''"
                                x-text="savingClip ? 'Saving…' : 'Save clip'"></button>
                        <template x-if="clipMessage">
                            <div class="clip-msg" :class="clipError ? 'err' : 'ok'" x-text="clipMessage"></div>
                        </template>
                    </div>

                    <div x-show="hasWideVideo()" class="angle-picker" role="group" aria-label="Camera" data-angle-picker>
                        <template x-for="option in [['main', 'Main'], ['wide', 'Wide'], ['both', 'Side by side']]" :key="option[0]">
                            <button type="button" @click="setAngle(option[0])" :class="{ active: angle === option[0] }"
                                    :aria-pressed="angle === option[0]" x-text="option[1]"></button>
                        </template>
                    </div>

                    <div class="recording-layout" :class="{ both: shownAngle() === 'both' }">
                        <div class="recording-videos" :class="{ both: shownAngle() === 'both' }">
                            <div class="video-wrap" x-show="shownAngle() !== 'wide'">
                                <video id="matchVideo" controls playsinline preload="metadata"
                                       :src="match.recording.video_url"></video>
                            </div>
                            <template x-if="hasWideVideo()">
                                <div class="video-wrap" x-show="shownAngle() !== 'main'">
                                    <video id="matchVideoWide" playsinline preload="metadata" muted data-wide-player
                                           :src="match.recording.wide_video_url"
                                           x-init="$nextTick(() => setupAngles())"></video>
                                </div>
                            </template>
                        </div>
                        <div class="timeline-panel" x-show="pointTimestamps().length > 0">
                            <div class="timeline-header md-label">
                                <span>Points</span>
                                <a class="csv-link" href="/games/ping-pong/api/matches/{{ $matchId }}/points.csv" download>Export CSV</a>
                            </div>
                            <template x-for="pt in pointTimestamps()" :key="pt.number">
                                <div class="timeline-item"
                                     :class="{ active: activePoint === pt.number }"
                                     @click="activePoint = pt.number; seekToPoint(pt.offset)">
                                    <span class="pt-num" x-text="pt.number"></span>
                                    <span class="md-dot" :class="pt.side"></span>
                                    <span class="pt-score" x-text="pt.scoreLeft + '–' + pt.scoreRight"></span>
                                    <span class="pt-how" x-text="pt.how"></span>
                                    <span class="pt-time" x-text="pt.label"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <template x-if="clips.length > 0">
                        <div class="clips-strip">
                            <div class="md-label" x-text="clips.length + ' clip' + (clips.length === 1 ? '' : 's') + ' saved'"></div>
                            <div class="clips-grid">
                                <template x-for="c in clips" :key="c.id">
                                    <div class="clip-card">
                                        <span class="clip-player" x-text="c.player_name || 'Player #' + c.player_id"></span>
                                        <span class="clip-times" x-text="formatSeconds(c.start_seconds) + ' – ' + formatSeconds(c.end_seconds) + ' (' + c.duration_seconds.toFixed(1) + 's)'"></span>
                                        <div class="clip-actions">
                                            <a :href="c.url" target="_blank" rel="noopener">Open ↗</a>
                                            <button type="button" class="delete-btn" @click="deleteClip(c.id)" title="Delete clip">×</button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </section>
            </template>

            {{-- ====== Ball tracking, worked out from the match video by the video archive ====== --}}
            <template x-if="ballStats.state !== 'none'">
                <section class="md-card">
                    <div class="md-head">
                        <span class="md-title">Ball tracking</span>
                        <span class="md-eyebrow">From the match video</span>
                    </div>
                    <template x-if="hasBallStats()">
                        <div class="ball-stats">
                            <template x-if="ballStats.bounces?.length">
                                <div>
                                    <canvas role="img" aria-label="Bounce heatmap: where the ball landed on the table, seen from above"
                                            x-init="$nextTick(() => drawBounceHeatmap($el))"></canvas>
                                    <div class="md-label mt-2" x-text="ballStats.bounces.length + ' bounces · the table seen from above, as in the video'"></div>
                                </div>
                            </template>
                            <div class="ball-stat-list">
                                <template x-for="card in ballStatCards()" :key="card.label">
                                    <div class="stat-tile">
                                        <div class="md-label" x-text="card.label"></div>
                                        <div class="value" x-text="card.value"></div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                    <template x-if="!hasBallStats()">
                        <div class="md-loading" x-text="ballStatsMessage()"></div>
                    </template>
                </section>
            </template>

            {{-- ====== Match flow: lead, win chance, serve and pace, point by point ====== --}}
            <template x-if="report && report.n > 0">
                <section class="md-card">
                    <div class="md-head">
                        <span class="md-title">Match flow</span>
                        <span class="md-eyebrow" x-text="report.n + ' points'"></span>
                        {{-- With a video, the export sits in the point list beside it --}}
                        <a class="csv-link md-label ml-auto" x-show="!match.recording?.video_url"
                           href="/games/ping-pong/api/matches/{{ $matchId }}/points.csv" download>Export CSV</a>
                    </div>

                    <div class="md-facts">
                        <template x-for="fact in flowFacts()" :key="fact.text">
                            <span class="md-fact"><span x-show="fact.side" class="md-dot" :class="fact.side"></span><span x-text="fact.text"></span></span>
                        </template>
                    </div>

                    <div class="flow-wrap" :class="{ seekable: pointTimestamps().length > 0 }"
                         x-ref="flow"
                         x-init="$nextTick(() => renderFlow())"
                         @pointermove="flowPointer($event)"
                         @pointerdown="flowPointer($event)"
                         @pointerleave="if ($event.pointerType === 'mouse') flowHover = null"
                         @click.outside="flowHover = null"
                         @click="flowClick()">
                        <div x-ref="flowSvg" role="img" :aria-label="flowAria()"></div>
                        <div class="flow-cross" x-show="flowHover !== null"
                             :style="flowGeo ? `left:${flowGeo.x(flowHover ?? 0)}px;top:${flowGeo.top}px;height:${flowGeo.bottom - flowGeo.top}px` : ''"></div>
                        <template x-if="flowHover !== null && flowGeo">
                            <div class="flow-tip" :style="flowTipStyle()">
                                <div class="tip-head">
                                    <span class="md-label" x-text="'Point ' + flowHover"></span>
                                    <span class="tip-score" x-text="report.scores[flowHover][0] + '–' + report.scores[flowHover][1]"></span>
                                </div>
                                <template x-for="line in pointLines(flowHover)" :key="line.text">
                                    <div class="flex items-center gap-2"><span x-show="line.side" class="md-dot" :class="line.side"></span><span x-text="line.text"></span></div>
                                </template>
                                <div x-show="pointTimestamps().length > 0" class="md-label mt-1.5" x-text="flowTouch ? 'Tap again to watch' : 'Click to watch'"></div>
                            </div>
                        </template>
                    </div>

                    <div class="flow-legend">
                        <span><i class="key-dot"></i>Winner</span>
                        <span><i class="key-ring"></i>Opponent's error</span>
                        <span><i class="key-small"></i>Not tagged</span>
                        <span><span class="md-dot left"></span><span x-text="sideName('left') + ' scores (line goes up)'"></span></span>
                        <span><span class="md-dot right"></span><span x-text="sideName('right') + ' scores (line goes down)'"></span></span>
                    </div>

                    <details class="md-table">
                        <summary>Point by point table</summary>
                        <div class="md-table-scroll">
                            <table class="points">
                                <thead>
                                    <tr>
                                        <th>#</th><th>Score</th><th>Point to</th><th>How</th>
                                        <th x-show="report.hasServe">Served</th>
                                        <th x-show="report.hasGaps">Seconds</th>
                                        <th x-show="report.chance" x-text="sideName('left') + ' to win'"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="i in report.n" :key="i">
                                        <tr>
                                            <td class="md-muted" x-text="i"></td>
                                            <td class="md-mono" x-text="report.scores[i][0] + '–' + report.scores[i][1]"></td>
                                            <td><span class="inline-flex items-center gap-2"><span class="md-dot" :class="report.points[i - 1].scoring_side"></span><span x-text="sideName(report.points[i - 1].scoring_side)"></span></span></td>
                                            <td x-text="howText(report.points[i - 1])"></td>
                                            <td x-show="report.hasServe" x-text="report.hasServe ? sideName(report.servers[i - 1]) : ''"></td>
                                            <td x-show="report.hasGaps" class="md-mono" x-text="report.hasGaps ? report.gaps[i - 1] + ' s' : ''"></td>
                                            <td x-show="report.chance" class="md-mono" x-text="report.chance ? report.chance[i] + '%' : ''"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </details>
                </section>
            </template>

            {{-- ====== How the points were won ====== --}}
            <template x-if="report && report.n > 0">
                <section class="md-card">
                    <div class="md-head">
                        <span class="md-title">How the points were won</span>
                        <span class="md-eyebrow">Each point counted once</span>
                    </div>
                    <p class="won-verdict" x-show="match.result_attribution" x-text="verdictSentence()"></p>
                    <div class="won-grid">
                        <div>
                            <div class="bf-names">
                                <div class="flex items-center justify-end gap-2 font-bold text-[#f5ecd6] min-w-0"><span class="truncate" x-text="sideName('left')"></span><span class="md-dot left"></span></div>
                                <div class="flex items-center gap-2 font-bold text-[#f5ecd6] min-w-0"><span class="md-dot right"></span><span class="truncate" x-text="sideName('right')"></span></div>
                            </div>
                            <template x-for="row in butterflyRows()" :key="row.key">
                                <div class="bf-row" :class="row.group ? 'group' : 'sub'">
                                    <span class="bf-count l" x-text="row.left"></span>
                                    <div class="bf-track l"><div class="bf-bar left" :style="'width:' + (100 * row.left / butterflyMax()) + '%'"></div></div>
                                    <span class="bf-label" x-text="row.label"></span>
                                    <div class="bf-track"><div class="bf-bar right" :style="'width:' + (100 * row.right / butterflyMax()) + '%'"></div></div>
                                    <span class="bf-count" x-text="row.right"></span>
                                </div>
                            </template>
                            <div class="bf-flags" x-show="pointFlags('left').length || pointFlags('right').length">
                                <div class="flags l"><template x-for="f in pointFlags('left')" :key="f"><span class="flag" x-text="f"></span></template></div>
                                <div class="flags"><template x-for="f in pointFlags('right')" :key="f"><span class="flag" x-text="f"></span></template></div>
                            </div>
                        </div>

                        <div x-show="report.hasServe">
                            <div class="md-label mb-3">On serve and receiving</div>
                            <template x-for="side in ['left', 'right']" :key="side">
                                <div class="serve-side">
                                    <div class="serve-name"><span class="md-dot" :class="side"></span><span class="truncate" x-text="sideName(side)"></span></div>
                                    <div class="serve-line">
                                        <span class="md-muted">Serving</span>
                                        <div class="serve-track"><div class="serve-fill" :class="side" :style="'width:' + pct(report.serve[side].won, report.serve[side].served) + '%'"></div></div>
                                        <span class="md-mono text-right" x-text="report.serve[side].won + ' / ' + report.serve[side].served"></span>
                                    </div>
                                    <div class="serve-line">
                                        <span class="md-muted">Receiving</span>
                                        <div class="serve-track"><div class="serve-fill" :class="side" :style="'width:' + pct(report.serve[side].recvWon, report.serve[side].recv) + '%'"></div></div>
                                        <span class="md-mono text-right" x-text="report.serve[side].recvWon + ' / ' + report.serve[side].recv"></span>
                                    </div>
                                </div>
                            </template>
                            <p class="text-[11px] md-muted mt-4">Points won, out of the points played on each one's serve.</p>
                        </div>
                    </div>
                </section>
            </template>

        </div>
    </template>
</div>

<script src="https://cdn.jsdelivr.net/npm/pusher-js@8.4.0/dist/web/pusher.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>
@include('games.ping-pong.partials.live-angles-script')
<script>
const MD_COLORS = { left: '#ff5a4a', right: '#3ec8ff', cream: '#f5ecd6', amber: '#ffd166', surface: '#0a0f24' };

/** Escapes text going into an SVG string. */
function mdEscape(text) {
    return String(text).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
}

/**
 * Spreads labels along one axis so none overlaps: each keeps its order and stays as
 * close to where it belongs as the others allow. Returns the positions, same order.
 */
function mdDodge(wanted, gap, min, max) {
    const order = wanted.map((y, i) => [y, i]).sort((a, b) => a[0] - b[0]);
    const placed = order.map(([y]) => y);
    for (let k = 1; k < placed.length; k++) placed[k] = Math.max(placed[k], placed[k - 1] + gap);
    if (placed.length && placed[placed.length - 1] > max) placed[placed.length - 1] = max;
    for (let k = placed.length - 2; k >= 0; k--) placed[k] = Math.min(placed[k], placed[k + 1] - gap);
    if (placed.length && placed[0] < min) {
        placed[0] = min;
        for (let k = 1; k < placed.length; k++) placed[k] = Math.max(placed[k], placed[k - 1] + gap);
    }
    const out = new Array(wanted.length);
    order.forEach(([, i], k) => { out[i] = placed[k]; });
    return out;
}

function matchDetail() {
    return {
        API: '/games/ping-pong/api',
        matchId: {{ $matchId }},
        match: null,
        report: null,
        loading: true,
        fromGame: new URLSearchParams(window.location.search).has('from'),
        countdown: 30,
        countdownTimer: null,
        activePoint: null,

        flowHover: null,
        flowGeo: null,
        flowTouch: false,
        flowShownBeforeTap: null,
        ladderCache: undefined,

        // Camera angle: main, wide or both (shared with the live pages)
        angle: pingPongStoredAngle(),
        angleSyncTimer: null,

        // Clip creation state
        clipStart: '',
        clipEnd: '',
        clipPlayerId: '',
        clipMessage: '',
        clipError: false,
        savingClip: false,
        clips: [],

        ballStats: { state: 'none' },

        async init() {
            try {
                const res = await fetch(`${this.API}/matches/${this.matchId}`);
                this.match = await res.json();
                this.report = this.buildReport();
            } catch (err) {
                console.error('Error loading match:', err);
            }
            this.loading = false;

            if (this.match) {
                this.loadBallStats();
            }

            if (this.match?.recording?.status === 'completed') {
                this.loadClips();
            }

            if (this.fromGame) {
                this.countdownTimer = setInterval(() => {
                    this.countdown--;
                    if (this.countdown <= 0) {
                        clearInterval(this.countdownTimer);
                        window.location.href = '/games/ping-pong';
                    }
                }, 1000);
            }

            let resizeTimer = null;
            let lastWidth = window.innerWidth;
            window.addEventListener('resize', () => {
                if (window.innerWidth === lastWidth) return;
                lastWidth = window.innerWidth;
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(() => { this.renderFlow(); this.renderLadder(); }, 120);
            });

            this.subscribeToMatch();
        },

        subscribeToMatch() {
            if (typeof Echo === 'undefined') return;
            try {
                const echo = new Echo({
                    broadcaster: 'pusher',
                    key: 'games-hub-key',
                    wsHost: window.location.hostname,
                    wsPort: window.location.port || 80,
                    forceTLS: false,
                    disableStats: true,
                    enabledTransports: ['ws', 'wss'],
                    cluster: 'mt1',
                });

                echo.channel('ping-pong.match.' + this.matchId)
                    .listen('.match.rematched', (e) => {
                        if (!e?.lobbyCode) return;
                        if (this.countdownTimer) clearInterval(this.countdownTimer);
                        window.location.href = '/games/ping-pong?lobby=' + encodeURIComponent(e.lobbyCode);
                    });
            } catch (err) {
                console.warn('Echo subscribe failed:', err);
            }
        },

        // ---------------------------------------------------------------
        // The report: everything the charts read, worked out once
        // ---------------------------------------------------------------

        buildReport() {
            const m = this.match;
            const points = m?.points || [];
            const n = points.length;
            const other = side => side === 'left' ? 'right' : 'left';

            const scores = [[0, 0]];
            const diffs = [0];
            points.forEach(p => {
                scores.push([p.left_score_after, p.right_score_after]);
                diffs.push(p.left_score_after - p.right_score_after);
            });

            // Longest run of points in a row, per side (the first one if two are as long)
            const runs = { left: null, right: null };
            let runSide = null, runLength = 0, runFrom = 0;
            points.forEach((p, k) => {
                if (p.scoring_side === runSide) {
                    runLength++;
                } else {
                    runSide = p.scoring_side;
                    runLength = 1;
                    runFrom = k + 1;
                }
                if (!runs[runSide] || runLength > runs[runSide].length) {
                    runs[runSide] = { length: runLength, from: runFrom, to: k + 1 };
                }
            });

            let leadChanges = 0, ties = 0, leader = null;
            diffs.slice(1).forEach(d => {
                if (d === 0) { ties++; return; }
                const now = d > 0 ? 'left' : 'right';
                if (leader && now !== leader) leadChanges++;
                leader = now;
            });

            // Biggest lead each side held (the first time it got there)
            const leads = { left: { by: 0, at: null }, right: { by: 0, at: null } };
            diffs.forEach((d, i) => {
                if (d > leads.left.by) leads.left = { by: d, at: i };
                if (-d > leads.right.by) leads.right = { by: -d, at: i };
            });

            // Seconds between points: when each was scored (the first: since the match started)
            const scoredAt = points.map(p => Date.parse(p.created_at));
            const startedAt = m?.started_at ? Date.parse(m.started_at) : NaN;
            const gaps = scoredAt.map((t, k) => {
                const before = k === 0 ? startedAt : scoredAt[k - 1];
                return isNaN(t) || isNaN(before) ? null : Math.max(0, Math.round((t - before) / 1000));
            });
            const hasGaps = n > 0 && gaps.every(g => g !== null);

            // Who served each point (the API says, singles only)
            const servers = points.map(p => p.server_side || null);
            const hasServe = n > 0 && servers.every(s => s === 'left' || s === 'right');
            const serve = { left: { served: 0, won: 0, recv: 0, recvWon: 0 }, right: { served: 0, won: 0, recv: 0, recvWon: 0 } };
            if (hasServe) {
                points.forEach((p, k) => {
                    const server = servers[k], receiver = other(server);
                    serve[server].served++;
                    serve[receiver].recv++;
                    if (p.scoring_side === server) serve[server].won++;
                    else serve[receiver].recvWon++;
                });
            }

            // The left side's chance to win at 0-0 and after each point
            const timeline = m?.win_probability_timeline;
            const chance = Array.isArray(timeline) && timeline.length === n + 1 ? timeline : null;
            const winner = m.player_left_score > m.player_right_score ? 'left'
                : m.player_right_score > m.player_left_score ? 'right' : null;

            // The point after which the winner stayed the favourite (null: favourite from the first serve)
            let decisive = null;
            if (chance && winner) {
                const theirs = c => winner === 'left' ? c : 100 - c;
                let lastNotAhead = -1;
                chance.forEach((c, i) => { if (theirs(c) <= 50) lastNotAhead = i; });
                if (lastNotAhead >= 0 && lastNotAhead < n) decisive = lastNotAhead + 1;
            }
            // The winner's worst deficit (the first time it was that deep)
            const deficit = { by: 0, at: null };
            if (winner) {
                diffs.forEach((d, i) => {
                    const behind = winner === 'left' ? -d : d;
                    if (behind > deficit.by) { deficit.by = behind; deficit.at = i; }
                });
            }

            return { n, points, scores, diffs, runs, leadChanges, ties, leads, gaps, hasGaps, servers, hasServe, serve, chance, decisive, winner, deficit };
        },

        /** The few facts that tell the story, above the flow chart. */
        flowFacts() {
            const r = this.report;
            if (!r) return [];
            const facts = [];
            const w = r.winner;
            if (w && r.deficit.by >= 2) {
                const [ls, rs] = r.scores[r.deficit.at];
                const mine = w === 'left' ? ls : rs, theirs = w === 'left' ? rs : ls;
                facts.push({ side: w, text: `${this.sideName(w)} came back from ${mine}–${theirs} down` });
            } else if (w && r.deficit.by === 0 && r.n > 0) {
                facts.push({ side: w, text: `${this.sideName(w)} never trailed` });
            }
            for (const side of ['left', 'right']) {
                const run = r.runs[side];
                if (run && run.length >= 3) facts.push({ side, text: `${run.length} points in a row (${this.scoreAt(run.from - 1)} → ${this.scoreAt(run.to)})` });
            }
            if (w && r.chance && r.decisive === null) facts.push({ side: w, text: `${this.sideName(w)} was the favourite from the first serve` });
            facts.push({ side: null, text: r.leadChanges === 1 ? '1 lead change' : `${r.leadChanges} lead changes` });
            if (r.ties > 0) facts.push({ side: null, text: r.ties === 1 ? 'Tied once' : `Tied ${r.ties} times` });
            if (this.match.player_left_score >= 10 && this.match.player_right_score >= 10) facts.push({ side: null, text: 'Went to deuce' });
            if (r.hasGaps) {
                const total = r.gaps.reduce((a, b) => a + b, 0);
                const average = Math.round(10 * total / r.n) / 10;
                facts.push({ side: null, text: `${average} s a point on average` });
            }
            return facts;
        },

        scoreAt(i) {
            const [l, r] = this.report.scores[i];
            return l + '–' + r;
        },

        /** How a point ended, in a few words. */
        howText(p) {
            const shot = p.shot_type === 'forehand' ? 'Forehand' : p.shot_type === 'backhand' ? 'Backhand' : null;
            let how;
            if (p.point_cause === 'opponent_error') {
                how = p.error_type === 'net' ? 'Error into the net' : p.error_type === 'long_wide' ? 'Error long or wide' : 'Opponent\'s error';
            } else if (p.point_cause === 'winner' || shot) {
                how = shot ? shot + ' winner' : 'Winner';
            } else {
                how = 'Not tagged';
            }
            const flags = [];
            if (p.serve_point) flags.push('on serve');
            if (p.net_edge) flags.push('net edge');
            if (p.table_edge) flags.push('table edge');
            if (p.body_hit) flags.push('body hit');
            return flags.length ? how + ' · ' + flags.join(', ') : how;
        },

        /** What a point ended as, for the chart's dots: a winner, an error, or untagged. */
        pointKind(p) {
            if (p.point_cause === 'opponent_error') return 'error';
            if (p.point_cause === 'winner' || p.shot_type) return 'winner';
            return 'untagged';
        },

        pointLines(i) {
            const r = this.report;
            const p = r.points[i - 1];
            const lines = [{ side: p.scoring_side, text: `${this.sideName(p.scoring_side)}: ${this.howText(p).toLowerCase()}` }];
            if (r.hasServe) lines.push({ side: null, text: `Served by ${this.sideName(r.servers[i - 1])}` });
            if (r.hasGaps) lines.push({ side: null, text: i === 1 ? `${r.gaps[0]} s after the start` : `${r.gaps[i - 1]} s after the previous point` });
            if (r.chance) lines.push({ side: null, text: `${this.sideName('left')} to win: ${r.chance[i - 1]}% → ${r.chance[i]}%` });
            return lines;
        },

        flowAria() {
            const r = this.report;
            if (!r) return '';
            return `Match flow over ${r.n} points: the lead after each point` + (r.chance ? ', the chance to win' : '') + (r.hasGaps ? ' and the seconds between points' : '') + '. The table below has every point.';
        },

        // ---------------------------------------------------------------
        // Match flow chart (SVG, drawn to the card's width)
        // ---------------------------------------------------------------

        renderFlow() {
            const host = this.$refs.flowSvg;
            const wrap = this.$refs.flow;
            const r = this.report;
            if (!host || !wrap || !r || r.n === 0) return;

            const N = r.n;
            const W = Math.max(300, wrap.clientWidth);
            const padL = 44, padR = 12;
            const step = (W - padL - padR) / N;
            const x = i => padL + i * step;
            const cream = (a) => `rgba(245,236,214,${a})`;
            const parts = [];
            const label = (tx, ty, text, opts = {}) => parts.push(
                `<text x="${tx}" y="${ty}" fill="${opts.fill || cream(0.45)}" font-family="JetBrains Mono, monospace" font-size="${opts.size || 10}" ` +
                `text-anchor="${opts.anchor || 'start'}" ${opts.weight ? `font-weight="${opts.weight}"` : ''} ${opts.spacing ? `letter-spacing="${opts.spacing}"` : ''}>${mdEscape(text)}</text>`);
            const panelTitle = (ty, text) => label(padL, ty, text.toUpperCase(), { spacing: '1.5' });
            let y0 = 14;

            // ---- Lead ----
            const maxAbs = Math.max(2, ...r.diffs.map(Math.abs));
            const A = { top: y0 + 12, h: Math.max(130, Math.min(190, maxAbs * 26)) };
            const yA = d => A.top + A.h / 2 - d * (A.h / 2 - 8) / maxAbs;
            panelTitle(y0, 'Lead');
            for (let d = -maxAbs; d <= maxAbs; d++) {
                const yy = yA(d);
                parts.push(`<line x1="${padL}" x2="${W - padR}" y1="${yy}" y2="${yy}" stroke="${d === 0 ? cream(0.28) : cream(0.05)}" stroke-width="1"/>`);
            }
            label(padL - 8, yA(maxAbs) + 3, '+' + maxAbs, { anchor: 'end' });
            label(padL - 8, yA(0) + 3, '0', { anchor: 'end' });
            label(padL - 8, yA(-maxAbs) + 3, '+' + maxAbs, { anchor: 'end' });
            label(padL + 6, A.top + 10, this.shortName('left') + ' ahead', { fill: cream(0.4), size: 9 });
            label(padL + 6, A.top + A.h - 4, this.shortName('right') + ' ahead', { fill: cream(0.4), size: 9 });

            // The longest run, shaded behind the line
            const best = ['left', 'right'].map(s => r.runs[s] ? { side: s, ...r.runs[s] } : null).filter(Boolean)
                .sort((a, b) => b.length - a.length || a.from - b.from)[0];
            if (best && best.length >= 3) {
                const x1 = x(best.from - 1), x2 = x(best.to);
                parts.push(`<rect x="${x1}" y="${A.top}" width="${x2 - x1}" height="${A.h}" fill="${MD_COLORS[best.side]}" opacity="0.08" rx="4"/>`);
                // Kept clear of the "… ahead" labels at the panel's left edge
                const runX = Math.max(x1 + 36, Math.min(Math.max((x1 + x2) / 2, padL + 150), x2 - 36));
                label(runX, best.side === 'left' ? A.top + A.h - 4 : A.top + 10, `${best.length} in a row`, { anchor: 'middle', fill: cream(0.6), size: 9 });
            }

            // Area between the line and the tie line, red above, blue below
            const area = [`${x(0)},${yA(0)}`, ...r.diffs.map((d, i) => `${x(i)},${yA(d)}`), `${x(N)},${yA(0)}`].join(' ');
            const id = 'flow' + this.matchId;
            parts.push(`<defs>
                <clipPath id="${id}-up"><rect x="0" y="${A.top - 2}" width="${W}" height="${yA(0) - A.top + 2}"/></clipPath>
                <clipPath id="${id}-down"><rect x="0" y="${yA(0)}" width="${W}" height="${A.top + A.h - yA(0) + 2}"/></clipPath>
            </defs>`);
            parts.push(`<polygon points="${area}" fill="${MD_COLORS.left}" opacity="0.16" clip-path="url(#${id}-up)"/>`);
            parts.push(`<polygon points="${area}" fill="${MD_COLORS.right}" opacity="0.16" clip-path="url(#${id}-down)"/>`);

            // Each point's segment in the colour of who won it
            for (let i = 1; i <= N; i++) {
                const side = r.points[i - 1].scoring_side;
                parts.push(`<line x1="${x(i - 1)}" y1="${yA(r.diffs[i - 1])}" x2="${x(i)}" y2="${yA(r.diffs[i])}" stroke="${MD_COLORS[side]}" stroke-width="2" stroke-linecap="round"/>`);
            }
            // Dots: filled for a winner, a ring for the opponent's error, small when not tagged
            const dotR = Math.max(3, Math.min(5, step / 3.2));
            for (let i = 1; i <= N; i++) {
                const p = r.points[i - 1];
                const cx = x(i), cy = yA(r.diffs[i]), color = MD_COLORS[p.scoring_side];
                const kind = this.pointKind(p);
                if (kind === 'winner') {
                    parts.push(`<circle cx="${cx}" cy="${cy}" r="${dotR + 2}" fill="${MD_COLORS.surface}"/><circle cx="${cx}" cy="${cy}" r="${dotR}" fill="${color}"/>`);
                } else if (kind === 'error') {
                    parts.push(`<circle cx="${cx}" cy="${cy}" r="${dotR}" fill="${MD_COLORS.surface}" stroke="${color}" stroke-width="2"/>`);
                } else {
                    parts.push(`<circle cx="${cx}" cy="${cy}" r="2.5" fill="${color}"/>`);
                }
            }
            // The biggest lead each side had, labelled with the score
            for (const side of ['left', 'right']) {
                const lead = r.leads[side];
                if (lead.by >= 2 && lead.at !== null) {
                    const ly = yA(r.diffs[lead.at]) + (side === 'left' ? -10 : 18);
                    label(Math.min(W - padR, Math.max(padL + 14, x(lead.at))), ly, this.scoreAt(lead.at), { anchor: 'middle', fill: cream(0.85), weight: 700 });
                }
            }
            y0 = A.top + A.h + 26;

            // ---- Chance to win ----
            if (r.chance) {
                const B = { top: y0 + (r.decisive ? 28 : 12), h: 92 };
                const yB = c => B.top + (100 - c) / 100 * B.h;
                panelTitle(y0, `${this.shortName('left')}'s chance to win`);
                [100, 50, 0].forEach(c => {
                    parts.push(`<line x1="${padL}" x2="${W - padR}" y1="${yB(c)}" y2="${yB(c)}" stroke="${c === 50 ? cream(0.28) : cream(0.06)}" stroke-width="1"/>`);
                    label(padL - 8, yB(c) + 3, c + '%', { anchor: 'end' });
                });
                const pts = r.chance.map((c, i) => `${x(i)},${yB(c)}`);
                const band = [`${x(0)},${yB(50)}`, ...pts, `${x(N)},${yB(50)}`].join(' ');
                parts.push(`<defs>
                    <clipPath id="${id}-cu"><rect x="0" y="${B.top - 2}" width="${W}" height="${yB(50) - B.top + 2}"/></clipPath>
                    <clipPath id="${id}-cd"><rect x="0" y="${yB(50)}" width="${W}" height="${B.h / 2 + 2}"/></clipPath>
                </defs>`);
                parts.push(`<polygon points="${band}" fill="${MD_COLORS.left}" opacity="0.16" clip-path="url(#${id}-cu)"/>`);
                parts.push(`<polygon points="${band}" fill="${MD_COLORS.right}" opacity="0.16" clip-path="url(#${id}-cd)"/>`);
                parts.push(`<polyline points="${pts.join(' ')}" fill="none" stroke="${cream(0.85)}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>`);
                label(x(0) + 4, yB(r.chance[0]) + (r.chance[0] >= 50 ? -6 : 13), r.chance[0] + '%', { fill: cream(0.75) });
                // Where the winner became the favourite for good: a guide up to a label over the panel
                if (r.decisive) {
                    const sx = x(r.decisive), sy = yB(r.chance[r.decisive]);
                    parts.push(`<line x1="${sx}" x2="${sx}" y1="${B.top - 4}" y2="${sy}" stroke="${MD_COLORS.amber}" stroke-opacity="0.5" stroke-width="1"/>`);
                    parts.push(`<circle cx="${sx}" cy="${sy}" r="5" fill="${MD_COLORS.surface}" stroke="${MD_COLORS.amber}" stroke-width="2"/>`);
                    const anchor = sx > W - 160 ? 'end' : 'start';
                    const text = r.decisive === r.n
                        ? `${this.shortName(r.winner)} only took over on the last point`
                        : `${this.shortName(r.winner)} favourite from ${this.scoreAt(r.decisive)} on`;
                    label(anchor === 'start' ? sx + 6 : sx - 6, B.top - 8, text, { anchor, fill: MD_COLORS.amber, size: 10 });
                }
                y0 = B.top + B.h + 26;
            }

            // ---- Serve and pace ----
            if (r.hasServe || r.hasGaps) {
                panelTitle(y0, r.hasServe && r.hasGaps ? 'Who served · seconds between points' : r.hasServe ? 'Who served' : 'Seconds between points');
                let cy = y0 + 12;
                const w = Math.max(3, Math.min(14, step - 4));
                if (r.hasServe) {
                    label(padL - 8, cy + 6, 'serve', { anchor: 'end', size: 9 });
                    r.servers.forEach((s, k) => {
                        parts.push(`<rect x="${x(k + 1) - w / 2}" y="${cy}" width="${w}" height="7" rx="2" fill="${MD_COLORS[s]}" opacity="0.85"/>`);
                    });
                    cy += 16;
                }
                if (r.hasGaps) {
                    const H = 46;
                    const maxGap = Math.max(1, ...r.gaps);
                    const longest = r.gaps.indexOf(maxGap);
                    label(padL - 8, cy + H, '0 s', { anchor: 'end', size: 9 });
                    label(padL - 8, cy + 8, maxGap + ' s', { anchor: 'end', size: 9 });
                    r.gaps.forEach((g, k) => {
                        const h = Math.max(1.5, g / maxGap * H);
                        parts.push(`<rect x="${x(k + 1) - w / 2}" y="${cy + H - h}" width="${w}" height="${h}" rx="2" fill="${k === longest ? cream(0.75) : cream(0.25)}"/>`);
                    });
                    cy += H;
                }
                y0 = cy + 4;
            }

            // ---- Point numbers ----
            const every = N <= 12 ? 1 : N <= 30 ? 5 : 10;
            for (let i = 1; i <= N; i++) {
                if (i % every === 0 || i === 1 || i === N) {
                    if (i !== N && N - i < every / 2 && i !== 1) continue;
                    label(x(i), y0 + 12, String(i), { anchor: 'middle', size: 9, fill: cream(0.4) });
                }
            }
            const H = y0 + 18;

            host.innerHTML = `<svg width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">${parts.join('')}</svg>`;
            this.flowGeo = { x, step, n: N, top: A.top, bottom: y0, width: W };
        },

        flowPointer(event) {
            const g = this.flowGeo;
            if (!g) return;
            if (event.type === 'pointerdown') {
                this.flowTouch = event.pointerType !== 'mouse';
                this.flowShownBeforeTap = this.flowHover;
            }
            const rect = this.$refs.flow.getBoundingClientRect();
            const mx = event.clientX - rect.left;
            const i = Math.round((mx - g.x(0)) / g.step);
            this.flowHover = Math.min(g.n, Math.max(1, i));
        },

        /** Beside the point, on the side with more room. */
        flowTipStyle() {
            const g = this.flowGeo;
            const at = g.x(this.flowHover);
            const left = at > g.width / 2 ? at - 16 - 230 : at + 16;
            return `left:${Math.max(0, Math.min(g.width - 230, left))}px;top:${g.top}px`;
        },

        /** A click on the chart plays that point in the recording; on a touch screen the first tap shows the point, a second one plays it. */
        flowClick() {
            if (this.flowHover === null) return;
            if (this.flowTouch && this.flowShownBeforeTap !== this.flowHover) return;
            const pt = this.pointTimestamps().find(p => p.number === this.flowHover);
            if (!pt) return;
            this.activePoint = pt.number;
            this.$refs.recording?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            this.seekToPoint(pt.offset);
        },

        // ---------------------------------------------------------------
        // How the points were won
        // ---------------------------------------------------------------

        /** Winners each side hit and errors each side made: every point lands in one row. */
        butterflyRows() {
            const points = this.report?.points || [];
            const count = (side, test) => points.filter(p => test(p, side)).length;
            const other = side => side === 'left' ? 'right' : 'left';
            const isWinner = p => p.point_cause === 'winner' || (!p.point_cause && !!p.shot_type);
            const winner = (shot) => (p, side) => p.scoring_side === side && isWinner(p) && shot(p);
            const error = (type) => (p, side) => p.scoring_side === other(side) && p.point_cause === 'opponent_error' && type(p);
            const untagged = (p, side) => p.scoring_side === side && !p.point_cause && !p.shot_type;

            const defs = [
                { key: 'winners', label: 'Winners hit', group: true, test: winner(() => true) },
                { key: 'fh', label: 'forehand', test: winner(p => p.shot_type === 'forehand') },
                { key: 'bh', label: 'backhand', test: winner(p => p.shot_type === 'backhand') },
                { key: 'wx', label: 'shot not tagged', test: winner(p => !p.shot_type) },
                { key: 'errors', label: 'Errors made', group: true, test: error(() => true) },
                { key: 'net', label: 'into the net', test: error(p => p.error_type === 'net') },
                { key: 'long', label: 'long or wide', test: error(p => p.error_type === 'long_wide') },
                { key: 'ex', label: 'kind not tagged', test: error(p => !p.error_type) },
                { key: 'untagged', label: 'Points not tagged', group: true, test: untagged },
            ];
            return defs.map(d => ({ key: d.key, label: d.label, group: !!d.group, left: count('left', d.test), right: count('right', d.test) }))
                .filter(row => row.left + row.right > 0);
        },

        butterflyMax() {
            return Math.max(1, ...this.butterflyRows().map(row => Math.max(row.left, row.right)));
        },

        /** The luck and serve tags on the points a side won. */
        pointFlags(side) {
            const won = (this.report?.points || []).filter(p => p.scoring_side === side);
            return [
                ['serve_point', 'on serve'],
                ['net_edge', 'net edge'],
                ['table_edge', 'table edge'],
                ['body_hit', 'body hit'],
            ].map(([key, name]) => [won.filter(p => p[key]).length, name])
                .filter(([n]) => n > 0)
                .map(([n, name]) => `${n} ${name}`);
        },

        pct(part, whole) {
            return whole > 0 ? Math.round(100 * part / whole) : 0;
        },

        // ---------------------------------------------------------------
        // Rating ladder: one ELO axis, both moves, the players around them
        // ---------------------------------------------------------------

        ladder() {
            if (this.ladderCache !== undefined) return this.ladderCache;
            const m = this.match;
            const field = m?.elo_field;
            const e = m?.elo_changes;
            if (!m || m.mode !== '1v1' || !Array.isArray(field) || !e?.left || !e?.right) {
                return this.ladderCache = null;
            }
            const move = { left: { before: e.left.before, after: e.left.after }, right: { before: e.right.before, after: e.right.after } };
            const values = [move.left.before, move.left.after, move.right.before, move.right.after];
            const lo = Math.min(...values), hi = Math.max(...values);

            // Around them: everyone within 30 of their range, plus the next one above and below
            const reach = 30;
            const near = field.filter(p => p.elo >= lo - reach && p.elo <= hi + reach)
                .sort((a, b) => Math.abs(a.elo - (lo + hi) / 2) - Math.abs(b.elo - (lo + hi) / 2))
                .slice(0, 8);
            const above = field.filter(p => p.elo > hi + reach).sort((a, b) => a.elo - b.elo)[0];
            const below = field.filter(p => p.elo < lo - reach).sort((a, b) => b.elo - a.elo)[0];
            const shown = [...near, above, below].filter(Boolean);

            const other = side => side === 'left' ? 'right' : 'left';
            const rank = (side, when) => {
                const mine = move[side][when], theirs = move[other(side)][when];
                return 1 + field.filter(p => p.elo > mine).length + (theirs > mine ? 1 : 0);
            };
            const moves = {};
            for (const side of ['left', 'right']) {
                const { before, after } = move[side];
                const opp = move[other(side)];
                const people = [...field.map(p => ({ name: p.name, before: p.elo, after: p.elo })), { name: this.sideName(other(side)), ...opp }];
                const names = after > before
                    ? people.filter(p => p.before > before && p.after < after).map(p => p.name)
                    : people.filter(p => p.before < before && p.after > after).map(p => p.name);
                const list = names.length > 3 ? names.slice(0, 3).join(', ') + ` and ${names.length - 3} more` : names.join(', ').replace(/, ([^,]*)$/, ' and $1');
                moves[side] = { names, text: names.length ? (after > before ? `Went past ${list}` : `Fell behind ${list}`) : '' };
            }

            return this.ladderCache = {
                move, shown, moves, size: field.length + 2,
                rank: { left: { before: rank('left', 'before'), after: rank('left', 'after') }, right: { before: rank('right', 'before'), after: rank('right', 'after') } },
            };
        },

        rankText(side) {
            const l = this.ladder();
            if (!l) return '';
            const { before, after } = l.rank[side];
            return before === after
                ? `#${after} of ${l.size} on the leaderboard, unchanged`
                : `#${before} → #${after} of ${l.size} on the leaderboard`;
        },

        ladderAria() {
            const l = this.ladder();
            if (!l) return '';
            return ['left', 'right'].map(s => `${this.sideName(s)} ${l.move[s].before} to ${l.move[s].after}`).join(', ')
                + '; around them: ' + l.shown.map(p => `${p.name} ${p.elo}`).join(', ');
        },

        renderLadder() {
            const host = this.$refs.ladder;
            const l = this.ladder();
            if (!host || !l) return;
            const W = Math.max(280, host.clientWidth);
            const cream = (a) => `rgba(245,236,214,${a})`;
            const values = [...l.shown.map(p => p.elo), l.move.left.before, l.move.left.after, l.move.right.before, l.move.right.after];
            const lo = Math.min(...values), hi = Math.max(...values);
            const pad = Math.max(6, (hi - lo) * 0.06);
            const top = 22, H = Math.max(260, Math.min(440, l.shown.length * 32 + 150)), bottom = H - 14;
            const y = v => top + (hi + pad - v) / (hi - lo + 2 * pad) * (bottom - top);
            const axisX = 132, lane = { left: axisX - 46, right: axisX - 22 };
            const labelX = axisX + 22, eloX = labelX + 36, nameX = eloX + 48;
            // Rank after the match: everyone in the field plus the two players
            const field = this.match.elo_field;
            const rankAfter = elo => 1 + field.filter(p => p.elo > elo).length
                + ['left', 'right'].filter(s => l.move[s].after > elo).length;
            const parts = [];
            const text = (tx, ty, content, opts = {}) => parts.push(
                `<text x="${tx}" y="${ty}" fill="${opts.fill || cream(0.55)}" font-family="${opts.mono === false ? 'Bricolage Grotesque, sans-serif' : 'JetBrains Mono, monospace'}" font-size="${opts.size || 14}" text-anchor="${opts.anchor || 'start'}" ${opts.weight ? `font-weight="${opts.weight}"` : ''}>${mdEscape(content)}</text>`);

            parts.push(`<line x1="${axisX}" x2="${axisX}" y1="${top}" y2="${bottom}" stroke="${cream(0.18)}" stroke-width="1"/>`);

            // Labels on the right: the other players, then the two after the match (dodged apart)
            const items = [
                ...l.shown.map(p => ({ elo: p.elo, name: p.name, side: null })),
                ...['left', 'right'].map(s => ({ elo: l.move[s].after, name: this.sideName(s), side: s })),
            ];
            const placed = mdDodge(items.map(it => y(it.elo)), 22, top + 6, bottom - 4);
            items.forEach((it, k) => {
                const ty = y(it.elo), ly = placed[k];
                if (it.side) {
                    parts.push(`<circle cx="${axisX}" cy="${ty}" r="5" fill="${MD_COLORS[it.side]}" stroke="${MD_COLORS.surface}" stroke-width="2"/>`);
                } else {
                    parts.push(`<line x1="${axisX - 5}" x2="${axisX + 5}" y1="${ty}" y2="${ty}" stroke="${cream(0.5)}" stroke-width="1.5"/>`);
                }
                parts.push(`<path d="M${axisX + 7},${ty} L${labelX - 6},${ly}" stroke="${cream(0.14)}" stroke-width="1" fill="none"/>`);
                const delta = it.side ? ' ' + this.signed(l.move[it.side].after - l.move[it.side].before) : '';
                const rank = it.side ? l.rank[it.side].after : rankAfter(it.elo);
                text(labelX, ly + 5, '#' + rank, { fill: it.side ? cream(0.95) : cream(0.4), weight: it.side ? 700 : null });
                text(eloX, ly + 5, it.elo + '', { fill: it.side ? cream(0.95) : cream(0.55), weight: it.side ? 700 : null });
                text(nameX, ly + 5, it.name + delta, { mono: false, size: 16, fill: it.side ? cream(0.95) : cream(0.7), weight: it.side ? 700 : null });
            });

            // The two moves: an arrow each, from before to after, in its own lane
            const befores = ['left', 'right'].map(s => y(l.move[s].before));
            const beforeLabels = mdDodge(befores, 18, top + 6, bottom - 4);
            ['left', 'right'].forEach((s, k) => {
                const x = lane[s], y1 = y(l.move[s].before), y2 = y(l.move[s].after);
                const up = y2 < y1, color = MD_COLORS[s];
                parts.push(`<line x1="${x}" x2="${axisX}" y1="${y2}" y2="${y2}" stroke="${cream(0.14)}" stroke-width="1"/>`);
                parts.push(`<circle cx="${x}" cy="${y1}" r="3.5" fill="${MD_COLORS.surface}" stroke="${color}" stroke-width="2"/>`);
                if (Math.abs(y2 - y1) > 8) {
                    const tip = up ? y2 + 2 : y2 - 2, base = up ? y2 + 9 : y2 - 9;
                    parts.push(`<line x1="${x}" x2="${x}" y1="${y1 + (up ? -4 : 4)}" y2="${base}" stroke="${color}" stroke-width="2.5" stroke-linecap="round"/>`);
                    parts.push(`<path d="M${x - 5},${base} L${x},${tip} L${x + 5},${base} Z" fill="${color}"/>`);
                }
                const by = beforeLabels[k];
                parts.push(`<circle cx="6" cy="${by}" r="4" fill="${color}"/>`);
                parts.push(`<path d="M76,${by} L${x - 6},${y1}" stroke="${color}" stroke-opacity="0.45" stroke-width="1" fill="none"/>`);
                text(16, by + 5, '#' + l.rank[s].before, { fill: cream(0.85), size: 13, weight: 700 });
                text(42, by + 5, l.move[s].before + '', { fill: cream(0.55), size: 13 });
            });
            text(4, top - 8, 'Before', { fill: cream(0.45), size: 12, mono: false });
            text(labelX, top - 8, 'After', { fill: cream(0.45), size: 12, mono: false });

            host.innerHTML = `<svg width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">${parts.join('')}</svg>`;
        },

        // ---------------------------------------------------------------
        // Recording: angles, clips, the point list
        // ---------------------------------------------------------------

        participants() {
            const m = this.match;
            if (!m) return [];
            const out = [];
            const seen = new Set();
            const add = (id, name) => {
                if (!id || seen.has(id)) return;
                seen.add(id);
                out.push({ id, name: name || ('Player #' + id) });
            };
            add(m.player_left_id, m.player_left?.name);
            add(m.player_right_id, m.player_right?.name);
            add(m.team_left_player2_id, m.team_left_player2?.name);
            add(m.team_right_player2_id, m.team_right_player2?.name);
            return out;
        },

        markClipTime(which) {
            const t = this.mainTime();
            if (t === null) return;
            const rounded = Math.max(0, Math.round(t * 10) / 10);
            if (which === 'start') this.clipStart = rounded;
            else this.clipEnd = rounded;
        },

        hasWideVideo() {
            return !!this.match?.recording?.wide_video_url;
        },

        /** What's on screen: the main angle unless the match has a wide one. */
        shownAngle() {
            return this.hasWideVideo() ? this.angle : 'main';
        },

        /** How much later the wide video starts than the main one, in seconds: wide time = main time - offset. */
        wideOffset() {
            return (this.match?.recording?.wide_offset_ms || 0) / 1000;
        },

        /** The video you drive (controls, sound); the other follows it. Side by side, the main one. */
        leaderVideo() {
            return document.getElementById(this.shownAngle() === 'wide' ? 'matchVideoWide' : 'matchVideo');
        },

        followerVideo() {
            return document.getElementById(this.shownAngle() === 'wide' ? 'matchVideo' : 'matchVideoWide');
        },

        /** Where the match video is, in the main video's time (clips and the timeline count in it). */
        mainTime() {
            const leader = this.leaderVideo();
            if (!leader) return null;
            return leader.id === 'matchVideoWide' ? leader.currentTime + this.wideOffset() : leader.currentTime;
        },

        seekMain(seconds) {
            const leader = this.leaderVideo();
            if (!leader) return;
            this.placeAt(leader, seconds);
            leader.play().catch(() => {});
        },

        /** Puts a video at a moment given in the main video's time. */
        placeAt(video, mainSeconds) {
            video.currentTime = Math.max(0, video.id === 'matchVideoWide' ? mainSeconds - this.wideOffset() : mainSeconds);
        },

        /** The angle shown alone picks up where the one on screen was. */
        setAngle(angle) {
            const before = this.leaderVideo();
            const wasPlaying = before && !before.paused;
            const at = this.mainTime();
            this.angle = angle;
            try {
                localStorage.setItem('ping_pong_angle', angle);
            } catch (e) {
                // Not remembered, still switched
            }
            this.applyAngleRoles();

            const leader = this.leaderVideo();
            if (leader && leader !== before) {
                before?.pause();
                if (at !== null) this.placeAt(leader, at);
                if (wasPlaying) leader.play().catch(() => {});
            }
            this.syncFollower(true);
        },

        /** The leader gets the controls and the sound; the follower is silent. */
        applyAngleRoles() {
            const leader = this.leaderVideo();
            const follower = this.followerVideo();
            if (leader) {
                leader.controls = true;
                leader.muted = false;
            }
            if (follower) {
                follower.controls = false;
                follower.muted = true;
            }
        },

        /** Once both videos exist: the follower copies the leader's play, pause, seek and speed, and is nudged back when it drifts. */
        setupAngles() {
            const main = document.getElementById('matchVideo');
            const wide = document.getElementById('matchVideoWide');
            if (!main || !wide || this.angleSyncTimer) return;

            for (const video of [main, wide]) {
                for (const event of ['play', 'pause', 'seeked', 'ratechange']) {
                    video.addEventListener(event, () => video === this.leaderVideo() && this.syncFollower(true));
                }
            }
            this.angleSyncTimer = setInterval(() => this.syncFollower(false), 500);
            this.applyAngleRoles();
            this.syncFollower(true);
        },

        /** Side by side, keeps the follower on the leader's moment; otherwise it's out of sight and stays paused. */
        syncFollower(jump) {
            const leader = this.leaderVideo();
            const follower = this.followerVideo();
            if (!leader || !follower || follower.readyState < 1) return;

            if (this.shownAngle() !== 'both') {
                if (!follower.paused) follower.pause();
                return;
            }

            const offset = leader.id === 'matchVideo' ? -this.wideOffset() : this.wideOffset();
            const target = Math.max(0, leader.currentTime + offset);
            const drift = follower.currentTime - target;

            if (jump || Math.abs(drift) > 0.3) {
                follower.currentTime = target;
                follower.playbackRate = leader.playbackRate;
            } else if (Math.abs(drift) > 0.04) {
                follower.playbackRate = leader.playbackRate * (drift > 0 ? 0.9 : 1.1);
            } else {
                follower.playbackRate = leader.playbackRate;
            }

            if (leader.paused !== follower.paused) {
                leader.paused ? follower.pause() : follower.play().catch(() => {});
            }
        },

        formatSeconds(s) {
            s = Number(s) || 0;
            const m = Math.floor(s / 60);
            const sec = Math.floor(s % 60);
            return m + ':' + String(sec).padStart(2, '0');
        },

        // Polls until the video archive's run on this match's video is over (or there is none).
        async loadBallStats() {
            try {
                const res = await fetch(`${this.API}/matches/${this.matchId}/stats`);
                this.ballStats = await res.json();
            } catch (err) {
                this.ballStats = { state: 'unavailable' };
            }
            if (['pending', 'running', 'cancelling'].includes(this.ballStats.state)) {
                setTimeout(() => this.loadBallStats(), 3000);
            }
        },

        // Only these for now; the archive sends more rows than the page shows
        ballStatCards() {
            const rows = Object.fromEntries(this.ballStats.stats || []);
            const longest = rows['Longest rally (bounce pairs)'];
            return [
                { label: 'Average speed', value: rows['Average speed (km/h)'], unit: ' km/h' },
                { label: 'Top speed', value: rows['Max speed (km/h)'], unit: ' km/h' },
                { label: 'Longest rally', value: longest, unit: longest === 1 ? ' shot' : ' shots' },
            ].filter(card => card.value !== undefined)
                .map(card => ({ label: card.label, value: card.value + card.unit }));
        },

        hasBallStats() {
            return this.ballStats.state === 'done' && (this.ballStatCards().length > 0 || this.ballStats.bounces?.length > 0);
        },

        // Same picture as the archive's run page (labeler/index.html drawHeatmap): a Gaussian blob per bounce on the
        // table seen from above, left/right as in the video, camera side at the bottom.
        drawBounceHeatmap(c) {
            const pts = this.ballStats.bounces, [L, W] = this.ballStats.table_m;
            const g = c.getContext('2d'), s = 200, pad = 12;  // s: px per metre
            const w = Math.round(L * s), h = Math.round(W * s), sig = 0.08 * s, R = Math.ceil(3 * sig);
            c.width = w + 2 * pad; c.height = h + 2 * pad;
            const dens = new Float32Array(w * h);
            for (const [X, Y] of pts) {  // only within 3 sigma
                const cx = X * s, cy = Y * s;
                for (let y = Math.max(0, Math.floor(cy - R)); y < Math.min(h, cy + R); y++)
                    for (let x = Math.max(0, Math.floor(cx - R)); x < Math.min(w, cx + R); x++)
                        dens[y * w + x] += Math.exp(-((x - cx) ** 2 + (y - cy) ** 2) / (2 * sig * sig));
            }
            let max = 0; for (const v of dens) if (v > max) max = v;
            const img = g.createImageData(w, h), table = [27, 79, 138];
            for (let n = 0; n < dens.length; n++) {  // table blue -> yellow -> red with density
                const v = dens[n] / max, a = Math.min(1, v * 2), heat = [255, 255 * (1 - v), 0];
                for (let k = 0; k < 3; k++) img.data[4 * n + k] = table[k] * (1 - a) + heat[k] * a;
                img.data[4 * n + 3] = 255;
            }
            g.putImageData(img, pad, pad);
            g.strokeStyle = 'white'; g.lineWidth = 2; g.strokeRect(pad + 1, pad + 1, w - 2, h - 2);
            g.beginPath(); g.moveTo(pad + w / 2, pad); g.lineTo(pad + w / 2, pad + h); g.lineWidth = 3; g.stroke();  // net
            g.beginPath(); g.moveTo(pad, pad + h / 2); g.lineTo(pad + w, pad + h / 2); g.lineWidth = 1; g.stroke();  // centre line
            g.fillStyle = 'rgba(255,255,255,0.6)';
            for (const [X, Y] of pts) { g.beginPath(); g.arc(pad + X * s, pad + Y * s, 2, 0, 2 * Math.PI); g.fill(); }
        },

        ballStatsMessage() {
            const s = this.ballStats;
            if (s.state === 'pending') return 'Uploading the match video…';
            if (s.state === 'running') return 'Processing the match video: ' + s.stage + (s.total ? ' ' + Math.round(100 * s.done / s.total) + '%' : '') + '…';
            if (s.state === 'cancelling' || s.state === 'cancelled') return 'Stats processing was cancelled.';
            if (s.state === 'error') return 'Stats processing failed.';
            if (s.state === 'done') return 'No ball stats came out of this video.';
            return 'Ball stats are unavailable right now.';
        },

        async loadClips() {
            if (!this.match?.recording?.id && !this.matchId) return;
            try {
                const res = await fetch(`${this.API}/clips?match_id=${this.matchId}`);
                if (res.ok) {
                    this.clips = await res.json();
                }
            } catch (err) {
                console.error('Error loading clips:', err);
            }
        },

        async createClip() {
            if (this.savingClip) return;
            this.clipMessage = '';
            this.clipError = false;

            const recordingId = this.match?.recording?.id;
            const start = parseFloat(this.clipStart);
            const end = parseFloat(this.clipEnd);
            const playerId = parseInt(this.clipPlayerId, 10);

            if (!recordingId) {
                this.clipError = true;
                this.clipMessage = 'Recording not available.';
                return;
            }
            if (isNaN(start) || isNaN(end) || end <= start) {
                this.clipError = true;
                this.clipMessage = 'End time must be greater than start time.';
                return;
            }
            if (!playerId) {
                this.clipError = true;
                this.clipMessage = 'Pick which player this clip belongs to.';
                return;
            }

            this.savingClip = true;
            try {
                const res = await fetch(`${this.API}/clips`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        recording_id: recordingId,
                        player_id: playerId,
                        start,
                        end,
                    }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const msg = data.error
                        || (data.errors ? Object.values(data.errors).flat().join(' ') : null)
                        || 'Failed to save clip.';
                    this.clipError = true;
                    this.clipMessage = msg;
                } else {
                    this.clipError = false;
                    this.clipMessage = 'Clip saved for ' + (data.player_name || 'player') + '.';
                    this.clipStart = '';
                    this.clipEnd = '';
                    await this.loadClips();
                    setTimeout(() => { if (!this.clipError) this.clipMessage = ''; }, 4000);
                }
            } catch (err) {
                console.error('Error saving clip:', err);
                this.clipError = true;
                this.clipMessage = 'Network error while saving clip.';
            } finally {
                this.savingClip = false;
            }
        },

        async deleteClip(id) {
            if (!confirm('Delete this clip?')) return;
            try {
                const res = await fetch(`${this.API}/clips/${id}`, { method: 'DELETE' });
                if (res.ok) {
                    this.clips = this.clips.filter(c => c.id !== id);
                }
            } catch (err) {
                console.error('Error deleting clip:', err);
            }
        },

        pointTimestamps() {
            const points = this.match?.points || [];
            const recStart = this.match?.recording?.created_at;
            if (!recStart || points.length === 0) return [];
            const recTime = new Date(recStart).getTime();
            return points.map(p => {
                const ptTime = new Date(p.created_at).getTime();
                const offset = Math.max(0, (ptTime - recTime) / 1000);
                const mins = Math.floor(offset / 60);
                const secs = Math.floor(offset % 60);
                return {
                    number: p.point_number,
                    side: p.scoring_side,
                    scoreLeft: p.left_score_after,
                    scoreRight: p.right_score_after,
                    how: this.howText(p),
                    offset,
                    label: mins + ':' + String(secs).padStart(2, '0'),
                };
            });
        },

        seekToPoint(offset) {
            this.seekMain(offset - 10);
        },

        // ---------------------------------------------------------------
        // Names, results, ELO
        // ---------------------------------------------------------------

        /** A side's name: the player, or both of the team in doubles. */
        sideName(side) {
            const m = this.match;
            if (!m) return '';
            const first = m['player_' + side]?.name || '?';
            if (m.mode === '2v2') return first + ' & ' + (m['team_' + side + '_player2']?.name || '?');
            return first;
        },

        /** The first player's name only (chart labels). */
        shortName(side) {
            return this.match?.['player_' + side]?.name || '?';
        },

        winnerSide() {
            const m = this.match;
            if (!m || !m.winner_id) return null;
            return m.winner_id === m.player_left_id ? 'left' : 'right';
        },

        signed(n) {
            return (n > 0 ? '+' : n < 0 ? '−' : '±') + Math.abs(n);
        },

        loserSide() {
            const w = this.winnerSide();
            return w === 'left' ? 'right' : w === 'right' ? 'left' : null;
        },

        /** Date, length and kind of match, in one line. */
        metaLine() {
            const m = this.match;
            const parts = [this.formattedDate()];
            if (m.duration && !m.logged_at) parts.push(this.durationText());
            parts.push(m.mode === '2v2' ? 'Doubles' : 'Singles');
            return parts.filter(Boolean).join('  ·  ');
        },

        durationText() {
            const s = Number(this.match?.duration) || 0;
            const minutes = Math.floor(s / 60), seconds = s % 60;
            return minutes ? `${minutes} min ${seconds} s` : `${seconds} s`;
        },

        /** Who decided it, from the winner's tagged points: their winners, or the loser's errors. */
        verdictSentence() {
            const a = this.match?.result_attribution;
            if (!a) return '';
            if (a.verdict === 'won') {
                const name = a.player?.name || this.sideName(this.winnerSide());
                return `Won by ${name}: ${a.earned} of the ${a.tagged} tagged points ${name} got were winners.`;
            }
            if (a.verdict === 'lost') {
                const name = a.player?.name || this.sideName(this.loserSide());
                return `Lost by ${name}: ${a.gift} of the ${a.tagged} tagged points the winner got were ${name}'s errors.`;
            }
            return 'Hard-fought: neither winners nor errors decided it.';
        },

        /** The streak bonuses inside a side's ELO change. */
        bonusText(side) {
            const parts = [];
            if (this.streakBonus(side) > 0) parts.push(`+${this.streakBonus(side)} streak`);
            if (this.streakBreakerBonus(side) > 0) parts.push(`+${this.streakBreakerBonus(side)} streak breaker`);
            return parts.length ? 'incl. ' + parts.join(', ') : '';
        },

        formattedDate() {
            if (!this.match?.ended_at) return '';
            return new Date(this.match.ended_at).toLocaleDateString(undefined, {
                weekday: 'long', month: 'short', day: 'numeric', year: 'numeric',
                hour: '2-digit', minute: '2-digit',
            });
        },

        eloBefore(side) {
            const elo = this.match?.elo_changes?.[side];
            if (!elo) return '-';
            return elo.team_avg_before ?? elo.before ?? '-';
        },

        eloAfter(side) {
            const elo = this.match?.elo_changes?.[side];
            if (!elo) return '-';
            return elo.team_avg_after ?? elo.after ?? '-';
        },

        eloChange(side) {
            const elo = this.match?.elo_changes?.[side];
            if (!elo) return 0;
            const base = elo.change ?? ((elo.after ?? 0) - (elo.before ?? 0));
            return base + (elo.streak_bonus ?? 0) + (elo.streak_breaker_bonus ?? 0);
        },

        streakBonus(side) {
            return this.match?.elo_changes?.[side]?.streak_bonus ?? 0;
        },

        streakBreakerBonus(side) {
            return this.match?.elo_changes?.[side]?.streak_breaker_bonus ?? 0;
        },
    };
}
</script>
</div>{{-- /pph-stage --}}
@endsection
