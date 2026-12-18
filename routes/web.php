<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\DispositionController;
use App\Http\Controllers\DispositionResponseController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\LetterDeliveryController;
use App\Http\Controllers\MailboxController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfficerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => auth()->check() ? redirect('/letters/inbox') : Inertia::render('auth/Login'))->name('home');
Route::middleware(['auth', 'active'])->group(function (): void {
    Route::redirect('/dashboard', '/letters/inbox')->name('dashboard');
    Route::get('/mail/{folder}', [MailboxController::class, 'index'])->name('mailbox');
    Route::get('/letters/inbox', [MailboxController::class, 'index'])->name('letters.inbox');
    Route::get('/letters/{letter}', [MailboxController::class, 'show'])->name('letters.show');
    Route::get('/attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
    Route::get('/dispositions/{disposition}/print', [DispositionController::class, 'print'])->name('dispositions.print');
    Route::get('/officer/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/officer/registrations', [OfficerController::class, 'index'])->name('officer.index');
    Route::get('/admin/{section?}', [MasterController::class, 'index'])->name('masters.index');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::middleware('throttle:office')->group(function (): void {
        Route::post('/letters', [LetterController::class, 'store'])->name('letters.store');
        Route::post('/letters/{letter}', [LetterController::class, 'update'])->name('letters.update');
        Route::post('/letters/{letter}/read', [LetterController::class, 'read'])->name('letters.read');
        Route::post('/letters/{letter}/mailbox', [LetterController::class, 'mailbox'])->name('letters.mailbox');
        Route::delete('/letters/{letter}', [LetterController::class, 'destroy'])->name('letters.destroy');
        Route::post('/letters/{letter}/forward', [LetterDeliveryController::class, 'store'])->name('letters.forward');
        Route::post('/letters/{letter}/dispositions', [DispositionController::class, 'store'])->name('dispositions.store');
        Route::post('/disposition-recipients/{recipient}/response', [DispositionResponseController::class, 'update'])->name('dispositions.respond');
        Route::post('/officer/registrations', [OfficerController::class, 'store'])->name('officer.store');
        Route::post('/officer/registrations/{registration}/distribute', [OfficerController::class, 'distribute'])->name('officer.distribute');
        Route::post('/admin/{section}', [MasterController::class, 'store'])->name('masters.store');
        Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/notifications/read', [NotificationController::class, 'update'])->name('notifications.read');
    });
});
