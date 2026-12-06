<?php

use App\Http\Controllers\BrandingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/branding/logo', [BrandingController::class, 'logo'])->name('branding.logo');
Route::get('/', [RegistrationController::class, 'create'])->name('register.create');
Route::post('/register/lookup', [RegistrationController::class, 'lookup'])
    ->middleware('throttle:30,1')
    ->name('register.lookup');
Route::post('/register', [RegistrationController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('register.store');

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [LoginController::class, 'create'])->name('login');
    Route::post('/admin/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware('auth')->prefix('admin')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/questions', [QuestionController::class, 'index'])->name('admin.questions.index');
    Route::get('/branding', [BrandingController::class, 'edit'])->name('admin.branding.edit');
    Route::post('/branding', [BrandingController::class, 'update'])->name('admin.branding.update');
    Route::post('/sections', [QuestionController::class, 'storeSection'])->name('admin.sections.store');
    Route::put('/sections/{section}', [QuestionController::class, 'updateSection'])->name('admin.sections.update');
    Route::delete('/sections/{section}', [QuestionController::class, 'destroySection'])->name('admin.sections.destroy');
    Route::post('/sections/{section}/move', [QuestionController::class, 'moveSection'])->name('admin.sections.move');
    Route::post('/questions', [QuestionController::class, 'store'])->name('admin.questions.store');
    Route::put('/questions/{question}', [QuestionController::class, 'update'])->name('admin.questions.update');
    Route::delete('/questions/{question}', [QuestionController::class, 'destroy'])->name('admin.questions.destroy');
    Route::post('/questions/{question}/move', [QuestionController::class, 'move'])->name('admin.questions.move');
    Route::post('/password', [PasswordController::class, 'update'])->name('admin.password');
    Route::get('/shareholders/import-template', [DashboardController::class, 'template'])
        ->name('admin.shareholders.template');
    Route::post('/shareholders/import', [DashboardController::class, 'import'])
        ->name('admin.shareholders.import');
    Route::post('/shareholders/delete-all', [DashboardController::class, 'destroyAll'])
        ->name('admin.shareholders.destroy-all');
    Route::post('/shareholders/{shareholder}/update', [DashboardController::class, 'update'])
        ->name('admin.shareholders.update');
    Route::post('/shareholders/{shareholder}/delete', [DashboardController::class, 'destroy'])
        ->name('admin.shareholders.destroy');
    Route::post('/shareholders/{shareholder}/checked', [DashboardController::class, 'updateChecked'])
        ->name('admin.shareholders.checked');
    Route::post('/shareholders/{shareholder}/reset', [DashboardController::class, 'reset'])
        ->name('admin.shareholders.reset');
    Route::get('/shareholders/{shareholder}/photo/{side}', [DashboardController::class, 'photo'])
        ->whereIn('side', ['front', 'back'])
        ->name('admin.shareholders.photo');
});
