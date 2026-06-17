<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AskQuestionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }
}
