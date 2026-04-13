<?php

use App\Http\Controllers\FamilyController;
use App\Livewire\Dashboard;
use App\Livewire\Onboarding;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Fortify;

/**
 * Fortify View Mappings
 */
Fortify::loginView(fn () => view('livewire.auth.login'));
Fortify::registerView(fn () => view('livewire.auth.register'));
Fortify::requestPasswordResetLinkView(fn () => view('livewire.auth.forgot-password'));
Fortify::resetPasswordView(fn ($request) => view('livewire.auth.reset-password', ['request' => $request]));
Fortify::verifyEmailView(fn () => view('livewire.auth.verify-email'));
Fortify::confirmPasswordView(fn () => view('livewire.auth.confirm-password'));
Fortify::twoFactorChallengeView(fn () => view('livewire.auth.two-factor-challenge'));

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }
    return view('welcome');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', Dashboard::class)->name('dashboard');

    Route::get('onboarding', Onboarding::class)->name('onboarding');

    // Family Management
    Route::post('families', [FamilyController::class, 'store'])->name('families.store');
    Route::post('families/join', [FamilyController::class, 'join'])->name('families.join');
    
    // Feature Actions
    Route::post('meals/plan', [FamilyController::class, 'addMealPlan'])->name('meals.plan');
    Route::post('tasks/{task}/claim', [FamilyController::class, 'claimTask'])->name('tasks.claim');
    Route::post('personal-tasks', [FamilyController::class, 'storePersonalTask'])->name('personal-tasks.store');
});

require __DIR__.'/settings.php';
