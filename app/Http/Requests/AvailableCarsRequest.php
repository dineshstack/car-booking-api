<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasBookingDates;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AvailableCarsRequest extends FormRequest
{
    use HasBookingDates;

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
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'per_page' => ['sometimes', 'integer', 'between:1,50'],
        ];
    }
}
