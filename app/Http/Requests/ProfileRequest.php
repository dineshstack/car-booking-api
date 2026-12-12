<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * What StoreProfileRequest and UpdateProfileRequest have in common.
 * The rules for each field are in those two classes.
 */
abstract class ProfileRequest extends FormRequest
{
    /**
     * Any logged-in user may manage profiles. The route already checks the token.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Runs before the rules: tidy up the input, so the same value is always saved the same way.
     */
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        $phone = $this->input('phone');
        $nationality = $this->input('nationality');

        if (is_string($email)) {
            $this->merge(['email' => strtolower($email)]);
        }

        if (is_string($phone)) {
            // "00971 50-123 4567" becomes "+971501234567"
            $phone = str_replace([' ', '-', '.', '(', ')'], '', $phone);

            if (str_starts_with($phone, '00')) {
                $phone = '+'.substr($phone, 2);
            }

            $this->merge(['phone' => $phone]);
        }

        if (is_string($nationality)) {
            $this->merge(['nationality' => strtoupper($nationality)]);
        }
    }

    /**
     * Runs after the rules: check that the age matches the birthday.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $alreadyInvalid = $validator->errors()->hasAny(['age', 'birthday']);

                if ($alreadyInvalid || ! $this->has('age')) {
                    return;
                }

                // An update may send only the age. Then compare it with the saved birthday.
                $birthday = $this->date('birthday') ?? $this->route('profile')->birthday;

                // The user's date can be one day away from the server's date (time zones),
                // so close to a birthday both the old and the new age are accepted.
                $ageYesterday = (int) $birthday->diffInYears(today()->subDay());
                $ageTomorrow = (int) $birthday->diffInYears(today()->addDay());
                $age = $this->integer('age');

                if ($age !== $ageYesterday && $age !== $ageTomorrow) {
                    $validator->errors()->add('age', 'The age does not match the birthday.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.unique' => 'This user already has a profile.',
            'phone.regex' => 'The phone must include the country code, such as +971501234567.',
            'age.required_with' => 'Send the age together with the new birthday.',
        ];
    }
}
