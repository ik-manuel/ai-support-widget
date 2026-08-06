<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWidgetCredentialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $providers = array_keys(config('ai.models', []));

        return [
            'provider' => ['required', Rule::in($providers)],
            'api_key'  => ['required', 'string', 'min:10', 'max:500'],
        ];
    }
}
