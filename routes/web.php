<?php

use App\Http\Controllers\Admin\CertificateController as AdminCertificateController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HistoryController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SkillController;
use App\Http\Controllers\Admin\TwoFactorController;
use App\Http\Controllers\AssociationController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DataLabController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LibraryAnalyticsController;
use App\Http\Controllers\ProfileFileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TopsisController;
use App\Http\Middleware\RecordTraffic;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->middleware(RecordTraffic::class)->name('home');
Route::get('/data-lab', DataLabController::class)->middleware(RecordTraffic::class)->name('data-lab');
Route::get('/data-lab/fp-growth', AssociationController::class)->middleware(RecordTraffic::class)->name('data-lab.associations');
Route::get('/data-lab/perpustakaan', LibraryAnalyticsController::class)->middleware(RecordTraffic::class)->name('data-lab.library');
Route::get('/data-lab/topsis', TopsisController::class)->middleware(RecordTraffic::class)->name('data-lab.topsis');
Route::get('/data-lab/topsis/hasil', TopsisController::class)->name('data-lab.results');
if (! app()->environment('preview')) {
    Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');
}
Route::get('/site/{asset}', [ProfileFileController::class, 'branding'])->whereIn('asset', ['favicon', 'share'])->name('site.asset');
Route::get('/profile/photo', [ProfileFileController::class, 'photo'])->name('profile.photo');
Route::get('/skills/{skill}/icon', [SkillController::class, 'icon'])->name('skills.icon');
Route::get('/certificates', [CertificateController::class, 'index'])->middleware(RecordTraffic::class)->name('certificates.index');
Route::get('/certificates/{certificate}/document', [CertificateController::class, 'document'])->name('certificates.document');
Route::get('/cv', [ProfileFileController::class, 'cv'])->name('profile.cv');
Route::get('/projects', [ProjectController::class, 'index'])->middleware(RecordTraffic::class)->name('projects.index');
Route::get('/projects/{slug}', [ProjectController::class, 'show'])->middleware(RecordTraffic::class)->name('projects.show');

Route::get('/projects/{project:slug}/image', [ProjectController::class, 'image'])->name('projects.image');

if (app()->environment('local', 'testing')
    || (app()->environment('production') && config('portfolio.admin_production_enabled'))) {
    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::middleware('guest')->group(function (): void {
            Route::get('login', [SessionController::class, 'create'])->name('login');
            Route::get('challenge', [SessionController::class, 'challenge'])->name('challenge');
            Route::post('challenge', [SessionController::class, 'verify'])->middleware('throttle:admin-challenge')->name('challenge.verify');
            Route::post('login', [SessionController::class, 'store'])
                ->middleware('throttle:5,1')->name('login.store');
        });

        Route::post('logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');

        Route::middleware(['auth', 'can:access-admin'])->group(function (): void {
            Route::get('/', DashboardController::class)->name('dashboard');
            Route::get('security', [TwoFactorController::class, 'show'])->name('security');
            Route::post('security', [TwoFactorController::class, 'update'])->middleware('throttle:8,1')->name('security.update');
            Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
            Route::patch('settings', [SettingsController::class, 'update'])->name('settings.update');
            Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
            Route::resource('messages', MessageController::class)
                ->parameters(['messages' => 'contactMessage'])
                ->only(['index', 'show', 'update', 'destroy']);
            Route::resource('certificates', AdminCertificateController::class)->except('show');
            Route::resource('history', HistoryController::class)->except('show');
            Route::resource('skills', SkillController::class)->except('show');
            Route::resource('projects', AdminProjectController::class)->except('show');
        });
    });
}
