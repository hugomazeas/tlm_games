<script>
// The match page's camera choice (main, wide or both side by side). The live pages keep their own
// (pingPongStoredLiveView): what they offer doesn't fit in these three.
const PING_PONG_ANGLES = ['main', 'wide', 'both'];
// How much later the wide camera delivers the same moment than the main one (a clap test;
// negative when the wide one is ahead)
const PING_PONG_WIDE_LATENCY_SECONDS = pingPongWideLatencyMs() / 1000;
const PING_PONG_LIVE_LAYOUTS = ['inset', 'split', 'single'];
const PING_PONG_INSET_CORNERS = ['br', 'bl', 'tl', 'tr'];

/** RECORDING_WIDE_LATENCY_MS, unless ?wide_latency_ms= tries another value (to find it by eye, side by side). */
function pingPongWideLatencyMs() {
    const tried = new URLSearchParams(window.location.search).get('wide_latency_ms');
    if (tried !== null && /^-?\d+$/.test(tried.trim())) return parseInt(tried, 10);
    return {{ (int) config('pingpong.wide_camera.latency_ms') }};
}

/** The angle this viewer last picked on a match page (?angle= in the URL wins): main, wide or both. */
function pingPongStoredAngle() {
    const fromUrl = new URLSearchParams(window.location.search).get('angle');
    if (PING_PONG_ANGLES.includes(fromUrl)) return fromUrl;
    try {
        const stored = localStorage.getItem('ping_pong_angle');
        if (PING_PONG_ANGLES.includes(stored)) return stored;
    } catch (e) {
        // Storage blocked: start on the main angle
    }
    return 'main';
}

/**
 * How a live page lays out the two cameras: `layout` inset (one big, the other in a corner),
 * split (side by side) or single, and which one is `big`. The wide angle, big, by default.
 * ?layout= and the match page's ?angle= (main, wide, both) win over what was last picked.
 */
function pingPongStoredLiveView() {
    const params = new URLSearchParams(window.location.search);
    const fromAngle = { main: { layout: 'single', big: 'main' }, wide: { layout: 'single', big: 'wide' }, both: { layout: 'split', big: 'wide' } }[params.get('angle')];
    let view = { layout: 'inset', big: 'wide', corner: 'br' };
    try {
        const stored = JSON.parse(localStorage.getItem('ping_pong_live_view') || 'null');
        if (stored && PING_PONG_LIVE_LAYOUTS.includes(stored.layout)) view.layout = stored.layout;
        if (stored && ['main', 'wide'].includes(stored.big)) view.big = stored.big;
        if (stored && PING_PONG_INSET_CORNERS.includes(stored.corner)) view.corner = stored.corner;
    } catch (e) {
        // Storage blocked or garbled: the default
    }
    if (fromAngle) view = { ...view, ...fromAngle };
    if (PING_PONG_LIVE_LAYOUTS.includes(params.get('layout'))) view.layout = params.get('layout');
    return view;
}

/**
 * The two cameras on the live pages. The main player is the master whatever is big: its clock
 * places the score (see pingPongScoreSync), its sound is the one heard (both streams carry the
 * same mic, so the wide one stays muted and its rate can be nudged), and its end ends the match.
 * ffmpeg stamps both streams' segments with the wall-clock time they were filmed, so the wide
 * player is nudged onto the main one's moment. The wide angle only takes the stage once it
 * plays, and only loads while it's on screen.
 *
 * Mix into a component that has `hlsInstance` (the main player).
 */
