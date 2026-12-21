<?php

use App\Games\PingPong\Controllers\PingPongApiController;
use App\Games\PingPong\Controllers\PingPongChatController;
use App\Games\PingPong\Controllers\PingPongController;
use App\Games\PingPong\Controllers\PingPongLightsController;
use App\Games\PingPong\Controllers\PingPongLobbyApiController;
use App\Games\PingPong\Controllers\PingPongLogController;
use App\Games\PingPong\Controllers\PingPongTournamentController;
use App\Games\PingPong\Controllers\PingPongViewerController;
use Illuminate\Support\Facades\Route;

Route::get('/games/ping-pong', [PingPongController::class, 'play']);
Route::get('/games/ping-pong/stats', [PingPongController::class, 'stats']);
Route::get('/games/ping-pong/awards/{key}', [PingPongController::class, 'awardDetail']);
Route::get('/games/ping-pong/players/{id}', [PingPongController::class, 'playerStats']);
Route::get('/games/ping-pong/seasons/{id}', [PingPongController::class, 'season']);
Route::get('/games/ping-pong/matchup/{playerA}/{playerB}', [PingPongController::class, 'matchup']);
Route::get('/games/ping-pong/lobby/{code}', [PingPongController::class, 'lobbyJoin']);

// Logged results: final scores typed in after the games (offices without a scoring screen).
Route::get('/games/ping-pong/log', [PingPongLogController::class, 'create']);
Route::post('/games/ping-pong/api/logged-results', [PingPongLogController::class, 'store']);
Route::delete('/games/ping-pong/api/logged-results/{id}', [PingPongLogController::class, 'destroy']);

// Lights: each office's Home Assistant light reacting to its matches
Route::middleware('web')->group(function () {
    Route::get('/games/ping-pong/lights', [PingPongLightsController::class, 'index']);
    Route::put('/games/ping-pong/lights/{office}', [PingPongLightsController::class, 'update']);
    Route::post('/games/ping-pong/lights/{office}/test-connection', [PingPongLightsController::class, 'testConnection']);
    Route::post('/games/ping-pong/lights/{office}/test', [PingPongLightsController::class, 'test']);
});

// Tournaments (single elimination, off the books: no ELO, no official stats).
// Plain HTML forms, so they need the session + CSRF from the web group.
Route::middleware('web')->group(function () {
    Route::get('/games/ping-pong/tournaments', [PingPongTournamentController::class, 'index']);
    Route::post('/games/ping-pong/tournaments', [PingPongTournamentController::class, 'store']);
    Route::get('/games/ping-pong/tournaments/{id}', [PingPongTournamentController::class, 'show']);
    Route::post('/games/ping-pong/tournaments/{id}/next', [PingPongTournamentController::class, 'playNext']);
});

Route::get('/games/ping-pong/api/players', [PingPongApiController::class, 'players']);
Route::get('/games/ping-pong/api/offices', [PingPongApiController::class, 'offices']);
Route::get('/games/ping-pong/api/leaderboard', [PingPongApiController::class, 'leaderboard']);
Route::post('/games/ping-pong/api/matches', [PingPongApiController::class, 'createMatch']);
Route::patch('/games/ping-pong/api/matches/{id}', [PingPongApiController::class, 'updateScore']);
Route::patch('/games/ping-pong/api/points/{id}', [PingPongApiController::class, 'tagPoint']);
Route::post('/games/ping-pong/api/matches/{id}/connect', [PingPongApiController::class, 'connectRemote']);
Route::post('/games/ping-pong/api/matches/{id}/rematch', [PingPongApiController::class, 'rematch']);
Route::delete('/games/ping-pong/api/matches/{id}', [PingPongApiController::class, 'abandonMatch']);
Route::get('/games/ping-pong/api/awards', [PingPongApiController::class, 'awards']);
Route::get('/games/ping-pong/api/players/{id}/stats', [PingPongApiController::class, 'playerStatsApi']);
Route::get('/games/ping-pong/api/players/{id}/point-tags', [PingPongApiController::class, 'playerPointTags']);
Route::get('/games/ping-pong/api/players/{id}/point-tags/history', [PingPongApiController::class, 'playerPointTagsComparativeHistory']);
Route::get('/games/ping-pong/api/players/{id}/point-tags/{tag}/history', [PingPongApiController::class, 'playerPointTagHistory']);
Route::get('/games/ping-pong/api/players/{id}/practice-insights', [PingPongApiController::class, 'practiceInsights']);
Route::get('/games/ping-pong/api/elo-history/top', [PingPongApiController::class, 'topEloHistory']);
Route::get('/games/ping-pong/api/players/{id}/elo-history', [PingPongApiController::class, 'eloHistory']);
Route::get('/games/ping-pong/api/players/{id}/matches', [PingPongApiController::class, 'playerMatches']);
Route::get('/games/ping-pong/api/players/{id}/head-to-head', [PingPongApiController::class, 'headToHead']);
Route::get('/games/ping-pong/api/matchup/{playerA}/{playerB}', [PingPongApiController::class, 'matchup']);
Route::get('/games/ping-pong/api/players/{id}/weekly-stats', [PingPongApiController::class, 'weeklyStats']);
Route::get('/games/ping-pong/api/matches/live', [PingPongApiController::class, 'liveMatches']);
Route::get('/games/ping-pong/api/matches/recent', [PingPongApiController::class, 'recentMatches']);
Route::get('/games/ping-pong/api/matches/{id}/elo-preview', [PingPongApiController::class, 'eloPreview']);
Route::get('/games/ping-pong/api/matches/{id}/stats', [PingPongApiController::class, 'matchStats']);
Route::get('/games/ping-pong/api/matches/{id}/points.csv', [PingPongApiController::class, 'exportPoints']);
Route::get('/games/ping-pong/api/matches/{id}', [PingPongApiController::class, 'getMatch']);
Route::get('/games/ping-pong/matches/{id}/scoreboard', [PingPongController::class, 'scoreboard']);
Route::get('/games/ping-pong/matches/{id}', [PingPongController::class, 'matchDetail']);
Route::get('/games/ping-pong/watch', [PingPongController::class, 'watch']);
Route::get('/games/ping-pong/recordings', [PingPongController::class, 'recordings']);
Route::get('/games/ping-pong/embed-live', [PingPongController::class, 'embedLive']);
Route::get('/games/ping-pong/remote/{id}/{side}', [PingPongController::class, 'remote']);

