<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\PanelController as AdminPanelController;
use App\Http\Controllers\MpesaController;
use App\Http\Controllers\TicketController;

Route::get('/', [TicketController::class, 'index']);
Route::post('/buy-ticket', [TicketController::class, 'buyTicket'])->name('buy.ticket');
Route::post('/mpesa/callback', [MpesaController::class, 'callback']);

Route::get('/check-payment/{checkoutId}', [MpesaController::class, 'checkPayment'])->name('payment.check');
Route::get('/ticket/{id}', [TicketController::class, 'showTicket'])->name('ticket.show');
Route::get('/ticket/{id}/download', [TicketController::class, 'downloadTicket'])->name('ticket.download');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');

    Route::middleware('admin.auth')->group(function () {
        Route::get('/', [AdminPanelController::class, 'dashboard'])->name('dashboard');
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        Route::get('/tickets', [AdminPanelController::class, 'tickets'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [AdminPanelController::class, 'ticketDetails'])->name('tickets.show');

        Route::get('/validate', [AdminPanelController::class, 'validationPage'])->name('validate');
        Route::post('/validate', [AdminPanelController::class, 'validateTicket'])->name('validate.submit');

        Route::get('/settings', [AdminPanelController::class, 'settings'])->name('settings');
        Route::post('/settings', [AdminPanelController::class, 'updateSettings'])->name('settings.update');
    });
});