function pingPongLiveAngles(mainId, wideId) {
    return {
        liveView: pingPongStoredLiveView(),
        wideUrl: null,
        wideHls: null,
        widePlaying: false,
        wideRetryTimer: null,
        wideSyncHandler: null,
        wideSyncedAt: 0,

        /** inset, split or single: single until the match has a wide angle. */
        liveLayout() {
            return this.wideUrl ? this.liveView.layout : 'single';
        },

        /** The feed that fills the stage: the wide one only once it plays. */
        bigFeed() {
            return this.wideUrl && this.widePlaying && this.liveView.big === 'wide' ? 'wide' : 'main';
        },

        /** big, small (the inset), half (side by side) or off, for a feed's wrapper. */
        feedRole(feed) {
            const layout = this.liveLayout();
            if (feed === 'wide' && !this.wideUrl) return 'off';
            if (layout === 'split') return 'half';
            if (feed === this.bigFeed()) return 'big';
            return layout === 'inset' ? 'small' : 'off';
        },

        rememberLiveView() {
            try {
                localStorage.setItem('ping_pong_live_view', JSON.stringify(this.liveView));
            } catch (e) {
                // Not remembered, still switched
            }
        },

        setLiveLayout(layout) {
            this.liveView = { ...this.liveView, layout };
            this.rememberLiveView();
            this.loadWideIfShown();
        },

        /** The inset (or the hidden angle) takes the stage. */
        swapFeeds() {
            this.liveView = { ...this.liveView, big: this.bigFeed() === 'wide' ? 'main' : 'wide' };
            this.rememberLiveView();
            this.loadWideIfShown();
        },

        /** The inset moves on to the next corner. */
        moveInset() {
            const next = PING_PONG_INSET_CORNERS[(PING_PONG_INSET_CORNERS.indexOf(this.liveView.corner) + 1) % PING_PONG_INSET_CORNERS.length];
            this.liveView = { ...this.liveView, corner: next };
            this.rememberLiveView();
        },

        /** Is the wide angle on screen anywhere (or about to take the stage)? */
        wideWanted() {
            return !!this.wideUrl && (this.liveLayout() !== 'single' || this.liveView.big === 'wide');
        },

        loadWideIfShown() {
            if (!this.wideWanted()) {
                this.destroyWide();
            } else if (!this.wideHls) {
                this.$nextTick(() => this.initWide());
            }
        },

        attachWide(url) {
            if (!url) {
                this.detachWide();
                return;
            }
            if (url === this.wideUrl && this.wideHls) return;
            this.wideUrl = url;
            if (this.wideWanted()) this.$nextTick(() => this.initWide());
        },

        detachWide() {
            this.destroyWide();
            this.wideUrl = null;
        },

        initWide() {
            const video = document.getElementById(wideId);
            if (!video || !this.wideUrl) return;

            this.destroyWide();

            if (typeof Hls !== 'undefined' && Hls.isSupported()) {
                const hls = new Hls({ liveSyncDuration: 3, liveMaxLatencyDuration: 6, enableWorker: true });
                this.wideHls = hls;
                hls.loadSource(this.wideUrl);
                hls.attachMedia(video);
                hls.on(Hls.Events.MANIFEST_PARSED, () => this.playWide(video));
                hls.on(Hls.Events.ERROR, (event, data) => {
                    if (!data.fatal) return;
                    if (data.type === Hls.ErrorTypes.MEDIA_ERROR) {
                        hls.recoverMediaError();
                        return;
                    }
                    this.retryWide();
                });
                // Checked as the main player plays (at most once a second), so no timer of its own
                this.wideSyncHandler = () => {
                    if (Date.now() - this.wideSyncedAt < 1000) return;
                    this.wideSyncedAt = Date.now();
                    this.syncWide();
                };
                document.getElementById(mainId)?.addEventListener('timeupdate', this.wideSyncHandler);
            } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
                video.onerror = () => this.retryWide();
                video.src = this.wideUrl;
                this.playWide(video);
            }
        },

        /** The wide stream dropped: the main one takes the stage, and the wide one tries again in a bit. */
        retryWide() {
            this.widePlaying = false;
            if (this.wideRetryTimer || !this.wideUrl) return;
            this.wideRetryTimer = setTimeout(() => {
                this.wideRetryTimer = null;
                if (this.wideWanted()) this.initWide();
            }, 3000);
        },

        destroyWide() {
            this.widePlaying = false;
            clearTimeout(this.wideRetryTimer);
            this.wideRetryTimer = null;
            if (this.wideSyncHandler) {
                document.getElementById(mainId)?.removeEventListener('timeupdate', this.wideSyncHandler);
                this.wideSyncHandler = null;
            }
            const video = document.getElementById(wideId);
            if (video) {
                video.onerror = null;
                video.playbackRate = 1;
            }
            if (this.wideHls) {
                this.wideHls.destroy();
                this.wideHls = null;
            }
        },

        /** Always muted: the sound is the main player's. */
        playWide(video) {
            video.muted = true;
            video.play().catch(() => {});
        },

        /** The wide video's `playing` event: it can have the stage now. */
        onWidePlaying() {
            if (this.wideHls || this.wideUrl) this.widePlaying = true;
        },

        /** A seek when the wide angle is far off the main one's moment, a slightly faster or slower rate when close. */
        syncWide() {
            const wide = document.getElementById(wideId);
            const mainDate = this.hlsInstance?.playingDate;
            const wideDate = this.wideHls?.playingDate;
            if (!wide || !mainDate || !wideDate || wide.paused) return;

            const ahead = (wideDate - mainDate) / 1000 - PING_PONG_WIDE_LATENCY_SECONDS;
            if (Math.abs(ahead) > 1) {
                wide.currentTime -= ahead;
                wide.playbackRate = 1;
            } else if (Math.abs(ahead) < 0.05) {
                wide.playbackRate = 1;
            } else {
                wide.playbackRate = ahead > 0 ? 0.9 : 1.1;
            }
        },
    };
}

