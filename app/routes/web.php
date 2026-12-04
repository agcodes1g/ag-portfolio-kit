<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\PasswordResetController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\HomeContentController;
use Illuminate\Support\Facades\Route;

// ── Public ───────────────────────────────────────────────────────────────
Route::get('robots.txt', [\App\Http\Controllers\RobotsController::class, 'show'])->name('robots');
// Honeypot: linked invisibly from the public pages and disallowed in robots.txt. Anything that follows it is banned for 24 h.
Route::get('trap/archive', function (\Illuminate\Http\Request $r) {
    abort_unless(\App\Support\AntiScrape::enabled(), 404);
    if (! ($r->user()?->is_admin)) {
        \App\Support\AntiScrape::ban($r->ip());
    }
    abort(403);
})->name('trap');
Route::view('/', 'home')->middleware('throttle:public-pages')->name('home');
Route::post('contact', [\App\Http\Controllers\ContactController::class, 'send'])->middleware('throttle:5,1')->name('contact.send');

// Resume button: request (e-mail + checks), then an expiring private link.
Route::post('resume/request', [\App\Http\Controllers\ResumeController::class, 'request'])->middleware('throttle:6,1')->name('resume.request');
Route::get('resume/open/{token}', [\App\Http\Controllers\ResumeController::class, 'open'])->middleware('throttle:30,1')->where('token', '[A-Za-z0-9]{48}')->name('resume.open');
Route::get('resume/file/{token}', [\App\Http\Controllers\ResumeController::class, 'file'])->middleware('throttle:60,1')->where('token', '[A-Za-z0-9]{48}')->name('resume.file');

// Showcase + blog pages: blocked when their home section is switched off in Admin -> Home Page Content.
Route::get('apps', [\App\Http\Controllers\PublicContentController::class, 'apps'])->middleware(['throttle:public-pages', 'section.enabled:showcase'])->name('apps.index');
Route::get('apps/{slug}', [\App\Http\Controllers\PublicContentController::class, 'app'])->middleware(['throttle:public-pages', 'section.enabled:showcase'])->name('apps.show');
Route::get('blog', [\App\Http\Controllers\PublicContentController::class, 'blog'])->middleware(['throttle:public-pages', 'section.enabled:blog'])->name('blog.index');
Route::get('blog/topic/{topic}', [\App\Http\Controllers\PublicContentController::class, 'blog'])->middleware(['throttle:public-pages', 'section.enabled:blog'])->name('blog.topic');
Route::get('blog/{slug}', [\App\Http\Controllers\PublicContentController::class, 'post'])->middleware(['throttle:public-pages', 'section.enabled:blog'])->name('blog.show');

// Sub-portfolio pages: unlisted, reachable only by their exact link.
Route::get('p/{slug}', [\App\Http\Controllers\PagePublicController::class, 'show'])->middleware('throttle:120,1')->where('slug', '[a-z0-9-]+')->name('page.show');

