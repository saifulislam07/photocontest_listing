<?php

use App\Http\Controllers\Admin\AdvertisementController as AdminAdvertisementController;
use App\Http\Controllers\Admin\BlogPostController as AdminBlogPostController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\ContestController as AdminContestController;
use App\Http\Controllers\Admin\ContestSiteController;
use App\Http\Controllers\Admin\CountryController as AdminCountryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EmailMarketingController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\MenuController as AdminMenuController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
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
Route::get('/submit-contest', [ContestController::class, 'createSubmission'])->name('contests.submit');
Route::post('/submit-contest', [ContestController::class, 'storeSubmission'])->name('contests.submit.store');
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
        // Every staff role reaches the dashboard; each section below is gated
        // by its own permission, reads and deletes included — not only the
        // form saves.
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::middleware('can:Manage contests')->group(function () {
            Route::delete('contests/bulk-delete', [AdminContestController::class, 'bulkDestroy'])->name('contests.bulk-destroy');
            Route::resource('contests', AdminContestController::class);
        });
        Route::middleware('can:Manage contest sites')->group(function () {
            Route::delete('contest-sites/bulk-delete', [ContestSiteController::class, 'bulkDestroy'])->name('contest-sites.bulk-destroy');
            Route::resource('contest-sites', ContestSiteController::class)->except('show')->parameters([
                'contest-sites' => 'contest_site',
            ]);
        });
        Route::middleware('can:Manage users')->group(function () {
            Route::get('members', [MemberController::class, 'index'])->name('members.index');
            Route::delete('members/bulk-delete', [MemberController::class, 'bulkDestroy'])->name('members.bulk-destroy');
        });
        Route::middleware('can:Manage email marketing')->group(function () {
            Route::get('email-marketing', [EmailMarketingController::class, 'index'])->name('email-marketing.index');
            Route::post('email-marketing/subscribers', [EmailMarketingController::class, 'storeSubscriber'])->name('email-marketing.subscribers.store');
            Route::post('email-marketing/import-members', [EmailMarketingController::class, 'importMembers'])->name('email-marketing.import-members');
            Route::post('email-marketing/campaigns', [EmailMarketingController::class, 'storeCampaign'])->name('email-marketing.campaigns.store');
            Route::delete('email-marketing/subscribers/{subscriber}', [EmailMarketingController::class, 'destroySubscriber'])->name('email-marketing.subscribers.destroy');
        });
        Route::middleware('can:Manage advertisements')->group(function () {
            Route::delete('advertisements/bulk-delete', [AdminAdvertisementController::class, 'bulkDestroy'])->name('advertisements.bulk-destroy');
            Route::resource('advertisements', AdminAdvertisementController::class)->except('show');
        });
        Route::middleware('can:Manage subscriptions')->group(function () {
            Route::delete('subscription-packages/bulk-delete', [AdminSubscriptionPackageController::class, 'bulkDestroy'])->name('subscription-packages.bulk-destroy');
            Route::resource('subscription-packages', AdminSubscriptionPackageController::class);
        });
        Route::middleware('can:Manage payments')->group(function () {
            Route::get('payments', [AdminPaymentController::class, 'index'])->name('payments.index');
            Route::post('payments/{payment}/approve', [AdminPaymentController::class, 'approve'])->name('payments.approve');
            Route::post('payments/{payment}/reject', [AdminPaymentController::class, 'reject'])->name('payments.reject');
        });
        Route::middleware('can:Manage content')->group(function () {
            Route::delete('categories/bulk-delete', [AdminCategoryController::class, 'bulkDestroy'])->name('categories.bulk-destroy');
            Route::resource('categories', AdminCategoryController::class)->except('show');
            Route::delete('countries/bulk-delete', [AdminCountryController::class, 'bulkDestroy'])->name('countries.bulk-destroy');
            Route::resource('countries', AdminCountryController::class)->except('show');
            Route::resource('menus', AdminMenuController::class)->except('show');
            Route::scopeBindings()->group(function () {
                Route::post('menus/{menu}/items', [AdminMenuController::class, 'storeItem'])->name('menus.items.store');
                Route::put('menus/{menu}/items/{item}', [AdminMenuController::class, 'updateItem'])->name('menus.items.update');
                Route::delete('menus/{menu}/items/{item}', [AdminMenuController::class, 'destroyItem'])->name('menus.items.destroy');
            });
            Route::delete('blog-posts/bulk-delete', [AdminBlogPostController::class, 'bulkDestroy'])->name('blog-posts.bulk-destroy');
            Route::resource('blog-posts', AdminBlogPostController::class)->except('show')->parameters([
                'blog-posts' => 'blog_post',
            ]);
            Route::resource('pages', AdminPageController::class)->except('show');
        });
        Route::middleware('can:Manage settings')->group(function () {
            Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        });
    });

require __DIR__.'/auth.php';
