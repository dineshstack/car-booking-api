<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AvailableCarsRequest;
use App\Http\Resources\CarResource;
use App\Repositories\Contracts\CarRepository;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AvailableCarsController extends Controller
{
    /**
     * A plain read with no business rules, so it calls the repository without an action.
     */
    public function __invoke(AvailableCarsRequest $request, CarRepository $cars): AnonymousResourceCollection
    {
        $available = $cars->paginateAvailableBetween(
            $request->startsAt(),
            $request->endsAt(),
            $request->integer('per_page', 15),
        );

        return CarResource::collection($available->withQueryString());
    }
}
