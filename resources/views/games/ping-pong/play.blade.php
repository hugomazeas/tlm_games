@extends('layouts.app')

@section('title', 'Ping Pong - Games Hub')
@section('main-class', 'px-4 py-4')

@section('content')
<link rel="stylesheet" href="{{ asset('css/ping-pong-play.css') }}">

@include('games.ping-pong.partials.chrome')

<style>
    /* ===== Home: standings + lobby (everything scoped to .pphome) ===== */
    /* Wide screens: exactly one screen tall under the nav (61px) and main's padding (2 × 16px), no page scroll */
    .pp-container:has(.pphome) { height: calc(100vh - 93px); }
    .pphome { position: relative; display: flex; flex-direction: column; gap: 18px; flex: 1; min-height: 0; overflow: hidden; border-radius: 24px; padding: 22px 28px 0; color: #f5ecd6; }
    .pphome .mono, .pphome .ph-elo, .pphome .ph-pct, .pphome .ph-top1, .pphome .ph-pres { font-variant-numeric: tabular-nums; }

    .pphome .ph-top { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 18px; flex-shrink: 0; }
    .pphome .ph-brand { display: flex; align-items: center; gap: 10px; font-family: 'Anton', sans-serif; font-size: clamp(30px, 2.8vw, 42px); line-height: 1; text-transform: uppercase; text-decoration: none; }
    .pphome .ph-ping { color: #ff5a4a; }
    .pphome .ph-pong { color: #3ec8ff; }
    .pphome .ph-ball { display: block; width: 0.34em; height: 0.34em; border-radius: 50%; }
    .pphome .ph-league { font-size: 15px; color: rgba(245, 236, 214, 0.55); }
    .pphome .ph-actions { margin-left: auto; display: flex; align-items: center; gap: 14px; }
    .pphome .ph-modes { display: inline-flex; padding: 3px; border-radius: 999px; border: 1px solid rgba(245, 236, 214, 0.15); }
    .pphome .ph-modes button { padding: 6px 15px; border-radius: 999px; font-size: 14px; font-weight: 600; color: rgba(245, 236, 214, 0.6); cursor: pointer; }
    .pphome .ph-modes button.on { background: #f5ecd6; color: #06081b; }
    .pphome .ph-log { display: inline-flex; align-items: center; gap: 8px; padding: 8px 15px; border-radius: 999px; border: 1px solid rgba(245, 236, 214, 0.2); color: #f5ecd6; text-decoration: none; font-size: 14px; font-weight: 600; white-space: nowrap; }
    .pphome .ph-log:hover { border-color: rgba(245, 236, 214, 0.45); background: rgba(245, 236, 214, 0.06); }
    .pphome .ph-ws { display: inline-flex; align-items: center; gap: 7px; font-size: 13px; color: rgba(245, 236, 214, 0.6); }
    .pphome .ph-ws i { width: 8px; height: 8px; border-radius: 50%; background: #ff5a4a; }
    .pphome .ph-ws i.ok { background: #9be7c4; box-shadow: 0 0 10px #9be7c4; }
    .pphome .ph-ws i.wait { background: #ffd166; }

    .pphome .ph-cta-group, .pphome .ph-back { display: none; }

    .pphome .ph-body { flex: 1; min-height: 0; display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 32px; }
    .pphome .ph-board { order: 1; min-width: 0; min-height: 0; display: flex; flex-direction: column; }
    .pphome .ph-scroll { flex: 1; min-height: 0; overflow-y: auto; overflow-x: hidden; padding: 0 6px 28px 0; }

    /* Lobby */
    .pphome .ph-lobby { order: 2; min-height: 0; margin-bottom: 22px; padding: 22px; display: flex; flex-direction: column; gap: 16px; overflow-y: auto; overflow-x: hidden; border-radius: 18px; border: 1px solid rgba(245, 236, 214, 0.15); background: rgba(245, 236, 214, 0.03); }
    .pphome .ph-lobby-head { display: flex; flex-direction: column; gap: 6px; }
    .pphome .ph-lobby-title { margin: 0; font-family: 'Anton', sans-serif; font-weight: 400; font-size: 36px; line-height: 1; text-transform: uppercase; }
    .pphome .ph-lobby-code { font-size: 14px; color: rgba(245, 236, 214, 0.55); }
    .pphome .ph-lobby-code b { margin-left: 4px; font-family: 'JetBrains Mono', monospace; color: #f5ecd6; letter-spacing: 0.06em; }
    .pphome .ph-qr { width: 190px; }

    /* Live */
    .pphome .ph-live { flex-shrink: 0; margin-bottom: 18px; padding: 12px 14px; border-radius: 14px; border: 1px solid rgba(255, 90, 74, 0.35); background: rgba(255, 90, 74, 0.06); }
    .pphome .ph-live-head { display: flex; align-items: center; gap: 9px; margin-bottom: 6px; font-size: 14px; font-weight: 700; color: #ff5a4a; text-transform: uppercase; letter-spacing: 0.08em; }
    .pphome .ph-live-head .pph-pulse-dot { width: 8px; height: 8px; border-radius: 50%; background: #ff5a4a; }
    .pphome .ph-live-row { display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr) 64px; align-items: center; gap: 14px; padding: 6px 0; color: inherit; text-decoration: none; border-radius: 8px; transition: background 0.2s; }
    .pphome .ph-live-row.flash { background: rgba(255, 209, 102, 0.12); }
    .pphome .ph-live-side { display: flex; flex-direction: column; text-align: right; font-size: 17px; font-weight: 700; min-width: 0; }
    .pphome .ph-live-side.r { text-align: left; }
    .pphome .ph-live-side span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .pphome .ph-live-side .serving { color: #ffd166; }
    .pphome .ph-live-score { display: flex; align-items: baseline; gap: 8px; font-family: 'JetBrains Mono', monospace; font-size: 30px; font-weight: 700; line-height: 1; }
    .pphome .ph-live-score .l { color: #ff5a4a; }
    .pphome .ph-live-score .r { color: #3ec8ff; }
    .pphome .ph-live-score i { font-style: normal; color: rgba(245, 236, 214, 0.3); }
    .pphome .ph-live-tag { justify-self: end; font-size: 13px; font-weight: 600; color: rgba(245, 236, 214, 0.6); }

    /* Standings */
    .pphome .ph-board-head { flex-shrink: 0; display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px 20px; margin-bottom: 6px; }
    .pphome .ph-title { margin: 0; font-family: 'Anton', sans-serif; font-weight: 400; font-size: clamp(40px, 4vw, 60px); line-height: 0.9; text-transform: uppercase; }
    .pphome .ph-tabs { margin-left: auto; display: flex; gap: 4px; overflow-x: auto; scrollbar-width: none; }
    .pphome .ph-tabs button { padding: 6px 13px; border-radius: 999px; border: 1px solid transparent; font-size: 14px; font-weight: 600; color: rgba(245, 236, 214, 0.55); white-space: nowrap; cursor: pointer; }
    .pphome .ph-tabs button:hover { color: #f5ecd6; }
    .pphome .ph-tabs button.on { color: #f5ecd6; border-color: rgba(245, 236, 214, 0.4); }
    .pphome .ph-empty { padding: 48px 0; font-size: 16px; color: rgba(245, 236, 214, 0.55); }

    .pphome .ph-hero { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: end; gap: 14px 30px; margin-top: 12px; padding: 16px 18px 14px; color: inherit; text-decoration: none; border-top: 3px solid #ffd166; border-radius: 4px 4px 0 0; background: linear-gradient(100deg, rgba(255, 209, 102, 0.1), rgba(255, 209, 102, 0) 65%); }
    .pphome .ph-hero:hover .ph-hero-name { text-decoration: underline; text-decoration-thickness: 3px; text-underline-offset: 6px; }
    .pphome .ph-hero-who { min-width: 0; }
    .pphome .ph-hero-rank { font-size: 15px; font-weight: 700; color: #ffd166; text-transform: uppercase; letter-spacing: 0.14em; }
    .pphome .ph-hero-name-row { display: flex; align-items: center; gap: 16px; margin-top: 8px; min-width: 0; }
    .pphome .ph-hero-name { font-family: 'Anton', sans-serif; font-size: clamp(46px, 5vw, 84px); line-height: 0.9; text-transform: uppercase; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .pphome .ph-hero-note { font-size: 15px; color: rgba(245, 236, 214, 0.7); }
    .pphome .ph-hero-elo { text-align: right; white-space: nowrap; }
    .pphome .ph-hero-elo b { display: block; font-family: 'JetBrains Mono', monospace; font-size: clamp(44px, 4.4vw, 66px); line-height: 1; color: #ffd166; }
    .pphome .ph-hero-elo span { font-size: 14px; color: rgba(245, 236, 214, 0.55); }
    .pphome .ph-hero-elo em { margin-left: 8px; font-style: normal; font-size: 14px; font-weight: 600; color: #9be7c4; }
    .pphome .ph-hero-strip { grid-column: 1 / -1; display: flex; flex-wrap: wrap; align-items: center; gap: 10px 34px; padding-top: 12px; border-top: 1px solid rgba(255, 209, 102, 0.18); }
    .pphome .ph-hero-trend, .pphome .ph-hero-form { display: flex; align-items: center; gap: 10px; }
    .pphome .ph-hero-trend svg, .pphome .ph-trend svg { display: block; overflow: visible; }
    .pphome .ph-hero-trend small, .pphome .ph-hero-form small { font-size: 13px; color: rgba(245, 236, 214, 0.55); white-space: nowrap; }

    .pphome .ph-podium { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-top: 14px; }
    .pphome .ph-pod { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center; gap: 6px 16px; padding: 12px 16px 13px; color: inherit; text-decoration: none; border-top: 3px solid rgba(245, 236, 214, 0.7); border-radius: 4px 4px 0 0; background: linear-gradient(100deg, rgba(245, 236, 214, 0.07), rgba(245, 236, 214, 0) 70%); }
    .pphome .ph-pod.p3 { border-top-color: #d99a6c; background: linear-gradient(100deg, rgba(217, 154, 108, 0.1), rgba(217, 154, 108, 0) 70%); }
    .pphome .ph-pod:hover .ph-pod-name { text-decoration: underline; text-underline-offset: 4px; }
    .pphome .ph-pod-rank { grid-column: 1 / -1; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.14em; color: rgba(245, 236, 214, 0.8); }
    .pphome .ph-pod.p3 .ph-pod-rank { color: #d99a6c; }
    .pphome .ph-pod-who { display: flex; align-items: center; gap: 12px; min-width: 0; }
    .pphome .ph-pod .player-avatar { width: 46px; height: 46px; font-size: 16px; }
    .pphome .ph-pod-name { font-family: 'Anton', sans-serif; font-size: clamp(28px, 2.4vw, 38px); line-height: 1; text-transform: uppercase; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .pphome .ph-pod-elo { text-align: right; white-space: nowrap; }
    .pphome .ph-pod-elo b { display: block; font-family: 'JetBrains Mono', monospace; font-size: clamp(26px, 2.2vw, 34px); line-height: 1; }
    .pphome .ph-pod.p3 .ph-pod-elo b { color: #d99a6c; }
    .pphome .ph-pod-elo small { font-size: 12px; color: rgba(245, 236, 214, 0.5); }
    .pphome .ph-pod-strip { grid-column: 1 / -1; display: flex; flex-wrap: wrap; align-items: center; gap: 6px 14px; padding-top: 8px; border-top: 1px solid rgba(245, 236, 214, 0.1); }
    .pphome .ph-pod-strip svg { display: block; overflow: visible; }
    .pphome .ph-pod-strip small { font-size: 12px; color: rgba(245, 236, 214, 0.55); }

    .pphome .ph-row { display: grid; grid-template-columns: 50px minmax(140px, 1fr) 96px 124px 150px 92px 80px 72px; align-items: center; gap: 14px; padding: 7px 8px; color: inherit; text-decoration: none; border-bottom: 1px solid rgba(245, 236, 214, 0.08); }
    .pphome .dbl .ph-row { grid-template-columns: 50px minmax(140px, 1fr) 96px 124px 150px 92px; }
    .pphome a.ph-row:hover { background: rgba(245, 236, 214, 0.04); }
    .pphome .ph-head { padding-top: 16px; padding-bottom: 8px; font-size: 13px; color: rgba(245, 236, 214, 0.5); border-bottom-color: rgba(245, 236, 214, 0.14); }
    .pphome .ph-head span[title] { cursor: help; }
    .pphome .ph-rank { font-family: 'Anton', sans-serif; font-size: 30px; line-height: 1; color: rgba(245, 236, 214, 0.38); }
    .pphome .ph-who { display: flex; align-items: center; gap: 11px; min-width: 0; }
    .pphome .ph-name { font-size: 19px; font-weight: 700; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .pphome .ph-delta { flex-shrink: 0; font-family: 'JetBrains Mono', monospace; font-size: 13px; font-weight: 700; }
    .pphome .ph-delta.up { color: #9be7c4; }
    .pphome .ph-delta.down { color: #ff8a7d; }
    .pphome .ph-elo { display: flex; align-items: baseline; gap: 7px; white-space: nowrap; }
    .pphome .ph-elo b { font-family: 'JetBrains Mono', monospace; font-size: 21px; }
    .pphome .ph-elo small { font-family: 'JetBrains Mono', monospace; font-size: 12px; color: rgba(245, 236, 214, 0.45); }
    .pphome .ph-form { display: flex; align-items: center; gap: 8px; }
    .pphome .ph-cells { display: flex; gap: 2px; }
    .pphome .ph-cells i { width: 8px; height: 18px; border-radius: 2px; }
    .pphome .ph-cells.big i { width: 12px; height: 26px; border-radius: 3px; }
    .pphome .ph-cells i.w { background: #9be7c4; }
    .pphome .ph-cells i.l { background: #ff8a7d; }
    .pphome .ph-streak { font-family: 'JetBrains Mono', monospace; font-size: 13px; font-weight: 700; }
    .pphome .ph-streak.w { color: #9be7c4; }
    .pphome .ph-streak.l { color: #ff8a7d; }
    .pphome .ph-pct, .pphome .ph-top1, .pphome .ph-pres { display: flex; flex-direction: column; gap: 2px; white-space: nowrap; }
    .pphome .ph-pct b, .pphome .ph-top1 b, .pphome .ph-pres b { font-family: 'JetBrains Mono', monospace; font-size: 16px; }
    .pphome .ph-pct small, .pphome .ph-top1 small, .pphome .ph-pres small { font-size: 12px; color: rgba(245, 236, 214, 0.5); }
    .pphome .ph-top1 b { color: rgba(245, 236, 214, 0.3); }
    .pphome .ph-top1 b.on { color: #ffd166; }

    /* Latest results + links */
    .pphome .ph-recent { margin-top: 34px; }
    .pphome .ph-h2 { margin: 0 0 8px; font-family: 'Anton', sans-serif; font-weight: 400; font-size: 28px; line-height: 1; text-transform: uppercase; }
    .pphome .ph-res { display: grid; grid-template-columns: minmax(0, auto) auto minmax(0, 1fr) auto; align-items: baseline; gap: 12px; padding: 8px 0; color: inherit; text-decoration: none; border-bottom: 1px solid rgba(245, 236, 214, 0.08); font-size: 16px; }
    .pphome .ph-res:hover .ph-res-w { text-decoration: underline; }
    .pphome .ph-res-w { font-weight: 700; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .pphome .ph-res-s { font-family: 'JetBrains Mono', monospace; font-weight: 700; }
    .pphome .ph-res-l { color: rgba(245, 236, 214, 0.6); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .pphome .ph-res-t { display: flex; gap: 8px; font-size: 13px; color: rgba(245, 236, 214, 0.5); white-space: nowrap; }
    .pphome .ph-res-tag { color: #ffd166; }
    .pphome .ph-links { display: flex; flex-wrap: wrap; gap: 8px 22px; margin-top: 26px; font-size: 15px; font-weight: 600; }
    .pphome .ph-links a { color: rgba(245, 236, 214, 0.7); text-decoration: none; }
    .pphome .ph-links a:first-child { color: #ff5a4a; }
    .pphome .ph-links a:hover { color: #f5ecd6; text-decoration: underline; }

    /* Narrower monitors: the board drops Presence, then At #1, before anything gets cut */
    @media (max-width: 1439px) {
        .pphome .ph-row { grid-template-columns: 50px minmax(140px, 1fr) 96px 124px 150px 92px 80px; }
        .pphome .ph-pres, .pphome .ph-head > span:nth-child(8) { display: none !important; }
    }

    @media (max-width: 1279px) {
        .pphome .ph-row { grid-template-columns: 46px minmax(130px, 1fr) 92px 112px 140px 84px; }
        .pphome .ph-top1, .pphome .ph-pres, .pphome .ph-head > span:nth-child(n+7) { display: none !important; }
    }

    /* Wide but short monitors (1440 × 900, 1366 × 768, laptops): tighter, so the table's rows and the
       lobby's Start button stay on screen */
    @media (min-width: 1024px) and (max-height: 940px) {
        .pphome { gap: 12px; padding-top: 16px; }
        .pphome .ph-brand { font-size: 32px; }
        .pphome .ph-body { grid-template-columns: minmax(0, 1fr) 310px; gap: 24px; }
        .pphome .ph-title { font-size: 42px; }
        .pphome .ph-hero { margin-top: 8px; padding: 10px 16px 10px; gap: 8px 24px; }
        .pphome .ph-hero-name-row { margin-top: 4px; }
        .pphome .ph-hero-name-row .player-avatar { width: 52px; height: 52px; }
        .pphome .ph-hero-name { font-size: 54px; }
        .pphome .ph-hero-elo b { font-size: 46px; }
        .pphome .ph-hero-strip { padding-top: 8px; gap: 6px 26px; }
        .pphome .ph-podium { margin-top: 10px; gap: 10px; }
        .pphome .ph-pod { padding: 9px 14px 10px; }
        .pphome .ph-pod .player-avatar { width: 36px; height: 36px; font-size: 13px; }
        .pphome .ph-pod-name { font-size: 28px; }
        .pphome .ph-pod-elo b { font-size: 26px; }
        .pphome .ph-pod-strip { display: none; }
        .pphome .ph-head { padding-top: 10px; padding-bottom: 6px; }
        .pphome .ph-row { padding-top: 5px; padding-bottom: 5px; }
        .pphome .ph-rank { font-size: 26px; }

        .pphome .ph-lobby { margin-bottom: 16px; padding: 16px 18px; gap: 10px; }
        .pphome .ph-lobby > .flex { gap: 10px; }
        .pphome .ph-lobby-title { font-size: 28px; }
        .pphome .ph-qr { width: 150px; margin-bottom: 18px; }
        .pphome .ph-lobby .break-all { display: none; }
    }

    /* Phones and small tablets: one column, and the lobby is its own page (.is-lobby) */
    @media (max-width: 1023px) {
        .pp-container:has(.pphome) { height: auto; min-height: calc(100vh - 80px); overflow: visible; }
        .pphome { flex: none; overflow: visible; gap: 16px; padding: 16px 14px 28px; border-radius: 18px; }
        .pphome .ph-league, .pphome .ph-ws, .pphome .ph-log { display: none; }
        .pphome .ph-actions { margin-left: auto; }

        .pphome.is-board .ph-cta-group { display: flex; flex-direction: column; gap: 10px; }
        .pphome .ph-cta-alt { display: flex; align-items: center; justify-content: center; gap: 8px; padding: 12px 18px; border-radius: 14px; border: 1px solid rgba(245, 236, 214, 0.3); color: #f5ecd6; text-decoration: none; font-size: 16px; font-weight: 600; }
        .pphome .ph-cta-alt:hover { border-color: rgba(245, 236, 214, 0.55); background: rgba(245, 236, 214, 0.06); }
        .pphome .ph-cta { display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: center; column-gap: 12px; width: 100%; padding: 15px 18px; border-radius: 14px; background: #f5ecd6; color: #06081b; text-align: left; cursor: pointer; }
        .pphome .ph-cta > span:first-child { font-family: 'Anton', sans-serif; font-size: 28px; line-height: 1; text-transform: uppercase; }
        .pphome .ph-cta-sub { grid-row: 2; font-size: 14px; color: rgba(6, 8, 27, 0.65); margin-top: 3px; }
        .pphome .ph-cta-arrow { grid-row: 1 / 3; grid-column: 2; font-size: 30px; }

        .pphome .ph-body { display: block; }
        .pphome.is-board .ph-lobby, .pphome.is-lobby .ph-board { display: none; }
        .pphome .ph-lobby { margin: 0; padding: 18px; }
        .pphome .ph-back { display: inline-flex; align-self: flex-start; font-size: 15px; font-weight: 600; color: rgba(245, 236, 214, 0.7); cursor: pointer; }
        .pphome .ph-lobby-title { font-size: 44px; }
        .pphome .ph-qr { width: 220px; }
        .pphome .ph-scroll { overflow: visible; padding: 0; }

        .pphome .ph-tabs { margin-left: 0; width: 100%; }
        .pphome .ph-hero { grid-template-columns: minmax(0, 1fr); gap: 14px; padding: 16px 12px 18px; }
        .pphome .ph-hero-name { font-size: clamp(40px, 11vw, 64px); }
        .pphome .ph-hero-name-row { gap: 12px; }
        .pphome .ph-hero-elo { text-align: left; }
        .pphome .ph-hero-strip { flex-direction: column; align-items: flex-start; }
        .pphome .ph-hero-trend, .pphome .ph-hero-form { flex-wrap: wrap; }
        .pphome .ph-hero-trend small, .pphome .ph-hero-form small { white-space: normal; }

        .pphome .ph-podium { grid-template-columns: minmax(0, 1fr); gap: 10px; }
        .pphome .ph-pod { padding: 12px 12px 13px; }
        .pphome .ph-head { display: none !important; }
        .pphome .ph-row, .pphome .dbl .ph-row { grid-template-columns: 34px minmax(0, 1fr) auto 64px 32px; gap: 10px; padding: 10px 4px; }
        .pphome .ph-pct { display: none; }
        .pphome .ph-row .ph-cells { display: none; }
        .pphome .ph-rank { font-size: 24px; }
        .pphome .ph-name { font-size: 17px; }
        .pphome .ph-elo { flex-direction: column; align-items: flex-end; gap: 0; }
        .pphome .ph-elo b { font-size: 18px; }
        .pphome .ph-trend svg { width: 64px; height: 26px; }

        .pphome .ph-res { grid-template-columns: minmax(0, auto) auto minmax(0, 1fr); row-gap: 2px; font-size: 15px; }
        .pphome .ph-res-t { grid-column: 1 / -1; }
    }
</style>

<div class="pp-container" x-data="pingPong()" x-init="init()" @keydown.window="handleKeydown($event)">

    <!-- SCREEN: HOME (standings + lobby). Wide: both side by side, sized to the table's screen.
         Narrow (phones): the standings, and the lobby is its own page (?view=new) opened by "Start a match". -->
    <template x-if="screen === 'home'">
        <div class="pph-stage pphome" :class="mobileView === 'lobby' ? 'is-lobby' : 'is-board'">

            {{-- ====== Masthead ====================================== --}}
            <header class="ph-top">
                <a href="/games/ping-pong" class="ph-brand" @click.prevent="closeLobbyView()">
                    <span class="ph-ping">Ping</span><span aria-hidden="true" class="pph-ball ph-ball"></span><span class="ph-pong">Pong</span>
                </a>
                <span class="ph-league">TLM office league @if (! empty($seasonName)) · {{ $seasonName }} @endif</span>

                <div class="ph-actions">
                    <div class="ph-modes" role="group" aria-label="Game mode">
                        <button type="button" @click="setMode('1v1')" :class="mode === '1v1' && 'on'">Singles</button>
                        <button type="button" @click="setMode('2v2')" :class="mode === '2v2' && 'on'">Doubles</button>
                    </div>

                    {{-- Played without a screen: type the final scores in afterwards --}}
                    <a href="/games/ping-pong/log" class="ph-log">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        <span>No screen? Log final scores</span>
                    </a>

                    <span class="ph-ws" :title="wsStatus === 'connected' ? 'Live updates on' : 'Live updates off'">
                        <i :class="{ ok: wsStatus === 'connected', wait: wsStatus === 'connecting' }"></i>
                        <span x-text="wsStatus === 'connected' ? 'Live' : (wsStatus === 'connecting' ? 'Syncing…' : 'Offline')"></span>
                    </span>
                </div>
            </header>

            {{-- Phones: the way to the lobby page, and to typing a game in afterwards --}}
            <div class="ph-cta-group">
                <button type="button" class="ph-cta" @click="openLobbyView()">
                    <span>Start a match</span>
                    <span class="ph-cta-sub">QR code, sides, free play</span>
                    <span aria-hidden="true" class="ph-cta-arrow">→</span>
                </button>
                <a href="/games/ping-pong/log" class="ph-cta-alt">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    Manual game entry
                </a>
            </div>

            {{-- ====== Body: standings + lobby ======================= --}}
            <div class="ph-body">

                {{-- ----- Lobby (the table's QR) ------------------------ --}}
                <aside class="ph-lobby">
                    <button type="button" class="ph-back" @click="closeLobbyView()">← Standings</button>

                    <div class="ph-lobby-head">
                        <h2 class="ph-lobby-title">Scan to play</h2>
                        <span class="ph-lobby-code">
                            <span x-text="mode === '2v2' ? 'Doubles' : 'Singles'"></span> lobby
                            <b x-text="lobbyCode || '———'"></b>
                        </span>
                    </div>

                    <template x-if="lobbyCode">
                        <div class="flex flex-col gap-4">
                            {{-- QR --}}
                            <div class="ph-qr relative self-center aspect-square bg-[#ffff] rounded-[10px] p-3 mb-5">
                                <div class="pph-qr-corners absolute inset-[3px] pointer-events-none">
                                    <span></span><span></span><span></span><span></span>
                                </div>
                                <div id="lobbyQrContainer" class="w-full h-full"></div>
                                <div class="absolute left-0 right-0 top-[calc(100%+6px)] text-center pph-mono text-[10px] tracking-[0.3em] uppercase text-[#f5ecd6]/45">Scan to join</div>
                            </div>

                            {{-- Perforation --}}
                            <div class="h-[2px] [background-image:repeating-linear-gradient(90deg,rgba(245,236,214,0.14)_0_5px,transparent_5px_10px)]"></div>

                            {{-- Sides roster --}}
                            <div class="grid grid-cols-[1fr_auto_1fr] gap-2 items-start">
                                <div class="flex flex-col gap-1.5 min-w-0">
                                    <span class="pph-mono text-[10px] tracking-[0.3em] uppercase text-[#ff5a4a]">Left</span>
                                    <div class="flex flex-col gap-1.5">
                                        <template x-for="p in lobbyLeftPlayers" :key="p.player_id">
                                            <div class="pph-slot-in pph-shadow-left rounded-lg px-3 py-2.5 font-semibold text-[13px] text-[#f5ecd6] bg-[#f5ecd6]/[0.06] border border-[#f5ecd6]/15 border-l-[3px] border-l-[#ff5a4a] truncate">
                                                <span class="flex items-center gap-2 min-w-0"><x-player-avatar-js name="p.player_name" url="p.avatar_url" size="sm" /><span class="truncate" x-text="p.player_name"></span></span>
                                            </div>
                                        </template>
                                        <template x-for="i in leftEmptySlots" :key="'left-empty-' + i">
                                            <div class="rounded-lg px-3 py-2.5 italic font-medium text-xs text-[#f5ecd6]/25 border border-dashed border-[#f5ecd6]/15">Empty seat</div>
                                        </template>
                                    </div>
                                </div>
                                <div class="relative self-center pt-4 pph-display text-[22px] tracking-[0.06em] text-[#f5ecd6]
                                            before:content-[''] before:absolute before:left-1/2 before:-translate-x-1/2 before:top-0.5 before:w-px before:h-2.5 before:bg-[#f5ecd6]/15
                                            after:content-[''] after:absolute after:left-1/2 after:-translate-x-1/2 after:bottom-0.5 after:w-px after:h-2.5 after:bg-[#f5ecd6]/15">VS</div>
                                <div class="flex flex-col gap-1.5 min-w-0 text-right items-end">
                                    <span class="pph-mono text-[10px] tracking-[0.3em] uppercase text-[#3ec8ff]">Right</span>
                                    <div class="flex flex-col gap-1.5 w-full">
                                        <template x-for="p in lobbyRightPlayers" :key="p.player_id">
                                            <div class="pph-slot-in pph-shadow-right rounded-lg px-3 py-2.5 font-semibold text-[13px] text-[#f5ecd6] bg-[#f5ecd6]/[0.06] border border-[#f5ecd6]/15 border-r-[3px] border-r-[#3ec8ff] truncate text-right">
                                                <span class="flex flex-row-reverse items-center gap-2 min-w-0"><x-player-avatar-js name="p.player_name" url="p.avatar_url" size="sm" /><span class="truncate" x-text="p.player_name"></span></span>
                                            </div>
                                        </template>
                                        <template x-for="i in rightEmptySlots" :key="'right-empty-' + i">
                                            <div class="rounded-lg px-3 py-2.5 italic font-medium text-xs text-[#f5ecd6]/25 border border-dashed border-[#f5ecd6]/15 text-right">Empty seat</div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            {{-- Free play: counts for stats, never moves ELO --}}
                            <button type="button" role="switch" :aria-checked="lobbyFreePlay"
                                    @click="toggleFreePlay()" :disabled="!hostToken"
                                    class="flex items-center justify-between gap-3 rounded-xl px-4 py-3 border transition cursor-pointer disabled:cursor-default"
                                    :class="lobbyFreePlay ? 'border-[#ffd166]/60 bg-[#ffd166]/10' : 'border-[#f5ecd6]/15 bg-[#f5ecd6]/[0.03]'">
                                <span class="flex flex-col items-start text-left">
                                    <span class="pph-mono text-xs font-bold tracking-[0.18em] uppercase"
                                          :class="lobbyFreePlay ? 'text-[#ffd166]' : 'text-[#f5ecd6]/70'">Free play</span>
                                    <span class="pph-mono text-[10px] tracking-[0.08em] text-[#f5ecd6]/45">No ELO change</span>
                                </span>
                                <span class="relative w-10 h-6 rounded-full transition flex-shrink-0"
                                      :class="lobbyFreePlay ? 'bg-[#ffd166]' : 'bg-[#f5ecd6]/20'">
                                    <span class="absolute top-1 left-1 w-4 h-4 rounded-full bg-[#06081b] transition-transform"
                                          :class="lobbyFreePlay && 'translate-x-4'"></span>
                                </span>
                            </button>

                            {{-- Office: where the table is, so that office's lights react. Asked once, then remembered
                                 on this device and hidden (forget it from /games/ping-pong/lights). --}}
                            <label x-show="offices.length && hostToken && !lobbyOfficeId" class="flex items-center justify-between gap-3 rounded-xl px-4 py-3 border border-[#f5ecd6]/15 bg-[#f5ecd6]/[0.03]">
                                <span class="flex flex-col items-start text-left">
                                    <span class="pph-mono text-xs font-bold tracking-[0.18em] uppercase text-[#f5ecd6]/70">Office</span>
                                    <span class="pph-mono text-[10px] tracking-[0.08em] text-[#f5ecd6]/45">Its lights follow the match</span>
                                </span>
                                <select x-model="lobbyOfficeId" @change="setLobbyOffice()" :disabled="!hostToken"
                                        class="rounded-lg px-2.5 py-1.5 text-[13px] font-semibold text-[#f5ecd6] bg-[#06081b] border border-[#f5ecd6]/20 focus:outline-none focus:border-[#f5ecd6]/45 disabled:opacity-60">
                                    <option value="">None</option>
                                    <template x-for="office in offices" :key="office.id">
                                        <option :value="String(office.id)" x-text="office.name" :selected="String(office.id) === lobbyOfficeId"></option>
                                    </template>
                                </select>
                            </label>

                            {{-- Start --}}
                            <button class="appearance-none border-0 mt-0.5 bg-[#f5ecd6] text-[#06081b] px-5 py-3.5 rounded-xl pph-display text-[22px] tracking-[0.06em] uppercase cursor-pointer transition shadow-[0_8px_22px_rgba(245,236,214,0.18)] hover:enabled:-translate-y-px hover:enabled:bg-[#fffaf0] hover:enabled:shadow-[0_12px_30px_rgba(245,236,214,0.28)] disabled:opacity-[0.35] disabled:cursor-not-allowed disabled:shadow-none disabled:bg-[#f5ecd6]/40"
                                    :disabled="!lobbyReady || loading || !hostToken"
                                    @click="startLobbyMatch()"
                                    x-show="hostToken">
                                <span x-show="!loading">Start match →</span>
                                <span x-show="loading">Starting…</span>
                            </button>
                            <div class="pph-mono text-[11px] tracking-[0.18em] uppercase text-[#f5ecd6]/45 text-center"
                                 x-show="!hostToken && lobbyCode">
                                Waiting for host to start…
                            </div>
                            <div class="pph-mono text-[10px] text-[#f5ecd6]/25 break-all text-center tracking-wide"
                                 x-text="lobbyJoinUrl"></div>
                        </div>
                    </template>

                    <template x-if="!lobbyCode">
                        <div class="flex items-center justify-center gap-3 py-16 pph-mono text-xs tracking-[0.2em] uppercase text-[#f5ecd6]/45">
                            <span class="pph-spin w-3.5 h-3.5 rounded-full border-2 border-[#f5ecd6]/15 border-t-[#f5ecd6]"></span>
                            Building lobby…
                        </div>
                    </template>
                </aside>

                {{-- ----- Standings -------------------------------------- --}}
                <main class="ph-board">

                    {{-- On court now --}}
                    <section x-show="liveMatches.length > 0" x-cloak class="ph-live">
                        <div class="ph-live-head"><span class="pph-pulse-dot"></span> On court now</div>
                        <template x-for="lm in liveMatches" :key="lm.id">
                            <a href="/games/ping-pong/watch" class="ph-live-row" :class="lm._flash && 'flash'">
                                <span class="ph-live-side">
                                    <span :class="lm.current_server_id === lm.player_left_id && 'serving'" x-text="lm.player_left?.name || '?'"></span>
                                    <template x-if="lm.mode === '2v2' && lm.team_left_player2">
                                        <span :class="lm.current_server_id === lm.team_left_player2_id && 'serving'" x-text="lm.team_left_player2?.name || '?'"></span>
                                    </template>
                                </span>
                                <span class="ph-live-score"><b class="l" x-text="lm.player_left_score ?? 0"></b><i>–</i><b class="r" x-text="lm.player_right_score ?? 0"></b></span>
                                <span class="ph-live-side r">
                                    <span :class="lm.current_server_id === lm.player_right_id && 'serving'" x-text="lm.player_right?.name || '?'"></span>
                                    <template x-if="lm.mode === '2v2' && lm.team_right_player2">
                                        <span :class="lm.current_server_id === lm.team_right_player2_id && 'serving'" x-text="lm.team_right_player2?.name || '?'"></span>
                                    </template>
                                </span>
                                <span class="ph-live-tag" x-text="lm.recording && lm.recording.status === 'recording' ? '● Rec' : 'Watch'"></span>
                            </a>
                        </template>
                    </section>

                    <div class="ph-board-head">
                        <h1 class="ph-title"><span x-text="mode === '2v2' ? 'Doubles' : 'Singles'"></span> standings</h1>
                        <div class="ph-tabs" x-show="officeLeaderboards.length > 0">
                            <button type="button" @click="leaderboardTab = 'all'" :class="leaderboardTab === 'all' && 'on'">All offices</button>
                            <template x-for="block in officeLeaderboards" :key="'tab-' + block.id">
                                <button type="button" @click="leaderboardTab = block.id" :class="leaderboardTab === block.id && 'on'" x-text="block.name"></button>
                            </template>
                        </div>
                    </div>

                    <div class="ph-scroll">
                        <template x-if="board.length > 0">
                            @include('games.ping-pong.partials.home-leaderboard-rows')
                        </template>
                        <p x-show="board.length === 0" class="ph-empty"
                           x-text="leaderboardTab === 'all' ? 'Nobody has played in the last 2 weeks. Be the first.' : 'Nobody from this office has played in the last 2 weeks.'"></p>

                        {{-- Latest results --}}
                        <section class="ph-recent" x-show="recentForMode.length > 0">
                            <h2 class="ph-h2">Latest results</h2>
                            <template x-for="m in recentForMode" :key="m.id">
                                <a class="ph-res" :href="'/games/ping-pong/matches/' + m.id">
                                    <span class="ph-res-w" x-text="m.left_won ? m.left_label : m.right_label"></span>
                                    <span class="ph-res-s" x-text="(m.left_won ? m.player_left_score : m.player_right_score) + '–' + (m.left_won ? m.player_right_score : m.player_left_score)"></span>
                                    <span class="ph-res-l" x-text="m.left_won ? m.right_label : m.left_label"></span>
                                    <span class="ph-res-t">
                                        <span x-show="m.free_play" class="ph-res-tag">free play</span>
                                        <span x-show="m.logged" class="ph-res-tag">logged</span>
                                        <span x-text="m.ended_at_human"></span>
                                    </span>
                                </a>
                            </template>
                        </section>

                        <nav class="ph-links">
                            <a href="/games/ping-pong/stats">Full stats →</a>
                            <a href="/games/ping-pong/recordings">Recordings</a>
                            <a href="/games/ping-pong/tournaments">Tournaments</a>
                            <a href="/games/ping-pong/watch">Watch live</a>
                            <a href="/games/ping-pong/lights">Lights</a>
                        </nav>
                    </div>
                </main>
            </div>
        </div>
    </template>

    {{-- The table screen: read from across the room, so everything is sized by the screen's height. --}}
    <style>
        .tb-side { position: relative; min-height: 0; min-width: 0; overflow: hidden; display: flex; flex-direction: column; align-items: center; justify-content: safe center; padding: clamp(10px, 1.6vh, 28px) clamp(12px, 1.6vw, 28px); border-radius: 26px; border: 2px solid; transition: border-color 0.3s, box-shadow 0.3s, background 0.3s; }
        .tb-left { --c: #ff5a4a; --glow: rgba(255, 90, 74, 0.45); border-color: rgba(255, 90, 74, 0.22); background: radial-gradient(130% 80% at 50% 100%, rgba(255, 90, 74, 0.16), rgba(255, 90, 74, 0.02) 70%); }
        .tb-right { --c: #3ec8ff; --glow: rgba(62, 200, 255, 0.42); border-color: rgba(62, 200, 255, 0.22); background: radial-gradient(130% 80% at 50% 100%, rgba(62, 200, 255, 0.15), rgba(62, 200, 255, 0.02) 70%); }
        .tb-left.is-serving { border-color: rgba(255, 90, 74, 0.8); box-shadow: inset 0 0 120px rgba(255, 90, 74, 0.16), 0 0 50px rgba(255, 90, 74, 0.2); }
        .tb-right.is-serving { border-color: rgba(62, 200, 255, 0.8); box-shadow: inset 0 0 120px rgba(62, 200, 255, 0.15), 0 0 50px rgba(62, 200, 255, 0.2); }
        .tb-side.is-point::after { content: ''; position: absolute; inset: 0; border-radius: inherit; pointer-events: none; box-shadow: inset 0 0 0 4px #ffd166; animation: tbPointPulse 1.4s ease-in-out infinite; }
        @keyframes tbPointPulse { 50% { opacity: 0.35; } }
        .tb-light { position: absolute; top: 0; left: 24px; right: 24px; height: 6px; border-radius: 0 0 999px 999px; }
        .tb-team { display: flex; flex-direction: column; align-items: center; gap: 0.6vh; max-width: 100%; min-width: 0; }
        .tb-player { display: flex; align-items: center; justify-content: center; gap: clamp(10px, 1.2vw, 18px); max-width: 100%; min-width: 0; }
        .tb-avatar { width: clamp(44px, 7vh, 84px) !important; height: clamp(44px, 7vh, 84px) !important; font-size: clamp(16px, 2.4vh, 28px) !important; }
        .tb-name { font-family: 'Anton', sans-serif; font-size: clamp(30px, 6vh, 80px); line-height: 0.95; text-transform: uppercase; color: var(--c); text-shadow: 0 0 30px var(--glow); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; min-width: 0; }
        .tb-team .is-partner .tb-name { font-size: clamp(22px, 4vh, 52px); color: rgba(245, 236, 214, 0.5); text-shadow: none; }
        .tb-team .is-partner .tb-avatar { width: clamp(34px, 5vh, 60px) !important; height: clamp(34px, 5vh, 60px) !important; opacity: 0.7; }
        .tb-serve { display: inline-flex; align-items: center; gap: 12px; margin-top: 1.6vh; font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: clamp(13px, 1.9vh, 22px); letter-spacing: 0.24em; text-transform: uppercase; color: #ffd166; }
        .tb-ball { width: clamp(14px, 2.2vh, 24px); aspect-ratio: 1; border-radius: 50%; background: radial-gradient(circle at 35% 30%, #fff, #f5ecd6 45%, #cdbb93); box-shadow: 0 0 18px rgba(255, 209, 102, 0.65); animation: tbBounce 0.9s cubic-bezier(0.5, 0, 0.5, 1) infinite; }
        @keyframes tbBounce { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-0.9vh); } }
        .tb-score { font-family: 'Anton', sans-serif; font-size: clamp(96px, 27vh, 420px); line-height: 0.92; color: var(--c); text-shadow: 0 0 70px var(--glow); font-variant-numeric: tabular-nums; margin: 0.6vh 0; }
        .tb-digits { display: inline-block; animation: tbPop 0.5s cubic-bezier(0.2, 1.5, 0.4, 1); }
        @keyframes tbPop { from { transform: scale(0.72); opacity: 0.25; } to { transform: scale(1); opacity: 1; } }
        .tb-buttons { display: flex; gap: 18px; margin-top: 0.6vh; }
        .tb-btn { width: clamp(56px, 8vh, 88px); height: clamp(56px, 8vh, 88px); border-radius: 50%; border: 2px solid; background: rgba(6, 8, 27, 0.4); font-size: clamp(28px, 4vh, 44px); font-weight: 700; line-height: 1; transition: background 0.15s, transform 0.15s; }
        .tb-btn:hover { transform: scale(1.06); }
        .tb-btn.is-minus { border-color: rgba(255, 90, 74, 0.4); color: #ff5a4a; }
        .tb-btn.is-minus:hover { background: rgba(255, 90, 74, 0.2); }
        .tb-btn.is-plus { border-color: rgba(155, 231, 196, 0.45); color: #9be7c4; }
        .tb-btn.is-plus:hover { background: rgba(155, 231, 196, 0.2); }

        .tb-moment { position: absolute; left: 50%; top: 0; transform: translateX(-50%); display: inline-flex; align-items: baseline; gap: 14px; padding: 6px 22px; border-radius: 999px; font-family: 'Anton', sans-serif; font-size: clamp(22px, 3.4vh, 40px); line-height: 1.1; text-transform: uppercase; white-space: nowrap; animation: tbPop 0.5s cubic-bezier(0.2, 1.5, 0.4, 1); z-index: 2; }
        .tb-moment b { font-weight: 400; color: #f5ecd6; }
        .tb-moment.is-left { background: rgba(255, 90, 74, 0.18); border: 2px solid #ff5a4a; color: #ff5a4a; }
        .tb-moment.is-right { background: rgba(62, 200, 255, 0.16); border: 2px solid #3ec8ff; color: #3ec8ff; }
        .tb-moment.is-deuce { background: rgba(255, 209, 102, 0.16); border: 2px solid #ffd166; color: #ffd166; }

        .tb-center { display: flex; flex-direction: column; gap: clamp(10px, 1.4vh, 16px); min-height: 0; min-width: 0; }
        .tb-odds { flex-shrink: 0; padding: clamp(10px, 1.4vh, 16px) 18px; border-radius: 20px; border: 1px solid rgba(245, 236, 214, 0.1); background: rgba(6, 8, 27, 0.5); }
        .tb-odds-row { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; }
        .tb-odds-v { font-family: 'Anton', sans-serif; font-size: clamp(24px, 3.6vh, 44px); line-height: 1; }
        .tb-odds-v.is-left { color: #ff5a4a; }
        .tb-odds-v.is-right { color: #3ec8ff; }
        .tb-odds-k { font-family: 'JetBrains Mono', monospace; font-size: clamp(11px, 1.4vh, 15px); font-weight: 700; letter-spacing: 0.22em; text-transform: uppercase; color: rgba(245, 236, 214, 0.5); }
        .tb-odds-bar { display: flex; height: clamp(8px, 1.1vh, 14px); margin-top: 1vh; border-radius: 999px; overflow: hidden; background: #3ec8ff; }
        .tb-odds-bar i { display: block; height: 100%; background: #ff5a4a; border-right: 3px solid #06081b; transition: width 0.6s ease-out; }

        .tb-chat { flex: 1; min-height: 0; display: flex; flex-direction: column; padding: clamp(12px, 1.8vh, 24px); border-radius: 24px; border: 2px solid rgba(245, 236, 214, 0.1); background: rgba(6, 8, 27, 0.55); }
        .tb-chat-h { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; flex-shrink: 0; }
        .tb-chat-t { font-family: 'Anton', sans-serif; font-size: clamp(28px, 4vh, 48px); line-height: 1; text-transform: uppercase; color: #f5ecd6; }
        .tb-chat-n { font-family: 'JetBrains Mono', monospace; font-size: clamp(12px, 1.5vh, 16px); letter-spacing: 0.14em; text-transform: uppercase; color: rgba(245, 236, 214, 0.45); }
        .tb-viewers { flex-shrink: 0; margin: 1vh 0; padding-bottom: 1vh; border-bottom: 1px solid rgba(245, 236, 214, 0.1); }
        .tb-viewers [data-viewers-list] { font-size: clamp(11px, 1.5vh, 16px); gap: 8px; }
        .tb-viewers [data-viewers-list] .player-avatar { width: clamp(16px, 2.2vh, 24px) !important; height: clamp(16px, 2.2vh, 24px) !important; font-size: 9px !important; }
        .tb-msgs { flex: 1; min-height: 0; overflow-y: auto; display: flex; flex-direction: column; gap: clamp(8px, 1.2vh, 14px); padding-right: 4px; scrollbar-width: none; -webkit-mask-image: linear-gradient(to bottom, transparent 0, #000 36px); mask-image: linear-gradient(to bottom, transparent 0, #000 36px); }
        .tb-msgs::-webkit-scrollbar { display: none; }
        .tb-msgs > div { transition: opacity 0.4s; }
        .tb-msg { display: flex; gap: clamp(10px, 1vw, 14px); align-items: flex-start; padding: clamp(10px, 1.4vh, 16px) clamp(12px, 1vw, 18px); border-radius: 18px; background: rgba(245, 236, 214, 0.05); border: 1px solid rgba(245, 236, 214, 0.08); }
        .tb-msg.is-newest { background: rgba(255, 209, 102, 0.08); border-color: rgba(255, 209, 102, 0.4); animation: tbIn 0.4s ease-out; }
        @keyframes tbIn { from { transform: translateY(12px); opacity: 0; } to { transform: none; opacity: 1; } }
        .tb-msg-avatar { width: clamp(32px, 4.6vh, 52px) !important; height: clamp(32px, 4.6vh, 52px) !important; font-size: clamp(12px, 1.6vh, 18px) !important; margin-top: 2px; }
        .tb-msg-main { min-width: 0; flex: 1; }
        .tb-msg-h { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; }
        .tb-msg-name { font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: clamp(13px, 1.8vh, 20px); letter-spacing: 0.1em; text-transform: uppercase; color: #ffd166; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .tb-msg-time { flex: none; font-family: 'JetBrains Mono', monospace; font-size: clamp(11px, 1.4vh, 15px); color: rgba(245, 236, 214, 0.38); }
        .tb-msg-body { margin: 0.4vh 0 0; font-size: clamp(22px, 3.3vh, 40px); line-height: 1.18; font-weight: 600; color: #f5ecd6; overflow-wrap: anywhere; }
        .tb-msg-gif { margin-top: 0.8vh; }
        .tb-msg-gif img { display: block; max-width: 100%; max-height: clamp(150px, 24vh, 320px); width: auto; border-radius: 12px; background: rgba(245, 236, 214, 0.04); }
        .tb-msg-gif > span { display: block; margin-top: 4px; font-family: 'JetBrains Mono', monospace; font-size: clamp(11px, 1.4vh, 15px); color: rgba(245, 236, 214, 0.45); }
        .tb-join { margin: 0; padding: 0 4px; font-family: 'JetBrains Mono', monospace; font-size: clamp(14px, 2vh, 22px); line-height: 1.3; color: #ffff55; text-shadow: 2px 2px 0 #3f3f15; overflow-wrap: anywhere; }
        .tb-empty { margin: auto; text-align: center; padding: 2vh 1vw; }
        .tb-empty-t { font-family: 'Anton', sans-serif; font-size: clamp(26px, 4vh, 46px); text-transform: uppercase; color: rgba(245, 236, 214, 0.55); }
        .tb-empty-s { margin-top: 0.6vh; font-size: clamp(14px, 1.9vh, 20px); color: rgba(245, 236, 214, 0.4); }
        .tb-elo { width: 100%; display: flex; justify-content: center; flex-shrink: 0; }
        .tb-elo > div { margin-top: 1.2vh !important; }
        /* 2v2: one column per teammate, the stakes only, so the card is no taller than 1v1's. */
        .tb-side.is-2v2 .tb-score { font-size: clamp(96px, 24vh, 360px); }
        .tb-side.is-2v2 .tb-elo > div { display: grid; grid-template-columns: 1fr 1fr; gap: 0 22px; max-width: 580px; }
        .tb-side.is-2v2 .tb-elo > div > div { margin-bottom: 0 !important; gap: 6px !important; min-width: 0; }
        .tb-side.is-2v2 .tb-elo .pt-1\.5, .tb-side.is-2v2 .tb-elo .-mt-1\.5 { display: none !important; }
        .tb-side.is-2v2 .tb-elo span[class*="text-[28px]"] { font-size: 22px !important; }
        .tb-side.is-2v2 .tb-elo span[class*="text-[13px]"] { font-size: 11px !important; letter-spacing: 0.12em !important; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        /* A short screen keeps the stakes to "if wins" and "if loses". */
        @media (max-height: 880px) {
            .tb-score { font-size: clamp(96px, 25vh, 300px); }
            .tb-side.is-2v2 .tb-score { font-size: clamp(88px, 20vh, 260px); }
            .tb-elo > div { padding: 10px 18px !important; }
            .tb-side:not(.is-2v2) .tb-elo .border-b, .tb-elo .pt-1\.5, .tb-elo .-mt-1\.5 { display: none !important; }
            .tb-elo .gap-2\.5 { gap: 4px !important; }
        }
        @media (max-width: 1023px) {
            .tb-score { font-size: clamp(90px, 22vh, 220px); }
            .tb-name { font-size: clamp(22px, 4.4vh, 48px); }
            .tb-moment { position: static; transform: none; order: 3; flex-basis: 100%; justify-content: center; font-size: 22px; padding: 4px 14px; }
            .tb-msgs { min-height: 32vh; }
        }
        /* Phones: two narrow columns, so names wrap smaller and the stakes go. */
        @media (max-width: 640px) {
            .tb-side { padding: 12px 8px; border-radius: 18px; }
            .tb-player { flex-direction: column; gap: 6px; }
            .tb-name { font-size: 24px; white-space: normal; text-align: center; overflow-wrap: anywhere; }
            .tb-team .is-partner .tb-name { font-size: 18px; }
            .tb-avatar { width: 40px !important; height: 40px !important; font-size: 15px !important; }
            .tb-score { font-size: 120px; }
            .tb-elo { display: none; }
            .tb-msg-body { font-size: 20px; }
        }
    </style>

    {{-- The win screen: who won, read from across the room, for a few seconds after the last point. --}}
    <style>
        .won { --c: #ff5a4a; --glow: rgba(255, 90, 74, 0.5); --wash: rgba(255, 90, 74, 0.2); position: relative; flex: 1; min-height: 0; overflow: hidden; border-radius: 28px; display: flex; flex-direction: column; align-items: center; justify-content: safe center; gap: clamp(10px, 2.2vh, 30px); padding: clamp(18px, 3vh, 44px) clamp(16px, 3vw, 48px); background: radial-gradient(120% 90% at 50% 0%, var(--wash), transparent 65%), #06081b; border: 2px solid var(--c); box-shadow: inset 0 0 160px var(--wash), 0 0 60px var(--wash); text-align: center; }
        .won-right { --c: #3ec8ff; --glow: rgba(62, 200, 255, 0.5); --wash: rgba(62, 200, 255, 0.18); }
        .won-confetti { position: absolute; inset: 0; pointer-events: none; overflow: hidden; }
        .won-confetti i { position: absolute; top: -40px; border-radius: 2px; background: var(--c); opacity: 0.9; animation-name: wonFall; animation-timing-function: linear; animation-iteration-count: infinite; }
        .won-confetti i.is-cream { background: #f5ecd6; }
        @keyframes wonFall { to { transform: translateY(115vh) rotate(var(--spin)); } }
        .won > :not(.won-confetti) { position: relative; }
        .won-kicker { display: flex; gap: 18px; align-items: center; font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: clamp(13px, 1.9vh, 22px); letter-spacing: 0.26em; text-transform: uppercase; color: rgba(245, 236, 214, 0.6); }
        .won-kicker span + span::before { content: '·'; margin-right: 18px; color: rgba(245, 236, 214, 0.3); }
        .won-who { display: flex; align-items: center; justify-content: center; gap: clamp(14px, 2vw, 30px); max-width: 100%; animation: wonRise 0.7s cubic-bezier(0.2, 1.4, 0.4, 1) both; }
        .won-avatars { display: flex; flex: none; }
        .won-avatars > * + * { margin-left: -18px; }
        .won-avatar { width: clamp(64px, 12vh, 150px) !important; height: clamp(64px, 12vh, 150px) !important; font-size: clamp(22px, 4vh, 50px) !important; box-shadow: 0 0 0 4px #06081b, 0 0 40px var(--glow); }
        .won-name { font-family: 'Anton', sans-serif; font-size: clamp(48px, 13vh, 170px); line-height: 0.9; text-transform: uppercase; color: var(--c); text-shadow: 0 0 60px var(--glow); min-width: 0; overflow-wrap: anywhere; }
        .won-wins { display: block; font-size: 0.42em; color: #f5ecd6; text-shadow: none; letter-spacing: 0.04em; }
        @keyframes wonRise { from { transform: translateY(30px) scale(0.92); opacity: 0; } to { transform: none; opacity: 1; } }
        .won-score { display: flex; align-items: center; gap: clamp(16px, 2.5vw, 40px); font-family: 'Anton', sans-serif; font-size: clamp(80px, 22vh, 280px); line-height: 0.9; font-variant-numeric: tabular-nums; animation: wonRise 0.7s 0.15s cubic-bezier(0.2, 1.4, 0.4, 1) both; }
        .won-score .is-left { color: #ff5a4a; }
        .won-score .is-right { color: #3ec8ff; }
        .won-score .is-lost { opacity: 0.35; }
        .won-score .is-won { text-shadow: 0 0 70px var(--glow); }
        .won-dash { font-size: 0.45em; color: rgba(245, 236, 214, 0.3); }
        .won-elo { display: flex; gap: clamp(12px, 2vw, 28px); justify-content: center; flex-wrap: wrap; animation: wonRise 0.7s 0.3s cubic-bezier(0.2, 1.4, 0.4, 1) both; }
        .won-elo-card { min-width: clamp(220px, 22vw, 380px); padding: clamp(10px, 1.6vh, 20px) clamp(16px, 1.6vw, 26px); border-radius: 20px; background: rgba(6, 8, 27, 0.65); border: 1px solid rgba(245, 236, 214, 0.12); text-align: left; }
        .won-elo-card.is-left { border-top: 4px solid #ff5a4a; }
        .won-elo-card.is-right { border-top: 4px solid #3ec8ff; }
        .won-elo-name { font-family: 'JetBrains Mono', monospace; font-weight: 700; font-size: clamp(12px, 1.6vh, 18px); letter-spacing: 0.16em; text-transform: uppercase; color: rgba(245, 236, 214, 0.6); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 30vw; }
        .won-elo-row { display: flex; align-items: baseline; gap: 12px; margin-top: 4px; font-family: 'JetBrains Mono', monospace; }
        .won-elo-delta { font-family: 'Anton', sans-serif; font-size: clamp(32px, 6vh, 72px); line-height: 1; }
        .won-elo-delta.is-up { color: #9be7c4; }
        .won-elo-delta.is-down { color: #ff5a4a; }
        .won-elo-to { font-size: clamp(14px, 2vh, 24px); color: rgba(245, 236, 214, 0.55); }
        .won-elo-to b { color: #f5ecd6; }
        .won-elo-bonus { margin-top: 2px; font-family: 'JetBrains Mono', monospace; font-size: clamp(11px, 1.4vh, 15px); color: #ffd166; }
        .won-note { font-family: 'JetBrains Mono', monospace; font-size: clamp(13px, 1.8vh, 20px); letter-spacing: 0.12em; text-transform: uppercase; color: rgba(245, 236, 214, 0.5); }
        .won-actions { display: flex; gap: 16px; flex-wrap: wrap; justify-content: center; animation: wonRise 0.7s 0.45s cubic-bezier(0.2, 1.4, 0.4, 1) both; }
        .won-btn { display: inline-flex; align-items: center; gap: 14px; padding: clamp(12px, 1.8vh, 20px) clamp(22px, 2vw, 36px); border-radius: 999px; font-family: 'Anton', sans-serif; font-size: clamp(20px, 3vh, 36px); text-transform: uppercase; letter-spacing: 0.02em; cursor: pointer; transition: transform 0.15s; }
        .won-btn:hover { transform: scale(1.04); }
        .won-btn kbd { font-family: 'JetBrains Mono', monospace; font-size: 0.45em; padding: 3px 8px; border-radius: 6px; border: 1px solid currentColor; opacity: 0.6; }
        .won-btn.is-primary { background: var(--c); color: #06081b; border: 0; box-shadow: 0 0 40px var(--glow); }
        .won-btn.is-ghost { background: transparent; color: #f5ecd6; border: 2px solid rgba(245, 236, 214, 0.3); }
        .won-btn[disabled] { opacity: 0.5; cursor: wait; }
        .won-count { font-family: 'JetBrains Mono', monospace; font-size: 0.5em; opacity: 0.7; }
        @media (max-width: 640px) {
            .won-who { flex-direction: column; gap: 10px; }
            .won-avatar { width: 72px !important; height: 72px !important; font-size: 26px !important; }
            .won-name { font-size: 52px; }
            .won-score { font-size: 120px; }
            .won-elo-card { min-width: 0; flex: 1 1 140px; }
            .won-elo-row { flex-direction: column; align-items: flex-start; gap: 2px; }
            .won-elo-delta { font-size: 40px; }
            .won-elo-to { white-space: nowrap; font-size: 14px; }
            .won-btn { font-size: 22px; }
        }
    </style>

    <!-- SCREEN: WON -->
    <template x-if="screen === 'won'">
        <div class="won" :class="'won-' + winnerSide()" data-win-screen>
            <div class="won-confetti" aria-hidden="true">
                <template x-for="piece in wonConfetti()" :key="piece.i">
                    <i :class="piece.cream && 'is-cream'"
                       :style="`left:${piece.left}%;width:${piece.size}px;height:${Math.round(piece.size * 0.45)}px;animation-delay:${piece.delay}s;animation-duration:${piece.duration}s;--spin:${piece.spin}deg`"></i>
                </template>
            </div>

            <div class="won-kicker">
                <span x-text="match.tournament_id ? 'Tournament match' : (match.free_play ? 'Free play' : 'Match over')"></span>
                <span x-text="timerDisplay"></span>
            </div>

            <div class="won-who">
                <div class="won-avatars">
                    <x-player-avatar-js name="match['player_' + winnerSide()]?.name" url="match['player_' + winnerSide()]?.avatar_url" size="lg" class="won-avatar" />
                    <template x-if="mode === '2v2'">
                        <x-player-avatar-js name="match['team_' + winnerSide() + '_player2']?.name" url="match['team_' + winnerSide() + '_player2']?.avatar_url" size="lg" class="won-avatar" />
                    </template>
                </div>
                <div class="won-name">
                    <span x-text="tableSideName(winnerSide())"></span>
                    <span class="won-wins" x-text="mode === '2v2' ? 'win the match' : 'wins the match'"></span>
                </div>
            </div>

            <div class="won-score" data-win-score>
                <span class="is-left" :class="winnerSide() === 'left' ? 'is-won' : 'is-lost'" x-text="match.player_left_score ?? 0"></span>
                <span class="won-dash">–</span>
                <span class="is-right" :class="winnerSide() === 'right' ? 'is-won' : 'is-lost'" x-text="match.player_right_score ?? 0"></span>
            </div>

            <template x-if="wonElo('left') && wonElo('right')">
                <div class="won-elo" data-win-elo>
                    <template x-for="side in ['left', 'right']" :key="side">
                        <div class="won-elo-card" :class="'is-' + side">
                            <div class="won-elo-name" x-text="tableSideName(side)"></div>
                            <div class="won-elo-row">
                                <span class="won-elo-delta" :class="wonElo(side).total >= 0 ? 'is-up' : 'is-down'"
                                      x-text="(wonElo(side).total >= 0 ? '+' : '') + wonElo(side).total"></span>
                                <span class="won-elo-to" x-show="mode !== '2v2' && wonElo(side).after !== null">
                                    <span x-text="wonElo(side).before"></span> → <b x-text="wonElo(side).after"></b>
                                </span>
                                <span class="won-elo-to" x-show="mode === '2v2'">team ELO</span>
                            </div>
                            <div class="won-elo-bonus" x-show="wonElo(side).bonus > 0" x-text="'incl. +' + wonElo(side).bonus + ' streak bonus'"></div>
                        </div>
                    </template>
                </div>
            </template>
            <template x-if="match.free_play || match.tournament_id">
                <div class="won-note" x-text="match.tournament_id ? 'Tournament match: no ELO change' : 'Free play: no ELO change'"></div>
            </template>

            <div class="won-actions">
                <template x-if="!readOnly && !match.tournament_id">
                    <button type="button" class="won-btn is-primary" @click="rematchFromWinScreen()" :disabled="rematching">
                        <span x-text="rematching ? 'Setting up…' : 'Rematch'"></span><kbd>R</kbd>
                    </button>
                </template>
                <button type="button" class="won-btn is-ghost" @click="leaveWinScreen()">
                    <span x-text="match.tournament_id ? 'Bracket' : 'Match report'"></span>
                    <span class="won-count" x-text="wonCountdown + 's'"></span>
                    <kbd x-show="!readOnly">Enter</kbd>
                </button>
            </div>
        </div>
    </template>

    <!-- SCREEN: PLAYING -->
    <template x-if="screen === 'playing'">
        <div class="pph-stage relative flex flex-col gap-4 flex-1 min-h-0 overflow-hidden rounded-3xl p-5 md:p-7">

            {{-- ===== Top bar: mode + the moment + clock + timer ===== --}}
            <header class="pph-net relative flex flex-wrap lg:flex-nowrap items-center justify-between gap-x-4 gap-y-2 pb-3 flex-shrink-0">
                <template x-if="tableMoment()">
                    <div class="tb-moment" :class="'is-' + (tableMoment().side || 'deuce')" data-table-moment>
                        <span x-text="tableMoment().label"></span>
                        <b x-show="tableMoment().who" x-text="tableMoment().who"></b>
                    </div>
                </template>
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#ff5a4a]/15 border border-[#ff5a4a]/35 text-[#ff5a4a] pph-mono text-[10px] font-bold tracking-[0.18em] uppercase">
                        <span class="pph-flicker w-1.5 h-1.5 rounded-full bg-[#ff5a4a]"></span>
                        Live ·
                        <span x-text="mode === '2v2' ? '2v2 · First to 11' : 'First to 11'"></span>
                    </span>
                    <span x-show="match?.free_play" x-cloak
                          class="inline-flex items-center px-3 py-1 rounded-full bg-[#ffd166]/15 border border-[#ffd166]/40 text-[#ffd166] pph-mono text-[10px] font-bold tracking-[0.18em] uppercase">Free play</span>
                </div>
                <div class="flex items-baseline gap-5">
                    <span class="pph-mono font-bold text-[#f5ecd6] text-[clamp(28px,2.8vw,40px)] tracking-[0.06em] tabular-nums" x-text="clockDisplay"></span>
                    <span class="pph-mono text-[#f5ecd6]/50 text-[clamp(14px,1.4vw,18px)] tabular-nums tracking-[0.04em]" x-text="timerDisplay"></span>
                </div>
            </header>

            {{-- ===== Optional live video preview ===== --}}
            <div x-show="hlsInstance" class="flex justify-center mb-1 flex-shrink-0">
                <div class="relative w-full max-w-[420px] aspect-video bg-black rounded-xl overflow-hidden border border-[#f5ecd6]/15">
                    <video id="livePlayer" muted autoplay playsinline class="w-full h-full object-cover"></video>
                    <div class="absolute top-2 left-2 inline-flex items-center gap-1.5 bg-black/60 px-2 py-0.5 rounded-md pph-mono text-[10px] font-bold tracking-[0.16em] uppercase text-white">
                        <span class="pph-flicker w-1.5 h-1.5 rounded-full bg-[#ff5a4a]"></span>
                        Live
                    </div>
                    <a :href="'/games/ping-pong/watch'" target="_blank"
                       class="absolute top-2 right-2 bg-black/60 px-2 py-0.5 rounded-md text-white pph-mono text-[10px] uppercase tracking-[0.14em] no-underline">Full screen →</a>
                </div>
            </div>

            {{-- ===== Two sides, the chat between them ===== --}}
            <div class="grid grid-cols-2 lg:grid-cols-[5fr_4fr_5fr] gap-4 md:gap-5 flex-1 min-h-0">

                @include('games.ping-pong.partials.table-side', ['side' => 'left'])

                {{-- The middle: who's likely to win, then the viewers' chat (read-only here; they post from
                     /watch), big enough to read from the table. Below lg it drops under both sides. --}}
                <section data-chat-column class="tb-center order-last lg:order-none col-span-2 lg:col-span-1">
                    <div class="tb-odds" x-show="mode === '1v1' && match.win_probability && !match.is_complete" data-table-odds>
                        <div class="tb-odds-row">
                            <span class="tb-odds-v is-left" x-text="(match.win_probability?.left ?? 50) + '%'"></span>
                            <span class="tb-odds-k">Win chance</span>
                            <span class="tb-odds-v is-right" x-text="(match.win_probability?.right ?? 50) + '%'"></span>
                        </div>
                        <div class="tb-odds-bar"><i :style="`width:${match.win_probability?.left ?? 50}%`"></i></div>
                    </div>

                    <div class="tb-chat">
                        <header class="tb-chat-h">
                            <span class="tb-chat-t">Chat</span>
                            <span class="tb-chat-n" x-text="chatMessageCount() + ' msgs'"></span>
                        </header>
                        <div class="tb-viewers">
                            @include('games.ping-pong.partials.viewers-list')
                        </div>

                        <div data-chat-scroll class="tb-msgs">
                            <template x-if="chatMessages.length === 0">
                                <div class="tb-empty">
                                    <div class="tb-empty-t">Quiet in here</div>
                                    <div class="tb-empty-s">Messages from the live stream show up here.</div>
                                </div>
                            </template>
                            <template x-for="(message, index) in chatMessages" :key="'chat-' + message.id">
                                <div :style="`opacity:${chatFade(index)}`">
                                    <template x-if="message.type === 'join'">
                                        <p data-chat-join class="tb-join"><span x-text="message.player.name"></span> joined the chat</p>
                                    </template>
                                    <template x-if="message.type !== 'join'">
                                        <div class="tb-msg" :class="index === chatMessages.length - 1 && 'is-newest'">
                                            <x-player-avatar-js name="message.player.name" url="message.player.avatar_url" size="md" class="tb-msg-avatar" />
                                            <div class="tb-msg-main">
                                                <div class="tb-msg-h">
                                                    <span class="tb-msg-name" x-text="message.player.name"></span>
                                                    <span class="tb-msg-time" x-text="chatTime(message.created_at)"></span>
                                                </div>
                                                <template x-if="message.gif">
                                                    <div class="tb-msg-gif">
                                                        <img :src="message.gif.preview_url" :alt="message.gif.title" loading="lazy"
                                                             :style="`aspect-ratio: ${message.gif.width || 4} / ${message.gif.height || 3}`">
                                                        <span>/giphy <span x-text="message.body"></span></span>
                                                    </div>
                                                </template>
                                                <template x-if="!message.gif">
                                                    <p class="tb-msg-body" x-text="message.body"></p>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </section>

                @include('games.ping-pong.partials.table-side', ['side' => 'right'])
            </div>

            {{-- ===== Viewer joins: a named viewer arriving on /watch gets a toast ===== --}}
            <div class="!fixed top-4 left-1/2 -translate-x-1/2 !z-[90] flex flex-col items-center gap-2 pointer-events-none">
                <template x-for="join in viewerJoins" :key="join.key">
                    <div data-viewer-join
                         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                         class="px-5 py-2 rounded-full bg-[#06081b]/90 border border-[#ffd166]/40 backdrop-blur-sm pph-mono text-[clamp(13px,1.6vh,18px)] tracking-[0.12em] uppercase text-[#f5ecd6]/85 shadow-lg">
                        <span class="text-[#ffd166] font-bold" x-text="join.name"></span> is watching
                    </div>
                </template>
            </div>

            {{-- ===== Chat flash: each new viewer message takes the whole screen for 5s ===== --}}
            <div x-show="chatFlash" x-cloak
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-300" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                 @click="dismissChatFlash()"
                 @resize.window.debounce.150ms="fitChatFlash()"
                 data-chat-flash
                 class="!fixed inset-0 !z-[100] flex flex-col bg-[#06081b] px-[4vw] py-[4vh] cursor-pointer">
                <div class="flex-shrink-0 text-center font-bold tracking-[0.04em] text-[#ffd166] text-[clamp(32px,7vh,96px)] truncate" x-text="chatFlash?.player?.name"></div>
                {{-- Font size is set by fitChatFlash() so the message fills this box. --}}
                <div data-chat-flash-box class="flex-1 min-h-0 flex items-center justify-center overflow-hidden">
                    <p data-chat-flash-body x-show="!chatFlash?.gif"
                       class="m-0 max-w-full text-center font-bold leading-[1.12] tracking-[-0.01em] text-[#f5ecd6] [text-wrap:balance]"
                       x-text="chatFlash?.body"></p>
                    {{-- A /giphy message fills the box with its GIF instead. --}}
                    <template x-if="chatFlash?.gif">
                        <img data-chat-flash-gif :src="chatFlash.gif.url" :alt="chatFlash.gif.title"
                             class="block w-full h-full object-contain rounded-2xl">
                    </template>
                </div>
                <div x-show="chatFlash?.gif" class="flex-shrink-0 mt-[2vh] text-center pph-mono text-[clamp(14px,2.4vh,28px)] tracking-[0.1em] text-[#f5ecd6]/55 truncate">
                    /giphy <span x-text="chatFlash?.body"></span>
                </div>
            </div>

            {{-- ===== Bottom hint ===== --}}
            <div class="text-center pph-mono text-[10px] tracking-[0.16em] uppercase text-[#f5ecd6]/35 flex-shrink-0" x-show="!readOnly">
                <span class="inline-flex flex-wrap items-center justify-center gap-x-3 gap-y-1">
                    <span><kbd class="inline-block px-1.5 py-0.5 rounded bg-[#f5ecd6]/[0.08] border border-[#f5ecd6]/15 text-[#f5ecd6]/70 text-[10px]">↑</kbd> left +1</span>
                    <span><kbd class="inline-block px-1.5 py-0.5 rounded bg-[#f5ecd6]/[0.08] border border-[#f5ecd6]/15 text-[#f5ecd6]/70 text-[10px]">↓</kbd> left −1</span>
                    <span><kbd class="inline-block px-1.5 py-0.5 rounded bg-[#f5ecd6]/[0.08] border border-[#f5ecd6]/15 text-[#f5ecd6]/70 text-[10px]">→</kbd> right +1</span>
                    <span><kbd class="inline-block px-1.5 py-0.5 rounded bg-[#f5ecd6]/[0.08] border border-[#f5ecd6]/15 text-[#f5ecd6]/70 text-[10px]">←</kbd> right −1</span>
                    <span class="text-[#f5ecd6]/25">·</span>
                    <span><kbd class="inline-block px-1.5 py-0.5 rounded bg-[#f5ecd6]/[0.08] border border-[#f5ecd6]/15 text-[#f5ecd6]/70 text-[10px]">⌫</kbd> abandon</span>
                </span>
            </div>
            <div class="text-center flex-shrink-0" x-show="readOnly">
                <a href="/games/ping-pong/watch"
                   class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full border border-[#f5ecd6]/15 text-[#f5ecd6]/65 no-underline pph-mono text-[11px] tracking-[0.16em] uppercase hover:text-[#f5ecd6] hover:border-[#f5ecd6]/30 hover:bg-[#f5ecd6]/[0.04] transition">
                    ← Watch live stream
                </a>
            </div>
        </div>
    </template>

    <!-- Abandon Confirm -->
    <template x-if="showAbandonConfirm">
        <div class="pp-confirm-overlay" @click.self="showAbandonConfirm = false">
            <div class="pp-confirm-box">
                <h3>Abandon Match?</h3>
                <p>This match will be discarded.</p>
                <div class="pp-confirm-buttons">
                    <button class="pp-btn-cancel" @click="showAbandonConfirm = false">Cancel</button>
                    <button class="pp-btn-danger" @click="abandonMatch()">Abandon</button>
                </div>
            </div>
        </div>
    </template>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/hls.js@1.5.17/dist/hls.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/pusher-js@8.4.0/dist/web/pusher.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>
@include('games.ping-pong.partials.elo-preview-script')
@include('games.ping-pong.partials.chat-script')
@include('games.ping-pong.partials.viewers-script')
<script>
function pingPong() {
    return {
        ...pingPongEloPreview(),
        ...pingPongChat(),
        ...pingPongViewers(),

        API: '/games/ping-pong/api',
        csrf: document.querySelector('meta[name="csrf-token"]').content,

        preloadedMatchId: @json($preloadedMatchId ?? null),
        readOnly: @json($readOnly ?? !empty($preloadedMatchId)),

        screen: 'home',
        WON_SECONDS: 15,
        wonCountdown: 0,
        wonTimer: null,
        rematching: false,
        mode: '1v1',
        leaderboard: [],
        offices: [],
        officeLeaderboards: [],
        leaderboardTab: 'all',

        // Each ranked player's ELO day by day this season (the standings' lines), on one shared scale
        seasonDates: [],
        seasonLines: {},
        seasonRange: [1200, 1200],
        recent: [],

        // Phones: 'board' (the standings) or 'lobby' (the lobby page, ?view=new)
        narrow: false,
        mobileView: 'board',

        // Lobby state
        lobbyCode: '',
        hostToken: '',
        lobbyFreePlay: false,
        lobbyOfficeId: '',
        lobbyParticipants: [],
        lobbyJoinUrl: '',

        // Live matches
        liveMatches: [],
        liveChannel: null,

        // Match state
        match: {},

        // Timer
        timerDisplay: '00:00',
        clockDisplay: '',
        timerInterval: null,
        clockInterval: null,
        matchStartTime: null,

        showAbandonConfirm: false,
        loading: false,
        hlsInstance: null,

        echo: null,
        lobbyChannel: null,
        matchChannel: null,
        wsStatus: 'connecting',

        async init() {
            this.startClock();
            // Chat is per match: follow whichever match is on the playing screen.
            this.$watch("screen === 'playing' ? match.id : null", (matchId) => matchId ? this.startChat(matchId) : this.stopChat());

            if (this.preloadedMatchId) {
                this.loadOffices(); // for the light colours on the scoreboard
                await this.loadAndStartMatch(this.preloadedMatchId);
                return;
            }

            // One breakpoint for the layout (CSS) and the lobby (here): below it the lobby is its own page.
            const narrowQuery = window.matchMedia('(max-width: 1023px)');
            this.narrow = narrowQuery.matches;
            narrowQuery.addEventListener('change', (e) => {
                this.narrow = e.matches;
                if (!e.matches && this.screen === 'home' && !this.lobbyCode) this.createLobby();
            });

            const params = new URLSearchParams(window.location.search);
            const existingLobby = params.get('lobby');
            if (existingLobby || params.get('view') === 'new') this.mobileView = 'lobby';
            window.addEventListener('popstate', () => {
                this.mobileView = new URLSearchParams(window.location.search).get('view') === 'new' ? 'lobby' : 'board';
                if (this.mobileView === 'lobby' && !this.lobbyCode) this.createLobby();
            });

            await this.loadLeaderboard();
            await this.loadLiveMatches();
            this.subscribeLive();
            this.loadSeasonLines();
            this.loadRecent();

            if (existingLobby) {
                const adopted = await this.adoptExistingLobby(existingLobby);
                if (adopted) return;
            }

            if (!this.narrow || this.mobileView === 'lobby') await this.createLobby();
        },

        // Phones: the lobby is a page of its own, with its own URL so Back returns to the standings.
        openLobbyView() {
            if (this.mobileView === 'lobby') return;
            this.mobileView = 'lobby';
            history.pushState({ pingPongLobby: true }, '', '?view=new');
            window.scrollTo(0, 0);
            if (!this.lobbyCode) this.createLobby();
        },

        closeLobbyView() {
            if (this.mobileView !== 'lobby') return;
            if (history.state?.pingPongLobby) {
                history.back();
                return;
            }
            this.mobileView = 'board';
            history.replaceState(null, '', window.location.pathname);
        },

        // The standings on screen: every office, or one office's tab.
        get board() {
            if (this.leaderboardTab === 'all') return this.leaderboard;
            return this.officeLeaderboards.find((b) => b.id === this.leaderboardTab)?.entries || [];
        },

        get recentForMode() {
            return this.recent.filter((m) => m.mode === this.mode).slice(0, 6);
        },

        leaderNote() {
            const leader = this.board[0];
            if (!leader || this.mode === '2v2') return '';
            const parts = [];
            if (leader.days_on_top > 0) parts.push(leader.days_on_top + (leader.days_on_top === 1 ? ' day' : ' days') + ' at #1 this season');
            if (leader.title_defenses > 0) parts.push(leader.title_defenses + (leader.title_defenses === 1 ? ' title defense' : ' title defenses'));
            return parts.join(' · ');
        },

        formText(entry) {
            const streak = entry.win_streak > 0 ? 'Won the last ' + entry.win_streak
                : (entry.losing_streak > 0 ? 'Lost the last ' + entry.losing_streak : '');
            const month = entry.win_rate_30d === null ? '' : entry.win_rate_30d + '% won in 30 days';
            return [streak, month].filter(Boolean).join(' · ');
        },

        async refreshHome() {
            await this.loadLeaderboard();
            this.loadSeasonLines();
            this.loadRecent();
        },

        async adoptExistingLobby(code) {
            try {
                const res = await fetch(`${this.API}/lobbies/${code}`);
                if (!res.ok) return false;
                const lobby = await res.json();
                if (lobby.status !== 'waiting') return false;

                this.lobbyCode = lobby.code;
                this.hostToken = '';
                this.mode = lobby.mode;
                this.lobbyFreePlay = !!lobby.free_play;
                this.lobbyOfficeId = lobby.office_id ? String(lobby.office_id) : '';
                this.lobbyParticipants = lobby.participants || [];
                this.lobbyJoinUrl = `${window.location.origin}/games/ping-pong/lobby/${this.lobbyCode}`;

                this.subscribeToLobby();
                this.$nextTick(() => setTimeout(() => this.generateLobbyQr(), 100));
                return true;
            } catch (err) {
                console.warn('Could not adopt lobby:', err);
                return false;
            }
        },

        async setMode(newMode) {
            if (this.mode === newMode) return;
            this.mode = newMode;
            this.seasonLines = {};
            await this.loadLeaderboard();
            this.loadSeasonLines();
            // Re-create the lobby in the new mode (phones only have one once they opened the lobby page)
            if (!this.narrow || this.lobbyCode) await this.createLobby();
        },

        startClock() {
            this.updateClock();
            this.clockInterval = setInterval(() => this.updateClock(), 1000);
        },

        updateClock() {
            const now = new Date();
            this.clockDisplay = now.toLocaleTimeString('en-US', { hour12: false });
            this.pruneStaleLiveMatches();
        },

        // Must match PingPongApiController::LIVE_MATCH_MAX_IDLE_SECONDS (120s)
        pruneStaleLiveMatches() {
            const staleMs = 120_000;
            const cutoff = Date.now() - staleMs;
            this.liveMatches = this.liveMatches.filter((m) => {
                const raw = m.last_score_activity_at || m.started_at;
                if (!raw) return true;
                return new Date(raw).getTime() >= cutoff;
            });
        },

        startTimer() {
            this.matchStartTime = Date.now();
            this.timerDisplay = '00:00';
            if (this.timerInterval) clearInterval(this.timerInterval);
            this.timerInterval = setInterval(() => {
                const elapsed = Math.max(0, Math.floor((Date.now() - this.matchStartTime) / 1000));
                if (elapsed >= 24 * 3600) {
                    this.timerDisplay = '--:--';
                    return;
                }
                const h = Math.floor(elapsed / 3600);
                const m = Math.floor((elapsed % 3600) / 60);
                const s = elapsed % 60;
                this.timerDisplay = h > 0
                    ? `${h}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`
                    : `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
            }, 1000);
        },

        stopTimer() {
            if (this.timerInterval) {
                clearInterval(this.timerInterval);
                this.timerInterval = null;
            }
        },


        async loadOffices() {
            const res = await fetch(`${this.API}/offices`);
            this.offices = await res.json();
        },

        async loadLeaderboard() {
            if (!this.offices.length) {
                await this.loadOffices();
            }
            const mode = this.mode;
            const res = await fetch(`${this.API}/leaderboard?mode=${mode}`);
            this.leaderboard = await res.json();
            this.officeLeaderboards = await Promise.all(
                this.offices.map(async (office) => {
                    const r = await fetch(`${this.API}/leaderboard?mode=${mode}&office_id=${office.id}`);
                    const entries = await r.json();
                    return { id: office.id, name: office.name, entries };
                })
            );
            if (this.leaderboardTab !== 'all' && !this.officeLeaderboards.some((b) => b.id === this.leaderboardTab)) {
                this.leaderboardTab = 'all';
            }
        },

        // --- THIS SEASON'S LINES + LATEST RESULTS ---

        async loadSeasonLines() {
            const mode = this.mode;
            try {
                const res = await fetch(`${this.API}/elo-history/top?mode=${mode}&limit=12`);
                const data = await res.json();
                if (mode !== this.mode) return;
                const lines = {};
                let lo = 1200, hi = 1200;
                (data.series || []).forEach((s) => {
                    lines[s.player_id] = s.values;
                    s.values.forEach((v) => {
                        if (v !== null) { lo = Math.min(lo, v); hi = Math.max(hi, v); }
                    });
                });
                this.seasonDates = data.dates || [];
                this.seasonRange = [lo, hi];
                this.seasonLines = lines;
            } catch (err) {
                console.error('Error loading the season lines:', err);
                this.seasonLines = {};
            }
        },

        async loadRecent() {
            try {
                const res = await fetch(`${this.API}/matches/recent`);
                this.recent = await res.json();
            } catch (err) {
                console.error('Error loading recent matches:', err);
            }
        },

        // "2026-12-01" → "Dec 1", read as a local day (new Date() would take it as UTC midnight).
        dayLabel(ymd) {
            const [y, m, d] = String(ymd).slice(0, 10).split('-').map(Number);
            return new Date(y, m - 1, d).toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
        },

        seasonPoints(playerId) {
            const values = this.seasonLines[playerId] || [];
            return values.map((v, i) => (v === null ? null : [i, v])).filter(Boolean);
        },

        seasonChange(playerId) {
            const pts = this.seasonPoints(playerId);
            if (pts.length < 2) return '';
            const delta = pts[pts.length - 1][1] - pts[0][1];
            return (delta >= 0 ? '+' : '−') + Math.abs(delta) + ' since ' + this.dayLabel(this.seasonDates[pts[0][0]]);
        },

        // A player's season as a small line, on the scale every line shares; the dashed line is 1200.
        spark(playerId, w, h) {
            const pts = this.seasonPoints(playerId);
            const n = this.seasonDates.length;
            if (pts.length < 2 || n < 2) return '';
            const [lo, hi] = this.seasonRange;
            const pad = 4;
            const x = (i) => pad + (i / (n - 1)) * (w - pad * 2);
            const y = (v) => pad + ((hi - v) / ((hi - lo) || 1)) * (h - pad * 2);
            const line = pts.map(([i, v], k) => (k ? 'L' : 'M') + x(i).toFixed(1) + ' ' + y(v).toFixed(1)).join(' ');
            const [firstI, firstV] = pts[0];
            const [lastI, lastV] = pts[pts.length - 1];
            const up = lastV >= firstV;
            const label = this.dayLabel(this.seasonDates[firstI]) + ' ' + firstV + ' → ' + this.dayLabel(this.seasonDates[lastI]) + ' ' + lastV;
            return `<svg width="${w}" height="${h}" viewBox="0 0 ${w} ${h}" role="img" aria-label="${label}"><title>${label}</title>`
                + `<line x1="${pad}" x2="${w - pad}" y1="${y(1200).toFixed(1)}" y2="${y(1200).toFixed(1)}" stroke="rgba(245,236,214,0.22)" stroke-dasharray="2 3"/>`
                + `<path d="${line}" fill="none" stroke="rgba(245,236,214,0.78)" stroke-width="1.75" stroke-linejoin="round" stroke-linecap="round"/>`
                + `<circle cx="${x(lastI).toFixed(1)}" cy="${y(lastV).toFixed(1)}" r="3.5" fill="${up ? '#9be7c4' : '#ff8a7d'}" stroke="#080c20" stroke-width="1.5"/>`
                + '</svg>';
        },

        // --- LIVE MATCHES ---

        async loadLiveMatches() {
            try {
                const res = await fetch(`${this.API}/matches/live`);
                this.liveMatches = await res.json();
            } catch (err) {
                console.error('Error loading live matches:', err);
            }
        },

        ensureEcho() {
            if (!this.echo) {
                this.echo = new Echo({
                    broadcaster: 'pusher',
                    key: 'games-hub-key',
                    wsHost: window.location.hostname,
                    wsPort: window.location.port || 80,
                    forceTLS: false,
                    disableStats: true,
                    enabledTransports: ['ws', 'wss'],
                    cluster: 'mt1',
                    channelAuthorization: { customHandler: (params, callback) => this.authorizeViewers(params, callback) },
                });
                this.echo.connector.pusher.connection.bind('connected', () => {
                    console.log('[WS] Connected to Reverb');
                    this.wsStatus = 'connected';
                });
                this.echo.connector.pusher.connection.bind('error', (err) => {
                    console.error('[WS] Connection error:', err);
                    this.wsStatus = 'error';
                });
                this.echo.connector.pusher.connection.bind('disconnected', () => {
                    console.warn('[WS] Disconnected');
                });
            }
            return this.echo;
        },

        subscribeLive() {
            this.ensureEcho();

            if (this.liveChannel) {
                this.echo.leave(this.liveChannel.name);
            }
            this.liveChannel = this.echo.channel('ping-pong.live');
            this.liveChannel.listen('.match.started', (e) => {
                if (!this.liveMatches.find(m => m.id === e.match.id)) {
                    this.liveMatches = [e.match, ...this.liveMatches];
                }
            }).listen('.match.score-updated', (e) => {
                const data = e.match;
                const idx = this.liveMatches.findIndex(m => m.id === data.id);
                if (data.is_complete) {
                    if (idx !== -1) {
                        this.liveMatches = this.liveMatches.map((m, i) =>
                            i === idx ? { ...m, ...data, _flash: true } : m
                        );
                        setTimeout(() => {
                            this.liveMatches = this.liveMatches.filter(m => m.id !== data.id);
                            if (this.screen === 'home') this.refreshHome();
                        }, 3000);
                    }
                    return;
                }
                // In-list update, or re-add after idle prune (new score = fresh last_score_activity_at)
                const entry = idx !== -1
                    ? { ...this.liveMatches[idx], ...data, _flash: true }
                    : { ...data, _flash: true };
                if (idx !== -1) {
                    this.liveMatches = this.liveMatches.map((m, i) => (i === idx ? entry : m));
                } else {
                    this.liveMatches = [entry, ...this.liveMatches.filter(m => m.id !== data.id)];
                }
                setTimeout(() => {
                    this.liveMatches = this.liveMatches.map((m) =>
                        m.id === data.id ? { ...m, _flash: false } : m
                    );
                }, 600);
            }).listen('.match.abandoned', (e) => {
                this.liveMatches = this.liveMatches.filter(m => m.id !== e.matchId);
            });
        },


        // --- LOBBY ---

        // The office this device's table is in, remembered across lobbies (only if it still exists).
        rememberedOfficeId() {
            let id = '';
            try { id = localStorage.getItem('pingPong.officeId') || ''; } catch (e) {}
            return this.offices.some((o) => String(o.id) === id) ? id : '';
        },

        async setLobbyOffice() {
            try { localStorage.setItem('pingPong.officeId', this.lobbyOfficeId); } catch (e) {}
            if (!this.hostToken) return;
            try {
                await fetch(`${this.API}/lobbies/${this.lobbyCode}/office`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                    body: JSON.stringify({ office_id: this.lobbyOfficeId ? Number(this.lobbyOfficeId) : null, host_token: this.hostToken }),
                });
            } catch (err) {
                console.warn('Could not set the office:', err);
            }
        },

        // Each side's light colour for the match on screen (null when its office has no lights on).
        get matchLightColors() {
            const office = this.offices.find((o) => o.id === this.match?.office_id);
            return office?.light_colors || null;
        },

        async createLobby() {
            if (this.loading) return;
            this.loading = true;
            try {
                if (!this.offices.length) await this.loadOffices();
                const officeId = this.rememberedOfficeId();
                const res = await fetch(`${this.API}/lobbies`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                    body: JSON.stringify({ mode: this.mode, office_id: officeId ? Number(officeId) : null }),
                });
                const data = await res.json();
                this.lobbyCode = data.code;
                this.hostToken = data.host_token;
                this.lobbyOfficeId = officeId;
                this.lobbyFreePlay = false;
                this.lobbyParticipants = [];

                this.lobbyJoinUrl = `${window.location.origin}/games/ping-pong/lobby/${this.lobbyCode}`;

                this.subscribeToLobby();
                // Wait for x-if to render the QR container
                this.$nextTick(() => setTimeout(() => this.generateLobbyQr(), 100));

                // On a phone (it opened the lobby page itself), auto-join with the cached player
                if (this.narrow) {
                    this.autoJoinCachedPlayer();
                }
            } catch (err) {
                console.error('Error creating lobby:', err);
            }
            this.loading = false;
        },

        async autoJoinCachedPlayer() {
            try {
                const stored = localStorage.getItem('ping_pong_last_player');
                if (!stored) return;
                const last = JSON.parse(stored);
                if (!last?.player_id) return;

                const res = await fetch(`${this.API}/lobbies/${this.lobbyCode}/join`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                    body: JSON.stringify({ player_id: last.player_id }),
                });
                if (!res.ok) return;
            } catch (e) {
                console.warn('Auto-join failed:', e);
            }
        },

        async toggleFreePlay() {
            if (!this.hostToken) return;
            this.lobbyFreePlay = !this.lobbyFreePlay;
            try {
                await fetch(`${this.API}/lobbies/${this.lobbyCode}/free-play`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                    body: JSON.stringify({ free_play: this.lobbyFreePlay, host_token: this.hostToken }),
                });
            } catch (err) {
                console.warn('Could not toggle free play:', err);
            }
        },

        generateLobbyQr() {
            const el = document.getElementById('lobbyQrContainer');
            if (el) {
                el.innerHTML = '';
                new QRCode(el, { text: this.lobbyJoinUrl, width: 220, height: 220 });
            }
        },

        subscribeToLobby() {
            // Leave old lobby/match channels but keep live channel
            if (this.echo && this.lobbyChannel) {
                this.echo.leave(this.lobbyChannel.name);
                this.lobbyChannel = null;
            }
            if (this.echo && this.matchChannel) {
                this.echo.leave(this.matchChannel.name);
                this.matchChannel = null;
            }

            this.ensureEcho();

            this.lobbyChannel = this.echo.channel('ping-pong.lobby.' + this.lobbyCode);
            this.lobbyChannel.listen('.lobby.updated', (e) => {
                console.log('[WS] Lobby updated:', e);
                this.lobbyParticipants = e.lobby.participants || [];
                this.lobbyFreePlay = !!e.lobby.free_play;
            }).listen('.lobby.match-started', (e) => {
                console.log('[WS] Match started:', e);
                this.loadAndStartMatch(e.matchId);
            });

            // Re-subscribe to live channel if it was lost
            if (!this.liveChannel) {
                this.subscribeLive();
            }
        },

        subscribeToMatch(matchId) {
            this.ensureEcho();

            if (this.matchChannel) {
                this.echo.leave(this.matchChannel.name);
            }

            this.matchChannel = this.echo.channel('ping-pong.match.' + matchId);
            this.matchChannel.listen('.match.score-updated', (e) => {
                const data = e.match;
                if (data.player_left_score !== this.match.player_left_score ||
                    data.player_right_score !== this.match.player_right_score ||
                    data.is_complete !== this.match.is_complete) {
                    // Preserve points data if WS event doesn't include it
                    if (!data.points && this.match.points) {
                        data.points = this.match.points;
                    }
                    this.match = data;

                    if (data.is_complete && this.screen === 'playing') this.finishMatch(data);
                }
            }).listen('.match.rematched', (e) => {
                // A remote asked for the rematch: the table follows to its lobby.
                if (this.screen !== 'won' || !e?.lobbyCode) return;
                clearInterval(this.wonTimer);
                window.location.href = '/games/ping-pong?lobby=' + encodeURIComponent(e.lobbyCode);
            }).listen('.match.abandoned', () => {
                if (this.screen === 'playing') {
                    this.stopTimer();
                    this.destroyLivePlayer();
                    this.goToHome();
                }
            });
        },

        unsubscribeAll() {
            if (this.echo) {
                if (this.lobbyChannel) {
                    this.echo.leave(this.lobbyChannel.name);
                    this.lobbyChannel = null;
                }
                if (this.matchChannel) {
                    this.echo.leave(this.matchChannel.name);
                    this.matchChannel = null;
                }
                if (this.liveChannel) {
                    this.echo.leave(this.liveChannel.name);
                    this.liveChannel = null;
                }
            }
        },

        get lobbyLeftPlayers() {
            return this.lobbyParticipants.filter(p => p.side === 'left');
        },

        get lobbyRightPlayers() {
            return this.lobbyParticipants.filter(p => p.side === 'right');
        },

        get leftEmptySlots() {
            const needed = this.mode === '2v2' ? 2 : 1;
            return Math.max(0, needed - this.lobbyLeftPlayers.length);
        },

        get rightEmptySlots() {
            const needed = this.mode === '2v2' ? 2 : 1;
            return Math.max(0, needed - this.lobbyRightPlayers.length);
        },

        get lobbyReady() {
            const needed = this.mode === '2v2' ? 2 : 1;
            return this.lobbyLeftPlayers.length === needed && this.lobbyRightPlayers.length === needed;
        },

        async startLobbyMatch() {
            if (this.loading || !this.lobbyReady) return;
            this.loading = true;
            try {
                const res = await fetch(`${this.API}/lobbies/${this.lobbyCode}/start`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                    body: JSON.stringify({ host_token: this.hostToken }),
                });
                const data = await res.json();
                this.match = data.match;


                // Subscribe to match channel for score updates
                this.subscribeToMatch(this.match.id);

                this.startTimer();
                this.screen = 'playing';
                this.loadEloPreview();

                // Start live player for recording
                this.initLivePlayer('/recordings/live/' + this.match.id + '/stream.m3u8');
            } catch (err) {
                console.error('Error starting match:', err);
            }
            this.loading = false;
        },

        async loadAndStartMatch(matchId) {
            try {
                const res = await fetch(`${this.API}/matches/${matchId}`);
                if (!res.ok) {
                    if (res.status === 404) window.location.href = '/games/ping-pong';
                    return;
                }
                const data = await res.json();

                if (data.is_complete) {
                    window.location.href = '/games/ping-pong/matches/' + data.id;
                    return;
                }

                this.match = data;
                this.mode = data.mode || '1v1';

                this.subscribeToMatch(matchId);
                this.startTimer();
                if (data.started_at) {
                    this.matchStartTime = new Date(data.started_at).getTime();
                }
                this.screen = 'playing';
                this.loadEloPreview();
            } catch (err) {
                console.error('Error loading match:', err);
            }
        },

        // --- CHAT ---

        chatFlash: null,
        chatFlashQueue: [],
        chatFlashTimer: null,

        /**
         * What's at stake, for the banner: deuce at 10–10 and every tie after it, game point
         * for whoever leads with 10 or more (first to 11, win by 2).
         */
        tableMoment() {
            const left = this.match?.player_left_score ?? 0;
            const right = this.match?.player_right_score ?? 0;
            if (!this.match || this.match.is_complete) return null;
            if (left >= 10 && left === right) return { label: 'Deuce', side: null, who: null };
            if (Math.max(left, right) >= 10 && left !== right) {
                const side = left > right ? 'left' : 'right';
                return { label: 'Game point', side, who: this.tableSideName(side) };
            }
            return null;
        },

        tableSideName(side) {
            const first = this.match?.['player_' + side]?.name ?? '';
            const second = this.mode === '2v2' ? this.match?.['team_' + side + '_player2']?.name : null;
            return second ? first + ' & ' + second : first;
        },

        /** The newest messages stay bright; older ones fade back. */
        chatFade(index) {
            const age = this.chatMessages.length - 1 - index;
            return age < 4 ? 1 : Math.max(0.3, 1 - (age - 3) * 0.14);
        },

        startChat(matchId) {
            this.chatFlashQueue = [];
            this.dismissChatFlash();
            this.joinChat(matchId);
            this.joinViewers(matchId);
        },

        stopChat() {
            this.leaveChat();
            this.leaveViewers();
            this.chatFlashQueue = [];
            this.dismissChatFlash();
        },

        /** The playing screen reads the viewer list without being counted in it. */
        viewerIdentity() {
            return { role: 'screen', player_id: null };
        },

        onChatMessage(message) {
            this.chatFlashQueue.push(message);
            if (!this.chatFlash) this.showNextChatFlash();
        },

        showNextChatFlash() {
            clearTimeout(this.chatFlashTimer);
            this.chatFlash = this.chatFlashQueue.shift() ?? null;
            if (!this.chatFlash) return;
            this.fitChatFlash();
            this.chatFlashTimer = setTimeout(() => this.dismissChatFlash(), 5000);
        },

        dismissChatFlash() {
            clearTimeout(this.chatFlashTimer);
            this.chatFlash = null;
            // Let the fade-out finish before the next message comes in.
            if (this.chatFlashQueue.length) {
                this.chatFlashTimer = setTimeout(() => this.showNextChatFlash(), 350);
            }
        },

        /**
         * Sizes the flash message to the largest font that still fits the
         * screen. Words stay whole unless one is too long to fit at a
         * readable size, then it may break mid-word.
         */
        fitChatFlash() {
            if (!this.chatFlash || this.chatFlash.gif) return;
            this.$nextTick(() => {
                const box = this.$root.querySelector('[data-chat-flash-box]');
                const body = this.$root.querySelector('[data-chat-flash-body]');
                if (!box || !body || !box.clientHeight) return;

                const fits = () => body.scrollWidth <= box.clientWidth && body.offsetHeight <= box.clientHeight;
                const largestFit = () => {
                    let low = 12;
                    let high = Math.max(box.clientHeight, 12);
                    while (high - low > 1) {
                        const mid = Math.floor((low + high) / 2);
                        body.style.fontSize = mid + 'px';
                        if (fits()) low = mid; else high = mid;
                    }
                    body.style.fontSize = low + 'px';
                    return low;
                };

                body.style.overflowWrap = 'normal';
                if (largestFit() < 48) {
                    body.style.overflowWrap = 'anywhere';
                    largestFit();
                }
            });
        },

        // --- PLAYING ---

        isServing(side) {
            if (!this.match || !this.match.current_server_id) return false;
            if (side === 'left') {
                return this.match.current_server_id === this.match.player_left_id
                    || this.match.current_server_id === this.match.team_left_player2_id;
            }
            return this.match.current_server_id === this.match.player_right_id
                || this.match.current_server_id === this.match.team_right_player2_id;
        },

        isPlayerServing(playerId) {
            if (!this.match || !this.match.current_server_id || !playerId) return false;
            return this.match.current_server_id === playerId;
        },

        async updateScore(side, action) {
            if (this.loading || !this.match.id) return;
            this.loading = true;
            try {
                const res = await fetch(`${this.API}/matches/${this.match.id}`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                    body: JSON.stringify({ side, action }),
                });
                const data = await res.json();
                this.match = data;

                if (data.is_complete) this.finishMatch(data);
            } catch (err) {
                console.error('Error updating score:', err);
            }
            this.loading = false;
        },

        // --- THE WIN SCREEN ---

        /**
         * A match just ended: the table shows who won for a few seconds (score, ELO, a
         * rematch), then moves on to the match page, or the bracket for a tournament.
         */
        async finishMatch(data) {
            if (this.screen === 'won') return;
            this.stopTimer();
            this.destroyLivePlayer();
            this.match = data;
            this.wonCountdown = this.WON_SECONDS;
            this.screen = 'won';
            this.wonTimer = setInterval(() => {
                this.wonCountdown--;
                if (this.wonCountdown <= 0) this.leaveWinScreen();
            }, 1000);

            // The score event doesn't carry the ELO changes: the match itself does.
            try {
                const res = await fetch(`${this.API}/matches/${data.id}`);
                if (res.ok) {
                    const full = await res.json();
                    if (this.screen === 'won' && full.id === this.match.id) this.match = full;
                }
            } catch (err) {
                // The screen still shows the winner and the score.
            }
        },

        leaveWinScreen() {
            clearInterval(this.wonTimer);
            window.location.href = this.match.tournament_id
                ? '/games/ping-pong/tournaments/' + this.match.tournament_id
                : '/games/ping-pong/matches/' + this.match.id + '?from=game';
        },

        async rematchFromWinScreen() {
            if (this.rematching || this.match.tournament_id) return;
            this.rematching = true;
            clearInterval(this.wonTimer);
            try {
                const res = await fetch(`${this.API}/matches/${this.match.id}/rematch`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': this.csrf },
                });
                if (res.ok) {
                    const lobby = await res.json();
                    window.location.href = '/games/ping-pong?lobby=' + encodeURIComponent(lobby.lobby_code);
                    return;
                }
            } catch (err) {
                // Fall through to the match page.
            }
            this.leaveWinScreen();
        },

        /** 'left' or 'right', whoever has more points. */
        winnerSide() {
            return (this.match?.player_left_score ?? 0) > (this.match?.player_right_score ?? 0) ? 'left' : 'right';
        },

        /** A side's ELO move: before, after and the total change (bonuses included); null without ELO. */
        wonElo(side) {
            const change = this.match?.elo_changes?.[side];
            if (!change) return null;
            const total = (change.change ?? 0) + (change.streak_bonus ?? 0) + (change.streak_breaker_bonus ?? 0);
            return {
                before: change.before ?? null,
                after: change.after ?? null,
                total,
                bonus: (change.streak_bonus ?? 0) + (change.streak_breaker_bonus ?? 0),
            };
        },

        /** The confetti, in the winner's colour and cream; fixed per match so it doesn't reshuffle. */
        wonConfetti() {
            let seed = this.match?.id ?? 1;
            const rand = () => (seed = (seed * 9301 + 49297) % 233280) / 233280;
            return Array.from({ length: 46 }, (_, i) => ({
                i,
                left: (rand() * 100).toFixed(1),
                delay: (rand() * 2.4).toFixed(2),
                duration: (2.8 + rand() * 2.6).toFixed(2),
                size: Math.round(8 + rand() * 12),
                spin: Math.round(rand() * 720 - 360),
                cream: rand() < 0.3,
            }));
        },

        // --- NAVIGATION ---

        handleKeydown(e) {
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;

            if (this.showAbandonConfirm) {
                if (e.key === 'Escape' || e.key === 'Backspace') {
                    e.preventDefault();
                    this.showAbandonConfirm = false;
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    this.abandonMatch();
                }
                return;
            }

            switch (this.screen) {
                case 'home':
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        this.startLobbyMatch();
                    } else if (e.key === 'Backspace') {
                        e.preventDefault();
                        window.location.href = '/';
                    }
                    break;
                case 'playing':
                    this.handlePlayingNav(e);
                    break;
                case 'won':
                    if (this.readOnly) break;
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        this.leaveWinScreen();
                    } else if (e.key === 'r' || e.key === 'R') {
                        e.preventDefault();
                        this.rematchFromWinScreen();
                    }
                    break;
            }
        },

        handlePlayingNav(e) {
            if (this.loading || this.readOnly) return;
            switch (e.key) {
                case 'ArrowUp':
                    e.preventDefault();
                    this.updateScore('left', 'increment');
                    break;
                case 'ArrowDown':
                    e.preventDefault();
                    this.updateScore('left', 'decrement');
                    break;
                case 'ArrowRight':
                    e.preventDefault();
                    this.updateScore('right', 'increment');
                    break;
                case 'ArrowLeft':
                    e.preventDefault();
                    this.updateScore('right', 'decrement');
                    break;
                case 'Backspace':
                    e.preventDefault();
                    this.showAbandonConfirm = true;
                    break;
            }
        },

        async cancelLobby() {
            if (this.lobbyCode && this.hostToken) {
                try {
                    await fetch(`${this.API}/lobbies/${this.lobbyCode}`, {
                        method: 'DELETE',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                        body: JSON.stringify({ host_token: this.hostToken }),
                    });
                } catch (err) {
                    // Silently ignore
                }
            }
            this.goToHome();
        },

        async abandonMatch() {
            this.showAbandonConfirm = false;
            if (this.match?.id) {
                try {
                    await fetch(`${this.API}/matches/${this.match.id}`, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': this.csrf },
                    });
                } catch (e) {
                    // Continue with local cleanup even if API fails
                }
            }
            this.stopTimer();
            this.destroyLivePlayer();
            this.goToHome();
        },

        async goToHome() {
            if (this.match?.tournament_id) {
                window.location.href = '/games/ping-pong/tournaments/' + this.match.tournament_id;
                return;
            }
            this.destroyLivePlayer();
            this.unsubscribeAll();
            this.match = {};
            this.eloPreview = null;
            this.lobbyCode = '';
            this.hostToken = '';
            this.lobbyParticipants = [];
            this.stopTimer();
            this.timerDisplay = '00:00';
            this.leaderboardTab = 'all';
            await this.refreshHome();
            await this.loadLiveMatches();
            this.subscribeLive();
            this.screen = 'home';
            if (!this.narrow || this.mobileView === 'lobby') await this.createLobby();
        },

        initLivePlayer(hlsUrl) {
            this.$nextTick(() => {
                const video = document.getElementById('livePlayer');
                if (!video) return;
                if (typeof Hls !== 'undefined' && Hls.isSupported()) {
                    this.hlsInstance = new Hls({
                        liveSyncDuration: 3,
                        liveMaxLatencyDuration: 6,
                        enableWorker: true,
                    });
                    this.hlsInstance.loadSource(hlsUrl);
                    this.hlsInstance.attachMedia(video);
                    this.hlsInstance.on(Hls.Events.MANIFEST_PARSED, () => video.play());
                } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
                    video.src = hlsUrl;
                    video.play();
                }
            });
        },

        destroyLivePlayer() {
            if (this.hlsInstance) {
                this.hlsInstance.destroy();
                this.hlsInstance = null;
            }
        },
    };
}
</script>
@endsection
