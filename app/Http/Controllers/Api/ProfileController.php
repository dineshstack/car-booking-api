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
use App\Models\Profile;
use App\Repositories\Contracts\ProfileRepository;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ProfileController extends Controller
{
    public function index(ListProfilesRequest $request, ProfileRepository $profiles): AnonymousResourceCollection
    {
        return ProfileResource::collection(
            $profiles->paginate($request->integer('per_page', 15))->withQueryString(),
        );
    }

    public function store(StoreProfileRequest $request, CreateProfile $createProfile): ProfileResource
    {
        return ProfileResource::make($createProfile->handle($request->validated()));
    }

    public function show(Profile $profile): ProfileResource
    {
        return ProfileResource::make($profile);
    }

    public function update(UpdateProfileRequest $request, Profile $profile, UpdateProfile $updateProfile): ProfileResource
    {
        return ProfileResource::make($updateProfile->handle($profile, $request->validated()));
    }

    public function destroy(Profile $profile, DeleteProfile $deleteProfile): Response
    {
        $deleteProfile->handle($profile);

        return response()->noContent();
    }
}
