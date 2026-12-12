<?php

namespace App\Http\Resources;

use App\Models\Profile;
use App\Support\ProfilePictures;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Profile
 */
class ProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'birthday' => $this->birthday->toDateString(),
            'age' => $this->age,
            'gender' => $this->gender->value,
            'nationality' => $this->nationality,
            'profile_picture_url' => app(ProfilePictures::class)->temporaryUrl($this->profile_picture_path),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
