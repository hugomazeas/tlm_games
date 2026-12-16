<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ping Pong Live</title>
    <meta property="og:title" content="Ping Pong Live">
    <meta property="og:description" content="Watch the live ping pong match">
    <meta property="og:image" content="{{ url('/images/pingpong-live-thumb.png') }}">
    <meta property="og:type" content="video.other">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Bricolage+Grotesque:opsz,wght@12..96,400..800&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        [x-cloak] { display: none !important; }
        body { background: #03040e; color: #f5ecd6; overflow: hidden; font-family: 'Bricolage Grotesque', system-ui, sans-serif; }
        .em-root { position: relative; width: 100vw; height: 100vh; }
        .em-off { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 14px; text-align: center; padding: 24px; }
        .em-off h2 { font: 400 clamp(48px, 12vw, 140px) / 0.85 'Anton', sans-serif; text-transform: uppercase; color: rgba(245, 236, 214, 0.92); }
        .em-off p { font: 700 clamp(10px, 1.4vw, 13px) 'JetBrains Mono', monospace; letter-spacing: 0.16em; text-transform: uppercase; color: rgba(245, 236, 214, 0.5); }
        .em-share { position: absolute; z-index: 8; top: 12px; right: 12px; display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border: 1px solid rgba(245, 236, 214, 0.15); border-radius: 8px; background: rgba(6, 8, 27, 0.8); color: #f5ecd6; cursor: pointer; font: 700 11px 'JetBrains Mono', monospace; letter-spacing: 0.12em; text-transform: uppercase; opacity: 0; transition: opacity 0.2s; }
        .em-root:hover .em-share { opacity: 1; }
        @media (hover: none) { .em-share { opacity: 0.9; } }
    </style>
</head>
<body>

<div x-data="embedLive()" x-init="init()" class="em-root">

    <!-- No live match -->
    <template x-if="!matchActive">
        <div class="em-off">
            <h2>Off air</h2>
            <p x-text="liveConnected ? 'The next match comes on here by itself' : 'Reconnecting…'" data-live-status></p>
        </div>
    </template>

    <!-- Match active: the cameras with the score bug (?layout=inset|split|single, ?angle=main|wide|both) -->
    <template x-if="matchActive">
        <div class="em-root">
            @include('games.ping-pong.partials.live-stage', ['mainId' => 'embedPlayer', 'wideId' => 'embedPlayerWide', 'full' => false])
        </div>
    </template>

    <button type="button" class="em-share" @click="shareEmbed()">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path>
            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path>
        </svg>
        <span x-text="shareLabel"></span>
    </button>

</div>

<script src="https://cdn.jsdelivr.net/npm/hls.js@1.5.17/dist/hls.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/pusher-js@8.4.0/dist/web/pusher.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>
@include('games.ping-pong.partials.live-angles-script')
<script>
// Give up waiting for the stream to play out after the tail plus ~10s of stream latency and some slack.
const MATCH_END_FALLBACK_MS = ({{ (int) config('pingpong.recording_tail_seconds') }} + 25) * 1000;

function embedLive() {
    return {
        ...pingPongLiveAngles('embedPlayer', 'embedPlayerWide'),
        ...pingPongScoreSync(),

        matchActive: false,
        hasVideo: false,
        hlsInstance: null,
        match: null,
        matchId: null,
        liveConnected: false,
        endingTimer: null,
        hlsNetworkErrorCount: 0,
        streamUrl: null,
        streamRetryTimer: null,
        checkingLiveMatch: false,
        echo: null,
        matchChannel: null,
        shareLabel: 'Share',
        shareResetTimer: null,

        async shareEmbed() {
            const url = window.location.origin + '/games/ping-pong/embed-live';
            try {
                if (navigator.share) {
                    await navigator.share({ title: 'Ping Pong Live', url });
                    return;
                }
            } catch (e) {
                if (e && e.name === 'AbortError') return;
            }
            try {
                await navigator.clipboard.writeText(url);
                this.flashShareLabel('Copied!');
            } catch (e) {
                window.prompt('Copy embed link:', url);
            }
        },

        flashShareLabel(text) {
            this.shareLabel = text;
            if (this.shareResetTimer) clearTimeout(this.shareResetTimer);
            this.shareResetTimer = setTimeout(() => {
                this.shareLabel = 'Share';
            }, 1500);
        },

        async init() {
            this.subscribeToLiveMatches();
            await this.checkForLiveMatch();
        },

        ensureEcho() {
            if (this.echo) return;
            this.echo = new Echo({
                broadcaster: 'pusher',
                key: 'games-hub-key',
                wsHost: window.location.hostname,
                wsPort: window.location.port || 80,
                forceTLS: false,
                disableStats: true,
                enabledTransports: ['ws', 'wss'],
                cluster: 'mt1',
            });
        },

        /**
         * Everything that changes what's on air arrives over the websocket: a match
         * starting, its stream coming up, scores and the end. Nothing is polled.
         */
        subscribeToLiveMatches() {
            this.ensureEcho();

            const connection = this.echo.connector.pusher.connection;
            let wasConnected = false;
            connection.bind('state_change', ({ current }) => {
                this.liveConnected = current === 'connected';
                if (current !== 'connected') return;
                // Events sent while we were offline are gone, so catch up once on reconnect.
                if (wasConnected) this.resyncLiveState();
                wasConnected = true;
            });

            this.echo.channel('ping-pong.live')
                .listen('.match.started', (e) => this.onLiveMatchStarted(e.match))
                .listen('.stream.ready', (e) => this.onStreamReady(e));
        },

        async onLiveMatchStarted(match) {
            if (!match || match.id === this.matchId) return;

            // The new match took the camera, so whatever we were showing is over.
            if (this.matchActive) {
                await this.handleMatchEnd();
                return;
            }

            await this.checkForLiveMatch();
        },

        /** ffmpeg has written the playlist: attach the player without a reload. */
        async onStreamReady(e) {
            if (!e?.hls_url) return;

            if (e.match_id === this.matchId) {
                if (!this.hasVideo) this.attachStream(e.hls_url, e.wide_hls_url);
                return;
            }

            if (this.matchActive) {
                await this.handleMatchEnd();
                return;
            }

            await this.checkForLiveMatch();
        },

        attachStream(hlsUrl, wideHlsUrl = null) {
            this.hasVideo = true;
            this.hlsNetworkErrorCount = 0;
            this.$nextTick(() => this.initPlayer(hlsUrl));
            this.attachWide(wideHlsUrl);
        },

        goLive(match) {
            this.match = match;
            this.matchId = match.id;
            this.matchActive = true;
            this.resetScores(match);
            this.subscribeToScores();
        },

        async checkForLiveMatch() {
            if (this.checkingLiveMatch) return;
            this.checkingLiveMatch = true;
            try {
                const recRes = await fetch('/games/ping-pong/api/recordings/live');
                if (recRes.ok) {
                    const recData = await recRes.json();
                    if (recData.active && recData.hls_url) {
                        this.goLive({ ...recData.match, id: recData.match_id });
                        this.attachStream(recData.hls_url, recData.wide_hls_url);
                        return;
                    }
                }

                // Fall back to any live match (score-only until `stream.ready` arrives)
                const liveRes = await fetch('/games/ping-pong/api/matches/live');
                if (liveRes.ok) {
                    const matches = await liveRes.json();
                    if (matches.length > 0) {
                        this.hasVideo = false;
                        this.goLive(matches[0]);
                        return;
                    }
                }
            } catch (e) {
                console.error('Error checking for live match:', e);
            } finally {
                this.checkingLiveMatch = false;
            }
        },

        /**
         * One-off catch-up after the websocket reconnects, or when the stream keeps
         * failing: did the match end, did its video come up or go away?
         */
        async resyncLiveState() {
            if (!this.matchActive) {
                await this.checkForLiveMatch();
                return;
            }
            try {
                const res = await fetch('/games/ping-pong/api/matches/' + this.matchId);
                if (res.ok) {
                    const data = await res.json();
                    if (data.is_complete) {
                        this.beginMatchEnd();
                        return;
                    }
                }
                await this.syncVideo();
            } catch (e) {
                // Ignore transient fetch errors
            }
        },

        /** Brings the video up if it went on air unseen, or drops to score-only if a failing stream is gone. */
        async syncVideo() {
            const res = await fetch('/games/ping-pong/api/recordings/live');
            if (!res.ok) return;
            const recData = await res.json();
            const onAir = recData.active && recData.hls_url && recData.match_id === this.matchId;

            if (onAir && !this.hasVideo) {
                this.attachStream(recData.hls_url, recData.wide_hls_url);
            } else if (!onAir && this.hasVideo && this.hlsNetworkErrorCount > 0) {
                this.hasVideo = false;
                this.destroyPlayer();
                this.detachWide();
            }
        },

        /**
         * The stream runs ~10s behind the table and the camera films a tail after
         * the winning point, so let the video play out (it ends once the recording
         * stops) rather than cutting on the final score.
         */
        beginMatchEnd() {
            if (this.endingTimer) return;

            const video = this.hasVideo ? document.getElementById('embedPlayer') : null;
            if (!video) {
                this.endingTimer = setTimeout(() => this.handleMatchEnd(), 3000);
                return;
            }

            video.addEventListener('ended', () => this.handleMatchEnd(), { once: true });
            this.endingTimer = setTimeout(() => this.handleMatchEnd(), MATCH_END_FALLBACK_MS);
        },

        async handleMatchEnd() {
            clearTimeout(this.endingTimer);
            this.endingTimer = null;
            if (!this.matchActive) return;

            this.matchActive = false;
            this.hasVideo = false;
            this.destroyPlayer();
            this.detachWide();
            this.resetScores(null);
            this.leaveMatchChannel();

            // A match may have started during the tail: jump straight to it.
            await this.checkForLiveMatch();
        },

        initPlayer(hlsUrl) {
            const video = document.getElementById('embedPlayer');
            if (!video) return;

            this.destroyPlayer();
            this.streamUrl = hlsUrl;

            if (typeof Hls !== 'undefined' && Hls.isSupported()) {
                const hls = new Hls({
                    liveSyncDuration: 3,
                    liveMaxLatencyDuration: 6,
                    enableWorker: true,
                });
                this.hlsInstance = hls;
                hls.loadSource(hlsUrl);
                hls.attachMedia(video);
                hls.on(Hls.Events.MANIFEST_PARSED, () => {
                    this.hlsNetworkErrorCount = 0;
                    video.play().catch(() => {});
                });
                hls.on(Hls.Events.ERROR, (event, data) => {
                    if (!data.fatal) return;
                    if (data.type === Hls.ErrorTypes.NETWORK_ERROR) {
                        this.retryStream();
                    } else if (data.type === Hls.ErrorTypes.MEDIA_ERROR) {
                        hls.recoverMediaError();
                    } else {
                        this.hasVideo = false;
                        this.destroyPlayer();
                    }
                });
            } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
                video.onerror = () => this.retryStream();
                video.src = hlsUrl;
                video.play().catch(() => {});
            }
        },

        /**
         * Reconnects the player after a fatal network error. hls.startLoad() never
         * re-requests a manifest that failed, so rebuild the player from scratch.
         */
        retryStream() {
            if (this.streamRetryTimer || !this.hasVideo || !this.streamUrl) return;
            this.hlsNetworkErrorCount++;
            if (this.hlsNetworkErrorCount % 3 === 0) this.resyncLiveState();

            const delay = Math.min(1000 * this.hlsNetworkErrorCount, 5000);
            this.streamRetryTimer = setTimeout(() => {
                this.streamRetryTimer = null;
                if (this.hasVideo && this.streamUrl) this.initPlayer(this.streamUrl);
            }, delay);
        },

        destroyPlayer() {
            clearTimeout(this.streamRetryTimer);
            this.streamRetryTimer = null;
            const video = document.getElementById('embedPlayer');
            if (video) video.onerror = null;
            if (this.hlsInstance) {
                this.hlsInstance.destroy();
                this.hlsInstance = null;
            }
        },

        leaveMatchChannel() {
            if (this.echo && this.matchChannel) {
                this.echo.leave(this.matchChannel);
            }
            this.matchChannel = null;
        },

        subscribeToScores() {
            if (!this.matchId) return;

            this.ensureEcho();
            this.leaveMatchChannel();

            this.matchChannel = 'ping-pong.match.' + this.matchId;
            this.echo.channel(this.matchChannel)
                .listen('.match.score-updated', (e) => {
                    if (e.match) {
                        this.match = { ...this.match, ...e.match };
                        this.pushScore(e.match);
                        if (e.match.is_complete) {
                            this.beginMatchEnd();
                        }
                    }
                })
                .listen('.match.abandoned', () => {
                    this.handleMatchEnd();
                });
        },
    };
}
</script>

</body>
</html>
