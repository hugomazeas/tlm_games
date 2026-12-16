{{--
    The live picture, for the watch page and the embed: the two cameras (one big with the other
    inset, side by side, or one alone; see pingPongLiveAngles), and over them the score bug,
    fed by pingPongScoreSync so it changes when the video gets to the point.
    Without video yet, a big scoreboard in its place. Plain CSS: the embed has no Tailwind.

    $mainId, $wideId: the two <video> ids. $full: the watch page's extras (sound button,
    ELO stakes, avatars); the embed instead shows its LIVE chip and camera picker over the picture.
--}}
@php($full = $full ?? false)
@once
<style>
    .lv-stage { position: relative; container-type: size; display: grid; place-items: center; width: 100%; height: 100%; min-height: 0; --ar: 1.7778; }
    .lv-stage.is-split { --ar: 3.5556; }
    .lv-frame { position: relative; container-type: inline-size; width: min(100cqw, calc(100cqh * var(--ar))); aspect-ratio: var(--ar); background: #000; overflow: hidden; display: flex; font-family: 'Bricolage Grotesque', system-ui, sans-serif; }
    @media (max-width: 767px) {
        .lv-stage.is-split { --ar: 0.8889; }
        .lv-stage.is-split .lv-frame { flex-direction: column; }
        .lv-stage.lv-fluid { height: auto; aspect-ratio: var(--ar); }
    }

    /* Feeds. "off" stays drawn behind the big one: a hidden video can be paused by the browser, and the main one is the clock and the sound. */
    .lv-feed { position: absolute; inset: 0; background: #000; overflow: hidden; }
    .lv-feed[data-role="big"] { z-index: 2; }
    .lv-feed[data-role="off"] { z-index: 0; opacity: 0; pointer-events: none; }
    .lv-feed[data-role="small"] { z-index: 4; inset: auto; right: 1.6%; bottom: 2.6%; width: 25%; aspect-ratio: 16 / 9; border-radius: 0.8cqw; outline: 2px solid rgba(245, 236, 214, 0.85); box-shadow: 0 1cqw 3cqw rgba(0, 0, 0, 0.6); cursor: pointer; transition: transform 0.2s; }
    .lv-feed[data-role="small"]:hover { transform: scale(1.03); }
    .corner-bl .lv-feed[data-role="small"] { right: auto; left: 1.6%; }
    .corner-tl .lv-feed[data-role="small"] { right: auto; left: 1.6%; bottom: auto; top: 2.6%; }
    .corner-tr .lv-feed[data-role="small"] { bottom: auto; top: 2.6%; }
    .lv-feed[data-role="half"] { position: relative; inset: auto; flex: 1 1 0; min-width: 0; min-height: 0; z-index: 1; }
    .lv-feed[data-role="half"] + .lv-feed[data-role="half"] { border-left: 2px solid #06081b; }
    @media (max-width: 767px) { .lv-feed[data-role="half"] + .lv-feed[data-role="half"] { border-left: 0; border-top: 2px solid #06081b; } }
    .lv-video { display: block; width: 100%; height: 100%; object-fit: contain; background: #000; }
    .lv-mirror { transform: scaleX(-1); }
    .lv-tag { position: absolute; left: 0.8cqw; bottom: 0.8cqw; z-index: 1; padding: 0.2em 0.6em; border-radius: 4px; background: rgba(6, 8, 27, 0.75); color: rgba(245, 236, 214, 0.8); font: 700 clamp(8px, 0.75cqw, 12px) / 1.4 'JetBrains Mono', monospace; letter-spacing: 0.18em; text-transform: uppercase; pointer-events: none; }
    .lv-wait { position: absolute; inset: 0; display: grid; place-items: center; color: rgba(245, 236, 214, 0.45); font: 700 clamp(8px, 0.8cqw, 12px) 'JetBrains Mono', monospace; letter-spacing: 0.2em; text-transform: uppercase; }
    .lv-inset-tools { position: absolute; top: 0.5cqw; right: 0.5cqw; z-index: 2; display: flex; gap: 0.4cqw; opacity: 0; transition: opacity 0.15s; }
    .lv-feed:hover .lv-inset-tools { opacity: 1; }
    @media (hover: none) { .lv-inset-tools { opacity: 1; } }
    .lv-inset-tools button { width: clamp(22px, 2cqw, 30px); height: clamp(22px, 2cqw, 30px); border: 0; border-radius: 50%; background: rgba(6, 8, 27, 0.8); color: #f5ecd6; cursor: pointer; font-size: clamp(11px, 1cqw, 15px); line-height: 1; }
    .lv-inset-tools button:hover { background: #f5ecd6; color: #06081b; }

    /* The score bug: top centre, the one band the wide angle leaves free. */
    .lv-bug { position: absolute; z-index: 6; top: 1.8cqw; left: 50%; transform: translateX(-50%); display: flex; flex-direction: column; align-items: center; gap: 0.5cqw; pointer-events: none; max-width: 92%; }
    .lv-bug-row { display: flex; align-items: stretch; background: rgba(6, 8, 27, 0.88); border: 1px solid rgba(245, 236, 214, 0.14); border-radius: 0.7cqw; overflow: hidden; box-shadow: 0 0.6cqw 2.4cqw rgba(0, 0, 0, 0.5); }
    .lv-side { display: flex; align-items: center; gap: 0.8cqw; padding: 0 1.3cqw; width: 19cqw; min-width: 0; }
    .lv-side.is-left { border-left: 0.45cqw solid #ff5a4a; justify-content: flex-end; text-align: right; }
    .lv-side.is-right { border-right: 0.45cqw solid #3ec8ff; }
    .lv-who { display: flex; flex-direction: column; min-width: 0; }
    .lv-side.is-left .lv-who { align-items: flex-end; }
    .lv-name { max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #f5ecd6; font-weight: 800; text-transform: uppercase; letter-spacing: 0.02em; font-size: clamp(10px, 1.45cqw, 24px); line-height: 1.15; }
    .lv-stake { color: rgba(245, 236, 214, 0.55); font: 500 clamp(8px, 0.8cqw, 13px) / 1.3 'JetBrains Mono', monospace; letter-spacing: 0.06em; white-space: nowrap; }
    .lv-stake b { color: #9be7c4; font-weight: 700; }
    .lv-stake i { color: #ff8a7d; font-style: normal; }
    .lv-serve { flex: none; width: max(6px, 0.75cqw); height: max(6px, 0.75cqw); border-radius: 50%; background: #ffd166; box-shadow: 0 0 0.9cqw #ffd166; opacity: 0; transition: opacity 0.3s; }
    .lv-serve.on { opacity: 1; }
    .lv-score { display: flex; background: #f5ecd6; color: #06081b; }
    .lv-digit { font-family: 'Anton', sans-serif; font-size: clamp(18px, 3.1cqw, 54px); line-height: 1; padding: 0.55cqw 1cqw 0.45cqw; min-width: 4.6cqw; text-align: center; font-variant-numeric: tabular-nums; animation: lvPop 0.9s ease-out; }
    .lv-digit.is-left { box-shadow: inset 0 -0.35cqw 0 #ff5a4a; }
    .lv-digit.is-right { box-shadow: inset 0 -0.35cqw 0 #3ec8ff; border-left: 1px solid rgba(6, 8, 27, 0.2); }
    @keyframes lvPop { 0% { background: #ffd166; transform: translateY(-12%); } 35% { background: #ffd166; transform: none; } 100% { background: transparent; } }
    .lv-moment { display: inline-flex; align-items: center; gap: 0.7em; padding: 0.35em 0.9em; border-radius: 999px; background: rgba(6, 8, 27, 0.88); border: 1px solid rgba(245, 236, 214, 0.14); color: #f5ecd6; font: 700 clamp(8px, 0.9cqw, 14px) / 1.3 'JetBrains Mono', monospace; letter-spacing: 0.16em; text-transform: uppercase; white-space: nowrap; animation: lvIn 0.4s ease-out; }
    .lv-moment .dot { width: 0.6em; height: 0.6em; border-radius: 50%; background: #ffd166; }
    .lv-moment.left .dot { background: #ff5a4a; }
    .lv-moment.right .dot { background: #3ec8ff; }
    .lv-moment.is-point, .lv-moment.is-deuce { background: #ffd166; color: #06081b; border-color: #ffd166; }
    .lv-moment.is-final { background: #f5ecd6; color: #06081b; border-color: #f5ecd6; font-size: clamp(10px, 1.15cqw, 18px); }
    .lv-moment .elo { color: #1f8a5b; }
    .lv-moment .elo.down { color: #c2412f; }
    @keyframes lvIn { from { opacity: 0; transform: translateY(-30%); } to { opacity: 1; transform: none; } }

    /* Watch page on a phone: the picture is too small for the bug, so the score sits under it. */
    .lv-board { display: none; }
    @media (max-width: 767px) {
        .lv-fluid .lv-bug { display: none; }
        .lv-board { display: flex; flex-direction: column; gap: 8px; padding: 10px 14px 12px; background: #06081b; border-bottom: 1px solid rgba(245, 236, 214, 0.1); }
        .lv-board-row { display: grid; grid-template-columns: 4px minmax(0, 1fr) auto auto; align-items: center; gap: 10px; }
        .lv-board-row .bar { align-self: stretch; border-radius: 2px; background: #ff5a4a; }
        .lv-board-row.is-right .bar { background: #3ec8ff; }
        .lv-board-row .name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #f5ecd6; font-weight: 800; font-size: 17px; text-transform: uppercase; }
        .lv-board-row .lv-serve { width: 8px; height: 8px; }
        .lv-board-row .pts { font: 400 34px / 1 'Anton', sans-serif; color: #f5ecd6; min-width: 1.4em; text-align: right; font-variant-numeric: tabular-nums; }
        .lv-board .lv-moment { align-self: flex-start; font-size: 10px; }
    }

    /* No video yet: the score alone, big. */
    .lv-scoreonly { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2.5cqh; padding: 4cqh 4cqw; color: #f5ecd6; font-family: 'Bricolage Grotesque', system-ui, sans-serif; overflow: auto; }
    .lv-so-row { display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); align-items: center; gap: 4cqw; width: min(100%, 1100px); }
    .lv-so-side { display: flex; flex-direction: column; align-items: center; gap: 1.2cqh; min-width: 0; text-align: center; }
    .lv-so-name { max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-family: 'Anton', sans-serif; text-transform: uppercase; letter-spacing: 0.02em; font-size: clamp(20px, 3.4cqw, 46px); line-height: 1.05; }
    .lv-so-side.is-left .lv-so-name { color: #ff5a4a; }
    .lv-so-side.is-right .lv-so-name { color: #3ec8ff; }
    .lv-so-serve { font: 700 clamp(9px, 0.9cqw, 12px) 'JetBrains Mono', monospace; letter-spacing: 0.22em; color: #ffd166; text-transform: uppercase; }
    .lv-so-score { display: flex; align-items: center; gap: 2cqw; font-family: 'Anton', sans-serif; font-size: clamp(64px, 14cqw, 200px); line-height: 0.9; font-variant-numeric: tabular-nums; }
    .lv-so-score .sep { color: rgba(245, 236, 214, 0.2); font-size: 0.5em; }
    .lv-so-note { font: 700 clamp(9px, 0.9cqw, 12px) 'JetBrains Mono', monospace; letter-spacing: 0.24em; text-transform: uppercase; color: rgba(245, 236, 214, 0.4); }

    /* The embed's own chrome over the picture. */
    .lv-live { position: absolute; z-index: 6; top: 1.6cqw; left: 1.6cqw; display: inline-flex; align-items: center; gap: 0.5em; padding: 0.35em 0.8em; border-radius: 6px; background: rgba(6, 8, 27, 0.8); color: #fff; font: 700 clamp(9px, 0.9cqw, 13px) 'JetBrains Mono', monospace; letter-spacing: 0.2em; }
    .lv-live::before { content: ''; width: 0.6em; height: 0.6em; border-radius: 50%; background: #ff5a4a; animation: lvBlink 1.4s infinite; }
    @keyframes lvBlink { 50% { opacity: 0.3; } }
    .lv-overlay-tools { position: absolute; z-index: 7; left: 1.6cqw; bottom: 1.6cqw; display: flex; gap: 0.6cqw; opacity: 0; transition: opacity 0.2s; }
    .lv-frame:hover .lv-overlay-tools { opacity: 1; }
    @media (hover: none) { .lv-overlay-tools { opacity: 0.9; } }

    /* Camera picker (watch page's bar, embed's overlay) */
    .lv-picker { display: inline-flex; align-items: center; gap: 2px; padding: 2px; border-radius: 8px; background: rgba(6, 8, 27, 0.8); border: 1px solid rgba(245, 236, 214, 0.12); }
    .lv-picker button { border: 0; border-radius: 6px; padding: 5px 10px; background: transparent; color: rgba(245, 236, 214, 0.7); cursor: pointer; font: 700 11px 'JetBrains Mono', monospace; letter-spacing: 0.12em; text-transform: uppercase; white-space: nowrap; }
    .lv-picker button:hover { color: #f5ecd6; background: rgba(245, 236, 214, 0.08); }
    .lv-picker button[aria-pressed="true"] { background: #f5ecd6; color: #06081b; }
    .lv-picker .swap { color: #ffd166; }
</style>
@endonce

<div class="lv-stage {{ $full ? 'lv-fluid' : '' }}" :class="'is-' + liveLayout()" x-show="hasVideo">
    <div class="lv-frame" :class="'corner-' + liveView.corner">
        {{-- Wide angle first, so side by side it's on the left. --}}
        <div class="lv-feed" data-feed="wide" :data-role="feedRole('wide')" @click="feedRole('wide') === 'small' && swapFeeds()">
            <video id="{{ $wideId }}" muted autoplay playsinline data-wide-player class="lv-video" @playing="onWidePlaying()"></video>
            <div class="lv-wait" x-show="!widePlaying">Wide camera…</div>
            <span class="lv-tag" x-show="['small', 'half'].includes(feedRole('wide'))">Wide</span>
            <div class="lv-inset-tools" x-show="feedRole('wide') === 'small'">
                <button type="button" @click.stop="swapFeeds()" title="Make it big" aria-label="Make the wide camera big">⤢</button>
                <button type="button" @click.stop="moveInset()" title="Move to another corner" aria-label="Move to another corner">↻</button>
            </div>
        </div>
        {{-- The main camera, mirrored so the left player is on the left like on the scoreboard. --}}
        <div class="lv-feed" data-feed="main" :data-role="feedRole('main')" @click="feedRole('main') === 'small' && swapFeeds()">
            <video id="{{ $mainId }}" muted autoplay playsinline class="lv-video lv-mirror" @timeupdate="applyDueScores()"></video>
            <span class="lv-tag" x-show="['small', 'half'].includes(feedRole('main'))">Corner</span>
            <div class="lv-inset-tools" x-show="feedRole('main') === 'small'">
                <button type="button" @click.stop="swapFeeds()" title="Make it big" aria-label="Make the corner camera big">⤢</button>
                <button type="button" @click.stop="moveInset()" title="Move to another corner" aria-label="Move to another corner">↻</button>
            </div>
        </div>

        {{-- Score bug --}}
        <template x-if="match">
            <div class="lv-bug" data-scorebug>
                <div class="lv-bug-row">
                    <div class="lv-side is-left" data-side="left">
                        <div class="lv-who">
                            <span class="lv-name" x-text="sideName('left')"></span>
                            @if ($full)
                                <span class="lv-stake" data-elo-card="left" x-show="eloOpen && eloPreview && !shownScore()?.complete">
                                    <b x-text="formatDelta(eloPreviewFor(match?.player_left_id, true)?.total ?? 0)"></b> / <i x-text="formatDelta(eloPreviewFor(match?.player_left_id, false)?.total ?? 0)"></i>
                                </span>
                            @endif
                        </div>
                        <span class="lv-serve" :class="servingSide() === 'left' && 'on'"></span>
                    </div>
                    <div class="lv-score">
                        <template x-for="v in [scoreFor('left')]" :key="'l' + v"><span class="lv-digit is-left" x-text="v"></span></template>
                        <template x-for="v in [scoreFor('right')]" :key="'r' + v"><span class="lv-digit is-right" x-text="v"></span></template>
                    </div>
                    <div class="lv-side is-right" data-side="right">
                        <span class="lv-serve" :class="servingSide() === 'right' && 'on'"></span>
                        <div class="lv-who">
                            <span class="lv-name" x-text="sideName('right')"></span>
                            @if ($full)
                                <span class="lv-stake" data-elo-card="right" x-show="eloOpen && eloPreview && !shownScore()?.complete">
                                    <b x-text="formatDelta(eloPreviewFor(match?.player_right_id, true)?.total ?? 0)"></b> / <i x-text="formatDelta(eloPreviewFor(match?.player_right_id, false)?.total ?? 0)"></i>
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
                <template x-if="scoreMoment()">
                    <div class="lv-moment" :class="['is-' + scoreMoment().kind, scoreMoment().side]">
                        <span class="dot"></span>
                        <span x-text="scoreMoment().label"></span>
                        <template x-if="scoreMoment().kind === 'final' && finalEloChange(scoreMoment().side) !== null">
                            <span class="elo" x-text="(finalEloChange(scoreMoment().side) >= 0 ? '+' : '') + finalEloChange(scoreMoment().side) + ' ELO'"></span>
                        </template>
                    </div>
                </template>
                <template x-if="!scoreMoment() && shownRun()">
                    <div class="lv-moment" :class="shownRun().side">
                        <span class="dot"></span>
                        <span x-text="shownRun().count + ' in a row · ' + sideName(shownRun().side)"></span>
                    </div>
                </template>
            </div>
        </template>

        @unless ($full)
            <span class="lv-live">LIVE</span>
            <div class="lv-overlay-tools">
                @include('games.ping-pong.partials.live-camera-picker')
            </div>
        @endunless
    </div>

    @if ($full)
        {{-- Browsers only autoplay muted: one click turns the sound on for the rest of the visit. --}}
        <button type="button" x-show="hasVideo && !audioOn" @click="enableAudio()" data-audio-enable
                class="absolute z-20 top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 inline-flex items-center gap-3 px-6 py-3 md:px-7 md:py-4 rounded-full bg-[#ffd166] text-[#06081b] border-0 cursor-pointer shadow-[0_8px_32px_rgba(0,0,0,0.6)] hover:bg-white hover:scale-105 transition">
            <span class="absolute inset-0 rounded-full bg-[#ffd166] animate-ping opacity-40 pointer-events-none"></span>
            <svg class="relative" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon>
                <line x1="23" y1="9" x2="17" y2="15"></line>
                <line x1="17" y1="9" x2="23" y2="15"></line>
            </svg>
            <span class="relative pph-display text-[clamp(16px,2vw,24px)] tracking-[0.04em] uppercase">Click to turn on sound</span>
        </button>
    @endif
</div>

@if ($full)
    <template x-if="hasVideo && match">
        <div class="lv-board">
            <template x-for="side in ['left', 'right']" :key="side">
                <div class="lv-board-row" :class="'is-' + side">
                    <span class="bar"></span>
                    <span class="name" x-text="sideName(side)"></span>
                    <span class="lv-serve" :class="servingSide() === side && 'on'"></span>
                    <template x-for="v in [scoreFor(side)]" :key="side + v"><span class="pts" x-text="v"></span></template>
                </div>
            </template>
            <template x-if="scoreMoment() || shownRun()">
                <div class="lv-moment" :class="scoreMoment() ? ['is-' + scoreMoment().kind, scoreMoment().side] : shownRun().side">
                    <span class="dot"></span>
                    <span x-text="scoreMoment() ? scoreMoment().label : (shownRun().count + ' in a row · ' + sideName(shownRun().side))"></span>
                </div>
            </template>
        </div>
    </template>
@endif

{{-- No video yet (the camera is starting, or there is none): the score alone. --}}
<template x-if="!hasVideo && match">
    <div class="lv-scoreonly">
        <div class="lv-so-row">
            <div class="lv-so-side is-left">
                @if ($full)
                    <div class="flex gap-1.5">
                        <x-player-avatar-js name="match?.player_left?.name" url="match?.player_left?.avatar_url" size="lg" />
                        <template x-if="match?.mode === '2v2' && match?.team_left_player2">
                            <x-player-avatar-js name="match.team_left_player2.name" url="match.team_left_player2.avatar_url" size="lg" />
                        </template>
                    </div>
                @endif
                <span class="lv-so-name" x-text="sideName('left')"></span>
                <span class="lv-so-serve" x-show="servingSide() === 'left'">● Serving</span>
            </div>
            <div class="lv-so-score">
                <span x-text="scoreFor('left')"></span><span class="sep">–</span><span x-text="scoreFor('right')"></span>
            </div>
            <div class="lv-so-side is-right">
                @if ($full)
                    <div class="flex gap-1.5">
                        <x-player-avatar-js name="match?.player_right?.name" url="match?.player_right?.avatar_url" size="lg" />
                        <template x-if="match?.mode === '2v2' && match?.team_right_player2">
                            <x-player-avatar-js name="match.team_right_player2.name" url="match.team_right_player2.avatar_url" size="lg" />
                        </template>
                    </div>
                @endif
                <span class="lv-so-name" x-text="sideName('right')"></span>
                <span class="lv-so-serve" x-show="servingSide() === 'right'">● Serving</span>
            </div>
        </div>
        <span class="lv-so-note" x-text="scoreMoment()?.label || 'Live score · the camera will come on by itself'"></span>
        @if ($full)
            <div x-show="eloOpen" class="flex flex-col md:flex-row gap-3 md:gap-6 items-center md:items-start w-full justify-center">
                <div class="w-full max-w-[320px]">@include('games.ping-pong.partials.elo-preview', ['side' => 'left'])</div>
                <div class="w-full max-w-[320px]">@include('games.ping-pong.partials.elo-preview', ['side' => 'right'])</div>
            </div>
        @endif
    </div>
</template>
