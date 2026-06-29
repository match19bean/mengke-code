<?php

namespace App\Http\Requests\Auth;

use App\Libraries\APILib;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class VerifySmsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'phone' => 'required|regex:/^09\d{8}$/',
            'code'  => 'required|string|size:6',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            APILib::ErrorReturn(
                source: 'Verify SMS',
                message: APILib::FormatError($validator)
            )
        );
    }
}
