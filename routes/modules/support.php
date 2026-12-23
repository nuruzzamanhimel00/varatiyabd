<?php

use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\SupportTicketController as AdminSupportTicketController;
use App\Http\Controllers\Support\ContactController;
use App\Http\Controllers\Support\TicketAttachmentController;
use App\Http\Controllers\Support\TicketController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Support: Contact Us and support tickets (SRS 13.1 - 13.4, 14)
|--------------------------------------------------------------------------
| `/contact` is public (guests allowed) and keeps the route name `pages.contact`
| the static pages used to own. Tickets need a signed-in, approved account; the
| admin side needs `role:admin`. Attachments live on a private disk and are only
| served through the authorised download routes.
*/
Route::get('/contact', [ContactController::class, 'create'])->name('pages.contact');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:30,1,contact')
    ->name('contact.store');

Route::middleware(['auth', 'approved'])->group(function (): void {
    Route::get('/support', [TicketController::class, 'index'])->name('support.index');
    Route::get('/support/create', [TicketController::class, 'create'])->name('support.create');
    Route::post('/support', [TicketController::class, 'store'])->name('support.store');
    Route::get('/support/{ticket}', [TicketController::class, 'show'])->whereNumber('ticket')->name('support.show');
    Route::post('/support/{ticket}/reply', [TicketController::class, 'reply'])->middleware('throttle:10,10,ticket-reply')->whereNumber('ticket')->name('support.reply');
    Route::post('/support/{ticket}/close', [TicketController::class, 'close'])->whereNumber('ticket')->name('support.close');
    Route::get('/support/{ticket}/attachments/{attachment}', [TicketAttachmentController::class, 'download'])
        ->whereNumber(['ticket', 'attachment'])
        ->name('support.attachments.download');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/support-tickets', [AdminSupportTicketController::class, 'index'])->name('support.index');
        Route::get('/support-tickets/{ticket}', [AdminSupportTicketController::class, 'show'])->whereNumber('ticket')->name('support.show');
        Route::post('/support-tickets/{ticket}/reply', [AdminSupportTicketController::class, 'reply'])->whereNumber('ticket')->name('support.reply');
        Route::post('/support-tickets/{ticket}/note', [AdminSupportTicketController::class, 'note'])->whereNumber('ticket')->name('support.note');
        Route::post('/support-tickets/{ticket}/assign', [AdminSupportTicketController::class, 'assign'])->whereNumber('ticket')->name('support.assign');
        Route::post('/support-tickets/{ticket}/priority', [AdminSupportTicketController::class, 'priority'])->whereNumber('ticket')->name('support.priority');
        Route::post('/support-tickets/{ticket}/status', [AdminSupportTicketController::class, 'status'])->whereNumber('ticket')->name('support.status');
        Route::get('/support-tickets/{ticket}/attachments/{attachment}', [TicketAttachmentController::class, 'download'])
            ->whereNumber(['ticket', 'attachment'])
            ->name('support.attachments.download');

        Route::get('/contact-messages', [ContactMessageController::class, 'index'])->name('contact-messages.index');
        Route::get('/contact-messages/{contactMessage}', [ContactMessageController::class, 'show'])->whereNumber('contactMessage')->name('contact-messages.show');
        Route::patch('/contact-messages/{contactMessage}', [ContactMessageController::class, 'update'])->whereNumber('contactMessage')->name('contact-messages.update');
        Route::get('/contact-messages/{contactMessage}/attachment', [ContactMessageController::class, 'attachment'])->whereNumber('contactMessage')->name('contact-messages.attachment');
    });
});
