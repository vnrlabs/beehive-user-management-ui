<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VnrLabs\Beehive\UserManagementUi\BrowserRoutes;
use VnrLabs\Beehive\UserManagementUi\Http\AccountProfileController;
use VnrLabs\Beehive\UserManagementUi\Http\LifecycleController;
use VnrLabs\Beehive\UserManagementUi\Http\PasswordController;
use VnrLabs\Beehive\UserManagementUi\Http\RestrictedController;
use VnrLabs\Beehive\UserManagementUi\Http\UsersController;
use VnrLabs\Beehive\UserManagementUi\Http\VerificationController;

Route::middleware(BrowserRoutes::middleware())->prefix(config('user-management-ui.prefix'))->name('user-management-ui.')
    ->group(static function (): void {
        Route::get('/', [UsersController::class, 'index'])->name('users.index');
        Route::get('my-account/password', [PasswordController::class, 'changeForm'])->name('password.change');
        Route::post('my-account/password', [PasswordController::class, 'change'])->name('password.change.submit');
        Route::get('create', [AccountProfileController::class, 'create'])->name('users.create');
        Route::post('/', [AccountProfileController::class, 'store'])->name('users.store');
        Route::get('{user}/edit', [AccountProfileController::class, 'edit'])->name('users.edit');
        Route::patch('{user}', [AccountProfileController::class, 'update'])->name('users.update');
        Route::get('{user}/lifecycle/{operation}', [LifecycleController::class, 'confirm'])->name('users.lifecycle.confirm');
        Route::post('{user}/lifecycle/{operation}', [LifecycleController::class, 'submit'])->name('users.lifecycle.submit');
        Route::get('{user}/verification/{identifier}/{intent}', [VerificationController::class, 'confirm'])->name('users.verify.confirm');
        Route::post('{user}/verification/{identifier}/{intent}', [VerificationController::class, 'submit'])->name('users.verify');
        Route::get('{user}/access', [UsersController::class, 'access'])->name('users.access');
        Route::get('{user}/password/temporary', [PasswordController::class, 'temporaryForm'])->name('password.temporary-form');
        Route::post('{user}/password/temporary', [PasswordController::class, 'temporary'])->name('password.temporary');
        Route::get('{user}/password/reset', [PasswordController::class, 'resetForm'])->name('password.reset-form');
        Route::post('{user}/password/reset', [PasswordController::class, 'reset'])->name('password.reset');
        Route::get('{user}', [UsersController::class, 'show'])->name('users.show');
    });

Route::middleware('web')->prefix(config('user-management-ui.prefix'))->name('user-management-ui.restricted.')
    ->group(static function (): void {
        Route::get('restricted/inactive', [RestrictedController::class, 'inactive'])->name('inactive');
        Route::get('restricted/temporary-expired', [RestrictedController::class, 'expired'])->name('expired');
    });
