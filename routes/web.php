<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AlbumController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShareController;
use App\Http\Controllers\TrashController;
use Illuminate\Support\Facades\Route;

// ---- signed-out screens
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/forgot-password', [AuthController::class, 'showForgot']);
    Route::post('/forgot-password', [AuthController::class, 'sendReset'])->middleware('throttle:6,1');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:10,1');
    Route::get('/accept-invitation', [AuthController::class, 'showInvite']);
    Route::post('/accept-invitation', [AuthController::class, 'acceptInvite'])->middleware('throttle:10,1');
});

// ---- installable app (PWA): manifest. The service worker itself is public/sw.js
Route::get('/manifest.webmanifest', fn () => response()->json([
    'id' => '/', 'name' => config('app.name', 'Album'), 'short_name' => 'Album', 'description' => 'Your private photo album.',
    'start_url' => '/', 'scope' => '/', 'display' => 'standalone', 'orientation' => 'any',
    'background_color' => '#F7FAF9', 'theme_color' => '#14161B',
    'icons' => [
        ['src' => '/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => '/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => '/icons/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
    ],
    'shortcuts' => [['name' => 'Photos', 'url' => '/photos'], ['name' => 'Albums', 'url' => '/albums']],
], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600'], JSON_UNESCAPED_SLASHES));

// ---- public: guest links (the token sits after # in the address, so it never reaches server logs)
Route::get('/s', [GuestController::class, 'page']);
Route::post('/guest/open', [GuestController::class, 'open'])->middleware('throttle:60,1');
Route::get('/email/confirm/{user}', [ProfileController::class, 'confirmEmail'])->name('email.confirm')->middleware('signed');

// ---- signed-in members
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/', HomeController::class);

    Route::get('/photos', [PhotoController::class, 'page']);
    Route::get('/favorites', [PhotoController::class, 'favoritesPage']);

    Route::prefix('library')->group(function () {
        Route::get('/', [PhotoController::class, 'list']);
        Route::post('/check', [PhotoController::class, 'check'])->middleware('throttle:600,1');
        Route::post('/prepare', [PhotoController::class, 'prepare'])->middleware('throttle:300,1');
        Route::post('/trash', [PhotoController::class, 'trash']);
        Route::post('/{photo}/complete', [PhotoController::class, 'complete'])->middleware('throttle:300,1');
        Route::get('/{photo}', [PhotoController::class, 'show']);
        Route::get('/{photo}/download', [PhotoController::class, 'download']);
    });
    Route::put('/favorites/{photo}', [PhotoController::class, 'favorite']);
    Route::delete('/favorites/{photo}', [PhotoController::class, 'unfavorite']);

    Route::get('/albums', [AlbumController::class, 'index']);
    Route::post('/albums', [AlbumController::class, 'store']);
    Route::get('/albums/list', [AlbumController::class, 'options']);
    Route::get('/albums/{album}', [AlbumController::class, 'show']);
    Route::patch('/albums/{album}', [AlbumController::class, 'update']);
    Route::delete('/albums/{album}', [AlbumController::class, 'destroy']);
    Route::post('/albums/{album}/photos', [AlbumController::class, 'addPhotos']);
    Route::delete('/albums/{album}/photos', [AlbumController::class, 'removePhotos']);
    Route::put('/albums/{album}/cover', [AlbumController::class, 'cover']);
    Route::get('/shared', [AlbumController::class, 'shared']);

    Route::get('/albums/{album}/sharing', [ShareController::class, 'show']);
    Route::post('/albums/{album}/members', [ShareController::class, 'addMember']);
    Route::patch('/albums/{album}/members/{user}', [ShareController::class, 'updateMember']);
    Route::delete('/albums/{album}/members/{user}', [ShareController::class, 'removeMember']);
    Route::post('/albums/{album}/links', [ShareController::class, 'createLink']);
    Route::delete('/links/{link}', [ShareController::class, 'revokeLink']);

    Route::get('/trash', [TrashController::class, 'page']);
    Route::get('/trash/items', [TrashController::class, 'items']);
    Route::post('/trash/restore', [TrashController::class, 'restore']);
    Route::post('/trash/delete', [TrashController::class, 'destroy']);
    Route::post('/trash/empty', [TrashController::class, 'empty']);

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::patch('/profile', [ProfileController::class, 'update']);
    Route::post('/profile/avatar', [ProfileController::class, 'avatar']);
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar']);
    Route::post('/profile/email', [ProfileController::class, 'requestEmail'])->middleware('throttle:5,1');
    Route::put('/profile/password', [ProfileController::class, 'password'])->middleware('throttle:10,1');
    Route::get('/settings', [ProfileController::class, 'settings']);
    Route::post('/settings/sign-out-others', [ProfileController::class, 'signOutOthers']);

    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/', [AdminController::class, 'overview']);
        Route::get('/members', [AdminController::class, 'members']);
        Route::patch('/members/{user}', [AdminController::class, 'updateMember']);
        Route::delete('/members/{user}', [AdminController::class, 'deleteMember']);
        Route::get('/invitations', [AdminController::class, 'invitations']);
        Route::post('/invitations', [AdminController::class, 'invite'])->middleware('throttle:30,1');
        Route::post('/invitations/{invitation}/resend', [AdminController::class, 'resend'])->middleware('throttle:30,1');
        Route::delete('/invitations/{invitation}', [AdminController::class, 'revoke']);
        Route::get('/storage', [AdminController::class, 'storage']);
        Route::get('/uploads', [AdminController::class, 'uploads']);
        Route::get('/jobs', [AdminController::class, 'jobs']);
        Route::post('/jobs/run', [AdminController::class, 'runJob'])->middleware('throttle:3,1');
        Route::get('/status', [AdminController::class, 'status']);
        Route::get('/settings', [AdminController::class, 'settings']);
        Route::put('/settings', [AdminController::class, 'saveSettings']);
    });
});
