<?php

use App\Livewire\Banks;
use App\Livewire\Commitments;
use App\Livewire\Dashboard;
use App\Livewire\Login;
use App\Livewire\Transactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::livewire('/entrar', Login::class)->middleware('guest')->name('login');

Route::middleware('auth')->group(function () {
    Route::livewire('/', Dashboard::class)->name('dashboard');
    Route::livewire('/lancamentos', Transactions::class)->name('transactions');
    Route::livewire('/contas', Commitments::class)->name('commitments');
    Route::livewire('/bancos', Banks::class)->name('banks');

    Route::post('/sair', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
