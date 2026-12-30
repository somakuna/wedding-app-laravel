<?php

use App\Http\Controllers\InvitationController;
use App\Http\Middleware\EnsureRsvpIsOpen;
use Illuminate\Support\Facades\Route;

Route::get('/', [InvitationController::class, 'show'])->name('home');
Route::get('/potvrda-dolaska/token', [InvitationController::class, 'token'])->name('rsvp.token');
Route::post('/potvrda-dolaska', [InvitationController::class, 'store'])
    ->middleware([EnsureRsvpIsOpen::class, 'throttle:rsvp'])
    ->name('rsvp.store');
