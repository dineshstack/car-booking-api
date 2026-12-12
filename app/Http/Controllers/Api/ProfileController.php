<?php

namespace App\Http\Controllers\Api;

use App\Actions\CreateProfile;
use App\Actions\DeleteProfile;
use App\Actions\UpdateProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListProfilesRequest;
use App\Http\Requests\StoreProfileRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Http\Responses\ApiResponse;
use App\Models\Profile;
use App\Repositories\Contracts\ProfileRepository;
use Illuminate\Http\JsonResponse;

class ProfileController extends Controller
{
    public function index(ListProfilesRequest $request, ProfileRepository $profiles): JsonResponse
    {
        $page = $profiles->paginate($request->integer('per_page', 15))->withQueryString();

        return ApiResponse::success('Profiles retrieved.', ProfileResource::collection($page));
    }

    public function store(StoreProfileRequest $request, CreateProfile $createProfile): JsonResponse
    {
        $profile = $createProfile->handle($request->validated());

        return ApiResponse::success('Profile created.', ProfileResource::make($profile), 201);
    }

    public function show(Profile $profile): JsonResponse
    {
        return ApiResponse::success('Profile retrieved.', ProfileResource::make($profile));
    }

    public function update(UpdateProfileRequest $request, Profile $profile, UpdateProfile $updateProfile): JsonResponse
    {
        $profile = $updateProfile->handle($profile, $request->validated());

        return ApiResponse::success('Profile updated.', ProfileResource::make($profile));
    }

    public function destroy(Profile $profile, DeleteProfile $deleteProfile): JsonResponse
    {
        $deleteProfile->handle($profile);

        return ApiResponse::success('Profile deleted.');
    }
}
