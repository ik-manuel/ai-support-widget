<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'session_id'    => ['required', 'string', 'uuid'],
            'message'       => ['required', 'string', 'max:5000'],
            'visitor_name'  => ['nullable', 'string', 'max:120'],
            'visitor_email' => ['nullable', 'email', 'max:190'],
            'page_url'      => ['nullable', 'url', 'max:500'],
        ];
    }
}
