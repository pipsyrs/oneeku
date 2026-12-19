<?php

use App\Http\Controllers\AnimeController;
use App\Http\Controllers\Dash;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\WatchController;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Livewire\BrowseAnime;
use App\Livewire\Dash as Panel;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/anime', BrowseAnime::class)->middleware('throttle:browse')->name('anime.index');
Route::get('/anime/{anime:slug}', AnimeController::class)->name('anime.show');
Route::get('/anime/{anime:slug}/episode/{number}', WatchController::class)->where('number', '[1-9][0-9]{0,3}')->name('anime.watch');
Route::get('/jadwal', ScheduleController::class)->name('schedule');
Route::view('/daftarku', 'library')->name('library');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

// One set of pages for every role; what a role may do lives in app/Policies.
Route::prefix('oneeku-dash')->name('dash.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('masuk', [Dash\SessionController::class, 'create'])->name('login');
        Route::post('masuk', [Dash\SessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
    });

    Route::middleware(['auth', 'auth.session', EnsureAccountIsActive::class])->group(function () {
        Route::get('/', Dash\HomeController::class)->name('home');
        Route::post('keluar', [Dash\SessionController::class, 'destroy'])->name('logout');
        Route::get('anime', Panel\AnimeTable::class)->name('anime.index');
        Route::get('anime/tambah', Panel\AddAnime::class)->name('anime.create');
        Route::get('anime/{anime}', Panel\EditAnime::class)->whereUuid('anime')->name('anime.edit');
        Route::get('pengguna', Panel\UserManager::class)->name('users.index');
        Route::get('pengaturan', Panel\EditSettings::class)->name('settings');
        Route::get('profil', Panel\EditProfile::class)->name('profile');
    });
});