/**
 * The score as the video shows it. The stream runs some seconds behind the table, so each score
 * change waits until the main player reaches the moment it happened (both on the box's clock:
 * the event's `changed_at_ms`, the stream's program_date_time). With no such clock (one camera,
 * whose stream isn't stamped, or Safari's own player) a change shows at once, and none waits
 * longer than SCORE_SYNC_MAX_WAIT_MS. Joining mid-match, the points so far fill in the history.
 *
 * Mix into a component that has `match` and `hlsInstance`; call resetScores(match) when a match
 * comes on, pushScore(e.match) on each score event, applyDueScores() on the main video's timeupdate.
 */
const SCORE_SYNC_MAX_WAIT_MS = 20000;

function pingPongScoreSync() {
    return {
        scoreLine: [],
        shownIndex: -1,
        scoreWaitTimers: [],

        /** Starts over on a match: its current score at once, then its points' history behind it. */
        resetScores(match) {
            this.scoreWaitTimers.forEach(clearTimeout);
            this.scoreWaitTimers = [];
            this.scoreLine = [];
            this.shownIndex = -1;
            if (!match) return;
            this.scoreLine = [this.scoreEntry(match, 0, true)];
            this.shownIndex = 0;
            this.loadScoreHistory(match.id);
        },

        scoreEntry(m, at, live = false) {
            return {
                at,
                left: m.player_left_score ?? 0,
                right: m.player_right_score ?? 0,
                serverId: m.current_server_id ?? m.current_server?.id ?? null,
                complete: !!m.is_complete,
                winnerId: m.winner_id ?? null,
                elo: m.elo_changes ?? null,
                live,
                receivedAt: Date.now(),
            };
        },

        /** The points so far (second precision), so a viewer who joins mid-rally sees the score the video is at. */
        async loadScoreHistory(matchId) {
            try {
                const res = await fetch('/games/ping-pong/api/matches/' + matchId);
                if (!res.ok || matchId !== this.matchId) return;
                const m = await res.json();
                const history = [{ ...this.scoreEntry({ ...m, player_left_score: 0, player_right_score: 0, is_complete: false, winner_id: null, elo_changes: null }, 0), serverId: this.serverAt(m, 0, 0) }];
                for (const p of (m.points || [])) {
                    history.push({
                        ...this.scoreEntry({ player_left_score: p.left_score_after, player_right_score: p.right_score_after }, Date.parse(p.created_at) || 0),
                        serverId: this.serverAt(m, p.left_score_after, p.right_score_after),
                    });
                }
                // Score events heard meanwhile are newer than the history: they stay on top of it.
                const heard = this.scoreLine.filter(e => e.live && e.at > 0);
                this.scoreLine = [...history, ...heard].sort((a, b) => a.at - b.at);
                this.applyDueScores();
            } catch (e) {
                // No history: the score shows from the next change on
            }
        },

        pushScore(m) {
            const entry = this.scoreEntry(m, m.changed_at_ms ?? Date.now(), true);
            this.scoreLine.push(entry);
            this.scoreLine.sort((a, b) => a.at - b.at);
            this.applyDueScores();
            this.scoreWaitTimers.push(setTimeout(() => this.applyDueScores(), SCORE_SYNC_MAX_WAIT_MS + 50));
        },

        /** The newest change the video has reached (or that waited long enough) goes on screen. */
        applyDueScores() {
            if (!this.scoreLine.length) return;
            const filmed = this.hlsInstance?.playingDate?.getTime?.();
            const clock = this.hasVideo && Number.isFinite(filmed) ? filmed : Infinity;
            const longAgo = Date.now() - SCORE_SYNC_MAX_WAIT_MS;
            let shown = 0;
            this.scoreLine.forEach((entry, i) => {
                if (entry.at <= clock || entry.receivedAt <= longAgo) shown = i;
            });
            if (shown !== this.shownIndex) this.shownIndex = shown;
        },

        shownScore() {
            return this.scoreLine[this.shownIndex] ?? null;
        },

        /** Who serves at a score (the server's own rule), for the history, which doesn't record it. */
        serverAt(m, left, right) {
            const total = left + right;
            const deuce = left >= 10 && right >= 10;
            const firstIsLeft = (m.first_server_id ?? m.player_left_id) === m.player_left_id;
            if (m.mode === '2v2') {
                const order = firstIsLeft
                    ? (deuce ? [m.player_left_id, m.player_right_id, m.team_left_player2_id, m.team_right_player2_id] : [m.player_left_id, m.team_left_player2_id, m.player_right_id, m.team_right_player2_id])
                    : (deuce ? [m.player_right_id, m.player_left_id, m.team_right_player2_id, m.team_left_player2_id] : [m.player_right_id, m.team_right_player2_id, m.player_left_id, m.team_left_player2_id]);
                return order[(total % ((deuce ? 1 : 2) * 4)) % 4];
            }
            const first = m.first_server_id ?? m.player_left_id;
            const second = firstIsLeft ? m.player_right_id : m.player_left_id;
            return Math.floor(total / (deuce ? 1 : 2)) % 2 === 0 ? first : second;
        },

        /** The score on screen for a side. */
        scoreFor(side) {
            const s = this.shownScore();
            return s ? s[side] : (this.match?.['player_' + side + '_score'] ?? 0);
        },

        servingSide() {
            const id = this.shownScore()?.serverId;
            if (!id || !this.match) return null;
            if (id === this.match.player_left_id || id === this.match.team_left_player2_id) return 'left';
            if (id === this.match.player_right_id || id === this.match.team_right_player2_id) return 'right';
            return null;
        },

        sideName(side) {
            const one = this.match?.['player_' + side]?.name || (side === 'left' ? 'Left' : 'Right');
            const two = this.match?.['team_' + side + '_player2']?.name;
            return this.match?.mode === '2v2' && two ? one + ' & ' + two : one;
        },

        /** Points in a row the side on screen has just won (2+), else null. */
        shownRun() {
            let i = this.shownIndex;
            if (i < 1) return null;
            const side = this.scoreLine[i].left > this.scoreLine[i - 1].left ? 'left' : (this.scoreLine[i].right > this.scoreLine[i - 1].right ? 'right' : null);
            if (!side) return null;
            let count = 0;
            while (i >= 1 && this.scoreLine[i][side] === this.scoreLine[i - 1][side] + 1 && this.scoreLine[i][side === 'left' ? 'right' : 'left'] === this.scoreLine[i - 1][side === 'left' ? 'right' : 'left']) {
                count++;
                i--;
            }
            return count >= 2 ? { side, count } : null;
        },

        /** What the moment is: the final, game point, deuce. */
        scoreMoment() {
            const s = this.shownScore();
            if (!s) return null;
            if (s.complete) {
                const side = s.winnerId && (s.winnerId === this.match?.player_left_id || s.winnerId === this.match?.team_left_player2_id) ? 'left'
                    : (s.winnerId ? 'right' : (s.left > s.right ? 'left' : 'right'));
                return { kind: 'final', side, label: 'Final · ' + this.sideName(side) + ' wins' };
            }
            if (s.left >= 10 && s.right >= 10 && s.left === s.right) return { kind: 'deuce', side: null, label: 'Deuce' };
            const lead = s.left - s.right;
            if (Math.max(s.left, s.right) >= 10 && Math.abs(lead) >= 1) {
                const side = lead > 0 ? 'left' : 'right';
                return { kind: 'point', side, label: 'Game point · ' + this.sideName(side) };
            }
            return null;
        },

        /** The ELO a side won or lost in the final on screen, bonuses included. */
        finalEloChange(side) {
            const e = this.shownScore()?.elo?.[side];
            if (!e) return null;
            if (e.team_avg_after !== undefined) return e.team_avg_after - e.team_avg_before;
            return e.after !== null && e.before !== null ? e.after - e.before : null;
        },
    };
}
</script>
