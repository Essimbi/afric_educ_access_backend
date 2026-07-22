<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyBadgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required_without:badge_uid', 'nullable', 'string'],
            'badge_uid' => ['required_without:token', 'nullable', 'string'],
        ];
    }
}
