<?php

use App\Http\Controllers\Api\Auth\ForgotPasswordController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\LogoutAllController;
use App\Http\Controllers\Api\Auth\LogoutController;
use App\Http\Controllers\Api\Auth\PasswordUpdateController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\Auth\ResendVerificationController;
use App\Http\Controllers\Api\Auth\ResetPasswordController;
use App\Http\Controllers\Api\Auth\VerifyEmailController;
use App\Http\Controllers\Api\AssemblyEventController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\CondoNotificationController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\DepartmentFineController;
use App\Http\Controllers\Api\LivePollController;
use App\Http\Controllers\Api\MaintenanceChargeController;
use App\Http\Controllers\Api\MeController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/register', RegisterController::class);
Route::post('/auth/login', LoginController::class);
Route::post('/auth/forgot-password', ForgotPasswordController::class);
Route::post('/auth/reset-password', ResetPasswordController::class);

Route::get('/email/verify/{id}/{hash}', VerifyEmailController::class)
    ->middleware('signed')
    ->name('verification.verify');

Route::get('/departments', DepartmentController::class);

Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/auth/logout', LogoutController::class);
    Route::post('/auth/email/resend', ResendVerificationController::class)->middleware('throttle:6,1');
    Route::get('/auth/me', MeController::class);
});

Route::middleware(['auth:sanctum', 'verified'])->group(function () {
    Route::put('/auth/password', PasswordUpdateController::class);

    Route::get('/assembly-events', [AssemblyEventController::class, 'index']);

    Route::get('/chat/messages', [ChatController::class, 'index']);
    Route::post('/chat/messages', [ChatController::class, 'store']);

    Route::get('/polls/active', [LivePollController::class, 'active']);
    Route::post('/polls/{pollId}/vote', [LivePollController::class, 'vote']);

    Route::get('/notifications', [CondoNotificationController::class, 'index']);
    Route::get('/notifications/{id}', [CondoNotificationController::class, 'show']);
    Route::patch('/notifications/{id}/read', [CondoNotificationController::class, 'markRead']);
    Route::post('/notifications/demo', [CondoNotificationController::class, 'demo']);

    Route::middleware(['role:admin'])->group(function () {
        Route::get('/polls', [LivePollController::class, 'index']);
        Route::post('/polls', [LivePollController::class, 'store']);
        Route::patch('/polls/{poll}', [LivePollController::class, 'update']);
        Route::delete('/polls/{poll}', [LivePollController::class, 'destroy']);
        Route::post('/auth/logout-all', LogoutAllController::class);

        Route::post('/assembly-events', [AssemblyEventController::class, 'store']);
        Route::get('/fines', [DepartmentFineController::class, 'index']);
        Route::post('/fines', [DepartmentFineController::class, 'store']);
        Route::patch('/fines/{fine}', [DepartmentFineController::class, 'update']);
        Route::delete('/fines/{fine}', [DepartmentFineController::class, 'destroy']);

        Route::get('/maintenance-charges', [MaintenanceChargeController::class, 'index']);
        Route::post('/maintenance-charges', [MaintenanceChargeController::class, 'store']);
        Route::patch('/maintenance-charges/{charge}', [MaintenanceChargeController::class, 'update']);
        Route::delete('/maintenance-charges/{charge}', [MaintenanceChargeController::class, 'destroy']);
    });
});
