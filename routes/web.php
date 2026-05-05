<?php

use App\Http\Controllers\Admin\ContestController as AdminContestController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ScrapingSourceController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SubscriptionPackageController as AdminSubscriptionPackageController;
use App\Http\Controllers\Frontend\BlogController;
use App\Http\Controllers\Frontend\ContestController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\PageController;
use App\Http\Controllers\Frontend\SubscriptionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\User\DashboardController as UserDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/contests', [ContestController::class, 'index'])->name('contests.index');
Route::get('/contests/free', [ContestController::class, 'free'])->name('contests.free');
Route::get('/contests/paid', [ContestController::class, 'paid'])->name('contests.paid');
Route::get('/contests/deadline-soon', [ContestController::class, 'deadlineSoon'])->name('contests.deadline-soon');
Route::get('/contests/{contest:slug}', [ContestController::class, 'show'])->name('contests.show');
Route::get('/contests/{contest:slug}/submission-link', [ContestController::class, 'submissionLink'])
    ->middleware('contest.link.access')
    ->name('contests.submission-link');
Route::get('/categories/{category:slug}', [ContestController::class, 'category'])->name('categories.show');
Route::get('/countries/{country:slug}', [ContestController::class, 'country'])->name('countries.show');
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/pricing', [SubscriptionController::class, 'pricing'])->name('pricing');
Route::post('/subscriptions/{package:slug}', [SubscriptionController::class, 'subscribe'])
    ->middleware('auth')
    ->name('subscriptions.subscribe');
Route::post('/contact', [PageController::class, 'contact'])->name('contact.submit');
Route::get('/pages/{page:slug}', [PageController::class, 'show'])->name('pages.show');

Route::middleware('auth')->group(function () {
    Route::get('/u/dashboard', UserDashboardController::class)->name('dashboard');
    Route::redirect('/dashboard', '/u/dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('admin')
    ->as('admin.')
    ->middleware(['auth', 'role:Super Admin|Admin|Editor|Moderator'])
    ->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::resource('contests', AdminContestController::class);
        Route::resource('subscription-packages', AdminSubscriptionPackageController::class);
        Route::resource('scraping-sources', ScrapingSourceController::class)->parameters([
            'scraping-sources' => 'contest_source',
        ]);
        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    });

require __DIR__.'/auth.php';
