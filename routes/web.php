<?php

use App\Http\Controllers\ApplicationAttachmentController;
use App\Http\Controllers\ApplicationNoteController;
use App\Http\Controllers\ApplicationTaskController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InterviewController;
use App\Http\Controllers\JobApplicationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('applications/table', [JobApplicationController::class, 'table'])
        ->name('applications.table');
    Route::get('applications/kanban', fn () => redirect()->route('applications.index'))
        ->name('applications.kanban');
    Route::get('applications/{application}/modal', [JobApplicationController::class, 'modal'])
        ->name('applications.modal');
    Route::put('applications/{application}/modal', [JobApplicationController::class, 'updateModal'])
        ->name('applications.modal.update');
    Route::resource('applications', JobApplicationController::class);
    Route::patch('applications/{application}/status', [JobApplicationController::class, 'updateStatus'])
        ->name('applications.status.update');
    Route::post('applications/{application}/notes', [ApplicationNoteController::class, 'store'])
        ->name('applications.notes.store');
    Route::patch('notes/{note}', [ApplicationNoteController::class, 'update'])
        ->name('notes.update');
    Route::post('applications/{application}/contacts', [ContactController::class, 'store'])
        ->name('applications.contacts.store');
    Route::patch('contacts/{contact}', [ContactController::class, 'update'])
        ->name('contacts.update');
    Route::post('applications/{application}/interviews', [InterviewController::class, 'store'])
        ->name('applications.interviews.store');
    Route::patch('interviews/{interview}', [InterviewController::class, 'update'])
        ->name('interviews.update');
    Route::post('applications/{application}/tasks', [ApplicationTaskController::class, 'store'])
        ->name('applications.tasks.store');
    Route::post('applications/{application}/attachments', [ApplicationAttachmentController::class, 'store'])
        ->name('applications.attachments.store');
    Route::get('attachments/{attachment}/download', [ApplicationAttachmentController::class, 'download'])
        ->name('attachments.download');
    Route::patch('attachments/{attachment}', [ApplicationAttachmentController::class, 'update'])
        ->name('attachments.update');
    Route::delete('attachments/{attachment}', [ApplicationAttachmentController::class, 'destroy'])
        ->name('attachments.destroy');
    Route::patch('tasks/{task}/complete', [ApplicationTaskController::class, 'complete'])
        ->name('tasks.complete');
    Route::patch('tasks/{task}', [ApplicationTaskController::class, 'update'])
        ->name('tasks.update');
    Route::delete('tasks/{task}', [ApplicationTaskController::class, 'destroy'])
        ->name('tasks.destroy');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
