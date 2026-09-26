<?php

use App\Http\Controllers\Api\V1\AppConfigController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BlogController;
use App\Http\Controllers\Api\V1\CmsController;
use App\Http\Controllers\Api\V1\ContestController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\FavoriteController;
use App\Http\Controllers\Api\V1\HomeController;
use App\Http\Controllers\Api\V1\PackageController;
use App\Http\Controllers\Api\V1\PageController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SitemapController;
use App\Http\Controllers\Api\V1\SupportController;
use App\Http\Controllers\Api\V1\TaxonomyController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->as('api.v1.')
    // LogApiRequest is prepended to the whole 'api' group in bootstrap/app.php
    // so it also sees route-binding failures.
    ->middleware(['throttle:api'])
    ->group(function () {
        // Credential endpoints get their own tight limiter (plan §4.2).
        Route::middleware('throttle:auth')->group(function () {
            Route::post('auth/register', [AuthController::class, 'register'])->name('auth.register');
            Route::post('auth/login', [AuthController::class, 'login'])->name('auth.login');
            Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword'])->name('auth.forgot-password');
            Route::post('auth/reset-password', [AuthController::class, 'resetPassword'])->name('auth.reset-password');
        });

        Route::get('home', HomeController::class)->name('home');
        Route::get('app-config', AppConfigController::class)->name('app-config');

        Route::get('contests', [ContestController::class, 'index'])->name('contests.index');
        // Fixed segments must be declared before {contest:slug}, or "search"
        // would be matched as a contest slug.
        Route::get('contests/search', [ContestController::class, 'search'])->name('contests.search');
        Route::get('contests/filters', [TaxonomyController::class, 'filters'])->name('contests.filters');
        Route::post('contests/submit', [ContestController::class, 'submit'])
            ->middleware('throttle:submissions')
            ->name('contests.submit');
        Route::get('contests/free', [ContestController::class, 'free'])->name('contests.free');
        Route::get('contests/paid', [ContestController::class, 'paid'])->name('contests.paid');
        Route::get('contests/deadline-soon', [ContestController::class, 'deadlineSoon'])->name('contests.deadline-soon');
        Route::get('contests/{contest:slug}', [ContestController::class, 'show'])->name('contests.show');
        Route::get('categories/{category:slug}/contests', [ContestController::class, 'category'])->name('categories.contests');
        Route::get('countries/{country:slug}/contests', [ContestController::class, 'country'])->name('countries.contests');

        Route::get('blog', [BlogController::class, 'index'])->name('blog.index');
        Route::get('blog/{post:slug}', [BlogController::class, 'show'])->name('blog.show');
        Route::get('pages', [PageController::class, 'index'])->name('pages.index');
        Route::get('pages/{page:slug}', [PageController::class, 'show'])->name('pages.show');
        Route::get('packages', [PackageController::class, 'index'])->name('packages.index');
        Route::get('packages/{package:slug}', [PackageController::class, 'show'])->name('packages.show');
        Route::post('contact-support', [SupportController::class, 'contact'])->name('support.contact');
        Route::post('reports', [ReportController::class, 'store'])->name('reports.store');

        // Filter dropdowns for the React UI (plan 3.2).
        Route::get('categories', [TaxonomyController::class, 'categories'])->name('categories.index');
        Route::get('countries', [TaxonomyController::class, 'countries'])->name('countries.index');
        Route::get('tags', [TaxonomyController::class, 'tags'])->name('tags.index');

        // Shell content: navigation, sponsor slots, per-route SEO, signup.
        Route::get('menus/{location}', [CmsController::class, 'menu'])->name('menus.show');
        Route::get('advertisements', [CmsController::class, 'advertisements'])->name('advertisements.index');
        Route::get('seo/{routeName}', [CmsController::class, 'seo'])->name('seo.show');
        Route::post('newsletter/subscribe', [CmsController::class, 'subscribe'])
            ->middleware('throttle:submissions')
            ->name('newsletter.subscribe');

        // Paged feed for Next.js sitemap generation.
        Route::get('sitemap-feed', SitemapController::class)->name('sitemap-feed');
        Route::get('sitemap-counts', [SitemapController::class, 'counts'])->name('sitemap-counts');

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
            Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
            Route::post('auth/logout-all', [AuthController::class, 'logoutAll'])->name('auth.logout-all');
            Route::post('auth/resend-verification', [AuthController::class, 'resendVerification'])->name('auth.resend-verification');
            Route::patch('auth/profile', [AuthController::class, 'updateProfile'])->name('auth.profile');
            Route::put('auth/password', [AuthController::class, 'changePassword'])->name('auth.password');
            Route::delete('auth/account', [AuthController::class, 'deleteAccount'])->name('auth.account.delete');

            Route::get('user/profile', [UserController::class, 'profile'])->name('user.profile');
            Route::get('user/viewed-contests', [UserController::class, 'viewedContests'])->name('user.viewed-contests');

            Route::get('favorites', [FavoriteController::class, 'index'])->name('favorites.index');
            Route::post('favorites/{contest:slug}', [FavoriteController::class, 'store'])->name('favorites.store');
            Route::delete('favorites/{contest:slug}', [FavoriteController::class, 'destroy'])->name('favorites.destroy');

            Route::post('devices', [DeviceController::class, 'store'])->name('devices.store');
            Route::delete('devices', [DeviceController::class, 'destroy'])->name('devices.destroy');

            Route::post('packages/{package:slug}/subscribe', [PackageController::class, 'subscribe'])->name('packages.subscribe');
            Route::get('subscriptions/active', [PackageController::class, 'active'])->name('subscriptions.active');
            Route::get('subscriptions/history', [PackageController::class, 'history'])->name('subscriptions.history');
            Route::get('subscriptions/pending', [PackageController::class, 'pending'])->name('subscriptions.pending');
            Route::post('subscriptions/{subscription}/payment', [PackageController::class, 'submitPayment'])
                ->middleware('throttle:submissions')
                ->name('subscriptions.payment');

            Route::get('link-view-status', [ContestController::class, 'accessStatus'])->name('link-view-status');
            Route::post('contests/{contest:slug}/unlock-link', [ContestController::class, 'unlockLink'])
                ->middleware('throttle:unlock')
                ->name('contests.unlock-link');
        });
    });
