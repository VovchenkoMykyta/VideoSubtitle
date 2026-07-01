<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\SubController;
use App\Http\Controllers\VideoController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register'])->name('register');
Route::post('/register-anon', [AuthController::class, 'registerAnon'])->name('register-anon');
Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/login-anon', [AuthController::class, 'loginAnon'])->name('login-anon');
Route::post('/get-anon-user', [AuthController::class, 'getAnonUser'])->name('get-anon-user');
//======================================| Google login routes |=======================================================//
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('google.login');
Route::get('/auth/callback/google', [AuthController::class, 'handleGoogleCallback'])->name('google.callback');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth', [AuthController::class, 'checkAuth'])->name('auth');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/user-update', [AuthController::class, 'userUpdate'])->name('user-update');
    Route::post('/user-update-anon', [AuthController::class, 'userUpdateAnon'])->name('user-update-anon');
    Route::delete('/user-delete', [AuthController::class, 'deleteUser'])->name('user-delete');

    Route::post('/upload-video', [VideoController::class, 'store'])->name('upload-video');
    Route::get('/get/user-videos', [VideoController::class, 'getUserVideos'])->name('get-user-videos');
    Route::delete('/delete/user-video', [VideoController::class, 'deleteUserVideo'])->name('delete-user-video');
    Route::delete('/delete/user-videos', [VideoController::class, 'deleteUserVideos'])->name('delete-user-videos');

    Route::post('/get/subtitles', [SubController::class, 'getVideoSubtitles'])->name('get-subtitles');
    Route::post('/save/subtitles', [SubController::class, 'saveSubtitlesWithVideo'])->name('save-subtitles');
});
