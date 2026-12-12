<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Rules\CountryCode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

/**
 * Creating needs every field. Updating checks only the fields that were sent.
 */
class ProfileRequest extends FormRequest
{
    private const int MAX_PICTURE_KILOBYTES = 2048;

    private const int OLDEST_AGE = 120;

    /**
     * Any authenticated user may manage profiles; auth:sanctum on the route checks that.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $profile = $this->route('profile'); // null when creating
        $presence = $profile === null ? ['required'] : ['sometimes', 'required'];

        return [
            // The owner is set once. An update ignores user_id.
            ...($profile === null ? [
                'user_id' => ['required', 'integer', 'exists:users,id', 'unique:profiles,user_id'],
            ] : []),

            // Only the length is checked: names may hold any script, spaces, hyphens or apostrophes.
            'first_name' => [...$presence, 'string', 'max:100'],
            'last_name' => [...$presence, 'string', 'max:100'],

            'email' => [
                ...$presence, 'string', 'max:254', 'email:rfc,filter',
                Rule::unique('profiles', 'email')->ignore($profile),
            ],
            'phone' => [...$presence, 'string', 'regex:/^\+[1-9]\d{7,14}$/D'],

            'birthday' => [
                ...$presence,
                Rule::date()->format('Y-m-d')->beforeToday()->after(today()->subYears(self::OLDEST_AGE)),
            ],
            'gender' => [...$presence, Rule::enum(Gender::class)],
            'nationality' => [...$presence, new CountryCode],

            // The type is read from the file's content, not its name. SVG is out because it can carry
            // scripts, and the size limit in pixels stops a small file unpacking into a huge image.
            'profile_picture' => [
                'nullable',
                File::image()
                    ->types(['jpg', 'jpeg', 'png', 'webp'])
                    ->max(self::MAX_PICTURE_KILOBYTES)
                    ->dimensions(Rule::dimensions()->minWidth(100)->minHeight(100)->maxWidth(4000)->maxHeight(4000)),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.unique' => 'This user already has a profile.',
            'phone.regex' => 'The phone must include the country code, such as +971501234567.',
        ];
    }

    /**
     * Bring equal values to one form before checking them, so that "Sara@Example.com" and
     * "sara@example.com" count as the same address and "+971 50 123 4567" is accepted.
     */
    protected function prepareForValidation(): void
    {
        if ($this->route('profile') === null) {
            $this->mergeIfMissing(['user_id' => $this->user()->id]);
        }

        $normalizers = [
            'email' => fn (string $email) => Str::lower($email),
            'phone' => fn (string $phone) => preg_replace(['/[\s().-]+/', '/^00/'], ['', '+'], $phone),
            'nationality' => fn (string $code) => Str::upper($code),
        ];

        foreach ($normalizers as $field => $normalize) {
            if (is_string($this->input($field))) {
                $this->merge([$field => $normalize($this->input($field))]);
            }
        }
    }
}
