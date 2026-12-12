<?php

arch('repository contracts are interfaces')
    ->expect('App\Repositories\Contracts')
    ->toBeInterfaces();

arch('only the service provider knows the Eloquent repositories')
    ->expect('App\Repositories\Eloquent')
    ->toOnlyBeUsedIn('App\Providers');

arch('controllers do not touch the database')
    ->expect('App\Http\Controllers')
    ->not->toUse('Illuminate\Support\Facades\DB');

arch('every API controller answers through ApiResponse')
    ->expect('App\Http\Controllers\Api')
    ->toUse('App\Http\Responses\ApiResponse');
