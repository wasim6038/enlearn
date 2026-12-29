<?php

namespace App\Http\Requests\Listening;

use Illuminate\Foundation\Http\FormRequest;

class SaveProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'last_position_seconds' => ['required', 'integer', 'min:0'],
            'delta_seconds' => ['sometimes', 'integer', 'min:0', 'max:3600'],
            'is_completed' => ['sometimes', 'boolean'],
            'started_new_play' => ['sometimes', 'boolean'],
            'client_updated_at' => ['sometimes', 'date'],
        ];
    }
}
