<?php

namespace App\Http\Requests;

use App\Enums\CarStatus;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    /**
     * Any authenticated customer may book; auth:sanctum on the route checks that.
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
        return [
            'car_id' => [
                'required',
                'integer',
                Rule::exists('cars', 'id')->where('status', CarStatus::Active->value),
            ],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'car_id.exists' => 'The selected car does not exist or cannot be rented.',
        ];
    }

    /**
     * Dates are stored in UTC. Clients may send any ISO 8601 offset.
     */
    public function startsAt(): CarbonImmutable
    {
        return $this->date('starts_at')->toImmutable()->utc();
    }

    public function endsAt(): CarbonImmutable
    {
        return $this->date('ends_at')->toImmutable()->utc();
    }
}