// Recording API
Route::get('/games/ping-pong/api/recordings/live', [PingPongApiController::class, 'liveRecording']);
Route::post('/games/ping-pong/api/recordings/start', [PingPongApiController::class, 'startRecording']);
Route::post('/games/ping-pong/api/recordings/stop', [PingPongApiController::class, 'stopRecording']);
Route::get('/games/ping-pong/api/recordings', [PingPongApiController::class, 'listRecordings']);
Route::delete('/games/ping-pong/api/recordings/{id}', [PingPongApiController::class, 'deleteRecording']);

// Clip API
Route::post('/games/ping-pong/api/clips', [PingPongApiController::class, 'createClip']);
Route::get('/games/ping-pong/api/clips', [PingPongApiController::class, 'listClips']);
Route::delete('/games/ping-pong/api/clips/{id}', [PingPongApiController::class, 'deleteClip']);
Route::get('/games/ping-pong/api/players/{id}/highlights', [PingPongApiController::class, 'playerHighlights']);

// Lobby API
Route::post('/games/ping-pong/api/lobbies', [PingPongLobbyApiController::class, 'createLobby']);
Route::get('/games/ping-pong/api/lobbies/{code}', [PingPongLobbyApiController::class, 'getLobby']);
Route::post('/games/ping-pong/api/lobbies/{code}/join', [PingPongLobbyApiController::class, 'joinLobby']);
Route::patch('/games/ping-pong/api/lobbies/{code}/side', [PingPongLobbyApiController::class, 'switchSide']);
Route::post('/games/ping-pong/api/lobbies/{code}/swap', [PingPongLobbyApiController::class, 'swapSides']);
Route::patch('/games/ping-pong/api/lobbies/{code}/free-play', [PingPongLobbyApiController::class, 'setFreePlay']);
Route::patch('/games/ping-pong/api/lobbies/{code}/office', [PingPongLobbyApiController::class, 'setOffice']);
Route::delete('/games/ping-pong/api/lobbies/{code}/leave', [PingPongLobbyApiController::class, 'leaveLobby']);
Route::post('/games/ping-pong/api/lobbies/{code}/start', [PingPongLobbyApiController::class, 'startMatch']);
Route::delete('/games/ping-pong/api/lobbies/{code}', [PingPongLobbyApiController::class, 'closeLobby']);

// Chat API (livestream viewers)
Route::get('/games/ping-pong/api/chat/messages', [PingPongChatController::class, 'messages']);
Route::post('/games/ping-pong/api/chat/messages', [PingPongChatController::class, 'post']);
Route::post('/games/ping-pong/api/chat/identify', [PingPongChatController::class, 'identify']);
Route::get('/games/ping-pong/api/chat/giphy', [PingPongChatController::class, 'giphy']);

// Viewer presence (signs /watch viewers and the playing screen into a match's presence channel)
Route::post('/games/ping-pong/api/viewers/auth', [PingPongViewerController::class, 'auth']);
