<?php

namespace App\Http\Requests\Auth;

use App\Libraries\APILib;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class VerifyEmailRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => 'required|email',
            'code'  => 'required|string|size:6',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            APILib::ErrorReturn(
                source: 'Verify Email',
                message: APILib::FormatError($validator)
            )
        );
    }
}
