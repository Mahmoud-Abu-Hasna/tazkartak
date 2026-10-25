<?php

use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
})->name('home');

// Switch the UI language (ar/en). Persists to session and, if logged in, the user profile.
Route::get('/locale/{locale}', function (string $locale, Request $request) {
    abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);

    $request->session()->put('locale', $locale);

    if ($user = Auth::user()) {
        $user->forceFill(['locale' => $locale])->save();
    }

    return back();
})->name('locale.switch');
