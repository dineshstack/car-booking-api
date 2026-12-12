<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// These pages hold no data. jQuery loads and saves it through /api/v1.
Route::view('profiles', 'profiles.index')->name('profiles.index');
Route::view('profiles/create', 'profiles.create')->name('profiles.create');
Route::view('profiles/{id}/edit', 'profiles.edit')->whereNumber('id')->name('profiles.edit');
