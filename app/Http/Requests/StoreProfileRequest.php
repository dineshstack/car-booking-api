<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Rules\CountryCode;
use Illuminate\Validation\Rule;

/**
 * Create a profile: every field is required except the picture.
 */
class StoreProfileRequest extends ProfileRequest
{
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id', 'unique:profiles,user_id'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'max:254', 'email:rfc,filter', 'unique:profiles,email'],
            'phone' => ['required', 'string', 'regex:/^\+[1-9][0-9]{7,14}$/D'],
            'birthday' => ['required', 'date_format:Y-m-d', 'before:today', 'after:120 years ago'],
            'age' => ['required', 'integer', 'between:0,120'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'nationality' => ['required', new CountryCode],
            'profile_picture' => [
                'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', // 2048 KB = 2 MB
                'dimensions:min_width=100,min_height=100,max_width=4000,max_height=4000',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        // When no user_id is sent, the profile is for the logged-in user.
        $this->mergeIfMissing(['user_id' => $this->user()->id]);
    }
}
