<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $rules = [
            'court_id' => ['bail', 'required', 'integer', 'min:1'],
            'date' => ['bail', 'required', 'date_format:Y-m-d'],
            'start_time' => ['bail', 'required', 'date_format:H:i', 'ends_with::00'],
            'duration' => ['bail', 'required', 'integer', 'between:1,24'],
        ];

        $rules['customer_id'] = $this->user()?->role === 'admin'
            ? ['bail', 'required', 'integer', Rule::exists('users', 'id')->where('role', 'customer')]
            : ['prohibited'];

        return $rules;
    }
}