// ── Admin ────────────────────────────────────────────────────────────────
Route::prefix('admin')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('admin.login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:20,1')->name('admin.login.post');
    Route::get('two-factor', [AuthController::class, 'showChallenge'])->name('admin.two-factor.challenge');
    Route::post('two-factor', [AuthController::class, 'challenge'])->middleware('throttle:20,1')->name('admin.two-factor.verify');

    // Forgot password: every one of these is a 404 unless the owner switched it on in Admin -> Settings.
    $reset = PasswordResetController::class;
    Route::get('forgot-password', [$reset, 'showForgot'])->name('admin.password.request');
    Route::post('forgot-password', [$reset, 'sendLink'])->middleware('throttle:5,1')->name('admin.password.email');
    Route::get('reset-password/{token}', [$reset, 'showReset'])->name('password.reset');
    Route::post('reset-password', [$reset, 'reset'])->middleware('throttle:10,1')->name('admin.password.update');

    Route::middleware('admin')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('admin.logout');
        Route::view('/', 'admin.dashboard')->name('admin.dashboard');

        // Apps (showcase), Blog, Topics
        Route::resource('showcase', \App\Http\Controllers\Admin\ShowcaseController::class)->except('show')->names('admin.showcase');
        Route::delete('showcase/{showcase}/images/{image}', [\App\Http\Controllers\Admin\ShowcaseController::class, 'destroyImage'])->name('admin.showcase.images.destroy');
        Route::resource('posts', \App\Http\Controllers\Admin\PostController::class)->except('show')->names('admin.posts');
        Route::post('topics', [\App\Http\Controllers\Admin\TopicController::class, 'store'])->name('admin.topics.store');
        Route::delete('topics/{topic}', [\App\Http\Controllers\Admin\TopicController::class, 'destroy'])->name('admin.topics.destroy');

        // Resumes: versions, what the public button does, audit log
        $rc = \App\Http\Controllers\Admin\ResumeController::class;
        Route::get('resumes', [$rc, 'index'])->name('admin.resumes.index');
        Route::post('resumes', [$rc, 'store'])->name('admin.resumes.store');
        Route::post('resumes/settings', [$rc, 'settings'])->name('admin.resumes.settings');
        Route::post('resumes/delete', [$rc, 'destroy'])->name('admin.resumes.destroy');
        Route::get('resumes/log', [$rc, 'log'])->name('admin.resumes.log');
        Route::post('resumes/log/delete', [$rc, 'destroyLog'])->name('admin.resumes.log.destroy');
        Route::put('resumes/{resume}', [$rc, 'update'])->whereNumber('resume')->name('admin.resumes.update');
        Route::post('resumes/{resume}/live', [$rc, 'makeLive'])->whereNumber('resume')->name('admin.resumes.live');
        Route::get('resumes/{resume}/file', [$rc, 'file'])->whereNumber('resume')->name('admin.resumes.file');

        // Sub-portfolio pages (each has the same section editor as the home page, on its own data)
        Route::get('pages', [\App\Http\Controllers\Admin\PageController::class, 'index'])->name('admin.pages.index');
        Route::post('pages', [\App\Http\Controllers\Admin\PageController::class, 'store'])->name('admin.pages.store');
        Route::put('pages/{page}', [\App\Http\Controllers\Admin\PageController::class, 'update'])->name('admin.pages.update');
        Route::post('pages/{page}/duplicate', [\App\Http\Controllers\Admin\PageController::class, 'duplicate'])->name('admin.pages.duplicate');
        Route::delete('pages/{page}', [\App\Http\Controllers\Admin\PageController::class, 'destroy'])->name('admin.pages.destroy');
        Route::prefix('pages/{page}/content')->name('admin.pages.content.')->group(function () {
            $c = \App\Http\Controllers\Admin\PageContentController::class;
            Route::get('/', [$c, 'index'])->name('index');
            Route::post('{key}', [$c, 'updateSection'])->name('update');
            Route::post('{key}/toggle', [$c, 'toggle'])->name('toggle');
            Route::post('{key}/variant', [$c, 'variant'])->name('variant');
            Route::post('{key}/appearance', [$c, 'appearance'])->name('appearance');
            Route::post('{key}/pinned', [$c, 'pinned'])->name('pinned');
        });

        // Settings (AI master switch, password)
        Route::get('settings', [\App\Http\Controllers\Admin\SettingsController::class, 'show'])->name('admin.settings');
        Route::post('settings/ai', [\App\Http\Controllers\Admin\SettingsController::class, 'updateAi'])->name('admin.settings.ai');
        Route::post('settings/site-mode', [\App\Http\Controllers\Admin\SettingsController::class, 'updateSiteMode'])->name('admin.settings.sitemode');
        Route::post('settings/anti-scrape', [\App\Http\Controllers\Admin\SettingsController::class, 'updateAntiScrape'])->name('admin.settings.antiscrape');
        Route::post('settings/sign-in', [\App\Http\Controllers\Admin\SettingsController::class, 'updateSignIn'])->name('admin.settings.signin');

        // My profile (email, password, two-step sign-in) and admin accounts (max 3)
        $pc = ProfileController::class;
        Route::get('profile', [$pc, 'show'])->name('admin.profile');
        Route::put('profile', [$pc, 'updateDetails'])->name('admin.profile.update');
        Route::post('profile/notifications', [$pc, 'updateNotifications'])->name('admin.profile.notifications');
        Route::put('profile/password', [$pc, 'updatePassword'])->name('admin.profile.password');
        Route::post('profile/two-factor', [$pc, 'twoFactorStart'])->name('admin.profile.2fa.start');
        Route::post('profile/two-factor/confirm', [$pc, 'twoFactorConfirm'])->middleware('throttle:10,1')->name('admin.profile.2fa.confirm');
        Route::post('profile/two-factor/cancel', [$pc, 'twoFactorCancelSetup'])->name('admin.profile.2fa.cancel');
        Route::delete('profile/two-factor', [$pc, 'twoFactorDisable'])->name('admin.profile.2fa.disable');
        Route::post('profile/two-factor/recovery', [$pc, 'twoFactorRecovery'])->name('admin.profile.2fa.recovery');

        $uc = UserController::class;
        Route::get('users', [$uc, 'index'])->name('admin.users.index');
        Route::post('users', [$uc, 'store'])->name('admin.users.store');
        Route::put('users/{user}', [$uc, 'update'])->name('admin.users.update');
        Route::post('users/{user}/two-factor-reset', [$uc, 'resetTwoFactor'])->name('admin.users.2fa.reset');
        Route::delete('users/{user}', [$uc, 'destroy'])->name('admin.users.destroy');

        Route::get('manual', [\App\Http\Controllers\Admin\ManualController::class, 'show'])->name('admin.manual');

        // Messages
        Route::get('messages', [\App\Http\Controllers\Admin\MessageController::class, 'index'])->name('admin.messages.index');
        Route::post('messages/{message}/read', [\App\Http\Controllers\Admin\MessageController::class, 'read'])->name('admin.messages.read');
        Route::post('messages/bulk', [\App\Http\Controllers\Admin\MessageController::class, 'bulk'])->name('admin.messages.bulk');
        $ms = \App\Http\Controllers\Admin\MessageSettingsController::class;
        Route::get('settings/messages', [$ms, 'show'])->name('admin.msgsettings');
        Route::post('settings/messages', [$ms, 'save'])->name('admin.msgsettings.save');
        Route::post('settings/messages/test-email', [$ms, 'testEmail'])->middleware('throttle:5,1')->name('admin.msgsettings.test');
        Route::post('settings/messages/blocked', [$ms, 'add'])->name('admin.msgsettings.blocked.add');
        Route::delete('settings/messages/blocked', [$ms, 'remove'])->name('admin.msgsettings.blocked.remove');
        Route::post('settings/messages/blocked/import', [$ms, 'import'])->name('admin.msgsettings.blocked.import');
        Route::get('settings/messages/blocked/template', [$ms, 'template'])->name('admin.msgsettings.blocked.template');
        Route::get('settings/messages/blocked/export', [$ms, 'export'])->name('admin.msgsettings.blocked.export');
        Route::delete('messages/{message}', [\App\Http\Controllers\Admin\MessageController::class, 'destroy'])->name('admin.messages.destroy');

        // Home Page Content
        Route::get('home-content', [HomeContentController::class, 'index'])->name('admin.home_content.index');
        Route::post('home-content/{key}', [HomeContentController::class, 'updateSection'])->name('admin.home_content.update');
        Route::post('home-content/{key}/toggle', [HomeContentController::class, 'toggleSection'])->name('admin.home_content.toggle');
        Route::post('home-content/{key}/variant', [HomeContentController::class, 'setVariant'])->name('admin.home_content.variant');
        Route::post('home-content/{key}/appearance', [HomeContentController::class, 'updateAppearance'])->name('admin.home_content.appearance');
        Route::post('home-content/{key}/pinned', [HomeContentController::class, 'setPinnedOpen'])->name('admin.home_content.pinned');
    });
});

// Any other URL, any method: 404. Declared last so every real route wins. It also makes the web group run, so in
// Dev/Private mode even unknown URLs show the holding page instead of a 404 that would reveal what does not exist.
Route::any('{path}', fn () => abort(404))->where('path', '.*');
