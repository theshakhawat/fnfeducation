<?php

use App\Http\Controllers\AboutPageController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CourseSearchController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ServicePageController;
use App\Http\Controllers\SuccessStoryPageController;
use App\Http\Controllers\SuccessStoryShowController;
use App\Http\Controllers\UniversityPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('courses', CourseSearchController::class)->name('courses.index');
Route::get('universities', UniversityPageController::class)->name('universities');
Route::get('services', ServicePageController::class)->name('services');
Route::get('success-stories', SuccessStoryPageController::class)->name('success-stories');
Route::get('success-stories/{successStory:slug}', SuccessStoryShowController::class)->name('success-stories.show');
Route::get('about', AboutPageController::class)->name('about');
Route::get('contact', [ContactController::class, 'show'])->name('contact');
Route::post('contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');

Route::get('book-consultation', [ConsultationController::class, 'create'])->name('consultation.create');
Route::post('book-consultation', [ConsultationController::class, 'store'])->middleware('throttle:consultation')->name('consultation.store');
Route::get('book-consultation/thank-you', [ConsultationController::class, 'thanks'])->name('consultation.thanks');

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:10,1');

    // The throttle prefixes keep these counts apart from failed logins.
    Route::get('forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [ForgotPasswordController::class, 'store'])->middleware('throttle:5,1,forgot-password')->name('password.email');
    Route::get('reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [ResetPasswordController::class, 'store'])->middleware('throttle:10,1,reset-password')->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('logout', LogoutController::class)->name('logout');

    /* Admin panel — every account is an admin */
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::get('visitors', [Admin\VisitorController::class, 'index'])->name('visitors.index');
        Route::delete('visitors', [Admin\VisitorController::class, 'destroyAll'])->name('visitors.destroy-all');
        Route::get('visitors/{visitor}', [Admin\VisitorController::class, 'show'])->name('visitors.show');
        Route::resource('users', Admin\UserController::class)->except('show');
        Route::patch('countries/{country}/featured', [Admin\CountryController::class, 'toggleFeatured'])->name('countries.featured');
        Route::resource('countries', Admin\CountryController::class)->except('show');
        Route::patch('universities/{university}/featured', [Admin\UniversityController::class, 'toggleFeatured'])->name('universities.featured');
        Route::resource('universities', Admin\UniversityController::class)->except('show');
        Route::patch('courses/{course}/featured', [Admin\CourseController::class, 'toggleFeatured'])->name('courses.featured');
        Route::resource('courses', Admin\CourseController::class)->except('show');
        Route::resource('services', Admin\ServiceController::class)->except('show');
        Route::patch('success-stories/{successStory}/featured', [Admin\SuccessStoryController::class, 'toggleFeatured'])->name('success-stories.featured');
        Route::resource('success-stories', Admin\SuccessStoryController::class)->except('show');
        Route::get('general-settings', [Admin\GeneralSettingController::class, 'edit'])->name('general-settings.edit');
        Route::put('general-settings', [Admin\GeneralSettingController::class, 'update'])->name('general-settings.update');
        Route::get('mail-settings', [Admin\MailSettingController::class, 'edit'])->name('mail-settings.edit');
        Route::put('mail-settings', [Admin\MailSettingController::class, 'update'])->name('mail-settings.update');
        Route::post('mail-settings/test', [Admin\MailSettingController::class, 'test'])->middleware('throttle:5,1')->name('mail-settings.test');
        Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::get('page-blocks', [Admin\PageBlockController::class, 'edit'])->name('page-blocks.edit');
        Route::put('page-blocks/{block}', [Admin\PageBlockController::class, 'update'])->name('page-blocks.update')->whereIn('block', array_keys(config('blocks')));
        Route::get('home-sections', [Admin\HomeSectionController::class, 'edit'])->name('home-sections.edit');
        Route::put('home-sections', [Admin\HomeSectionController::class, 'update'])->name('home-sections.update');
        Route::get('home-banner', [Admin\HomeBannerController::class, 'edit'])->name('home-banner.edit');
        Route::put('home-banner', [Admin\HomeBannerController::class, 'update'])->name('home-banner.update');
        Route::put('navbar/button', [Admin\NavItemController::class, 'updateButton'])->name('navbar.button');
        Route::resource('navbar', Admin\NavItemController::class)->parameters(['navbar' => 'navItem'])->only(['index', 'store', 'update', 'destroy']);
        Route::resource('social-links', Admin\SocialLinkController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::patch('consultations/{consultation}/status', [Admin\ConsultationController::class, 'updateStatus'])->name('consultations.status');
        Route::get('consultations/export', [Admin\ConsultationController::class, 'export'])->name('consultations.export');
        Route::resource('consultations', Admin\ConsultationController::class)->only(['index', 'show', 'update', 'destroy']);

        Route::patch('messages/{message}/unread', [Admin\ContactMessageController::class, 'markUnread'])->name('messages.unread');
        Route::resource('messages', Admin\ContactMessageController::class)->only(['index', 'show', 'destroy']);

        Route::get('search', Admin\SearchController::class)->middleware('throttle:120,1')->name('search');
        Route::get('notifications', [Admin\NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/read-all', [Admin\NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::delete('notifications', [Admin\NotificationController::class, 'destroyAll'])->name('notifications.destroy-all');
        Route::get('notifications/{notification}/open', [Admin\NotificationController::class, 'open'])->name('notifications.open');
        Route::patch('notifications/{notification}/read', [Admin\NotificationController::class, 'markRead'])->name('notifications.read');
        Route::patch('notifications/{notification}/unread', [Admin\NotificationController::class, 'markUnread'])->name('notifications.unread');
        Route::delete('notifications/{notification}', [Admin\NotificationController::class, 'destroy'])->name('notifications.destroy');
    });
});

/*
 * Unknown URLs run through the web middleware, so the 404 page knows the
 * signed-in admin and the website's menu.
 */
Route::any('{fallbackPlaceholder}', fn () => abort(404))->where('fallbackPlaceholder', '.*')->fallback();
