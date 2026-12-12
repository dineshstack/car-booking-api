<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Rules\CountryCode;
use Illuminate\Validation\Rule;

/**
 * Update a profile: send only the fields to change.
 *
 * "sometimes" skips a field that was not sent. "required" stops it being sent empty.
 * user_id is not listed, so a profile can never move to another user.
 */
class UpdateProfileRequest extends ProfileRequest
{
    public function rules(): array
    {
        return [
            'first_name' => ['sometimes', 'required', 'string', 'max:100'],
            'last_name' => ['sometimes', 'required', 'string', 'max:100'],
            'email' => [
                'sometimes', 'required', 'string', 'max:254', 'email:rfc,filter',
                // Keeping the same email is fine, so this profile is left out of the check.
                Rule::unique('profiles', 'email')->ignore($this->route('profile')),
            ],
            'phone' => ['sometimes', 'required', 'string', 'regex:/^\+[1-9][0-9]{7,14}$/D'],
            'birthday' => ['sometimes', 'required', 'date_format:Y-m-d', 'before:today', 'after:120 years ago'],
            'age' => ['required_with:birthday', 'integer', 'between:0,120'],
            'gender' => ['sometimes', 'required', Rule::enum(Gender::class)],
            'nationality' => ['sometimes', 'required', new CountryCode],
            'profile_picture' => [ // send null to remove the picture
                'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', // 2048 KB = 2 MB
                'dimensions:min_width=100,min_height=100,max_width=4000,max_height=4000',
            ],
        ];
    }
}
