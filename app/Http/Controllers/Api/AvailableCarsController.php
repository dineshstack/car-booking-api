<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AvailableCarsRequest;
use App\Http\Resources\CarResource;
use App\Models\Car;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AvailableCarsController extends Controller
{
    public function __invoke(AvailableCarsRequest $request): AnonymousResourceCollection
    {
        $cars = Car::query()
            ->availableBetween($request->startsAt(), $request->endsAt())
            ->with('branch')
            ->orderBy('id')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return CarResource::collection($cars);
    }
}
