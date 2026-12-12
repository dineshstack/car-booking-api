<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AvailableCarsRequest;
use App\Http\Resources\CarResource;
use App\Http\Responses\ApiResponse;
use App\Repositories\Contracts\CarRepository;
use Illuminate\Http\JsonResponse;

class AvailableCarsController extends Controller
{
    /**
     * A plain read with no business rules, so it calls the repository without an action.
     */
    public function __invoke(AvailableCarsRequest $request, CarRepository $cars): JsonResponse
    {
        $available = $cars->paginateAvailableBetween(
            $request->startsAt(),
            $request->endsAt(),
            $request->integer('per_page', 15),
        );

        return ApiResponse::success('Available cars retrieved.', CarResource::collection($available->withQueryString()));
    }
}
