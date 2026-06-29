<?php

namespace App\Http\Requests\Auth;

use App\Enums\VerificationTypeEnum;
use App\Libraries\APILib;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class ResendCodeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type'       => ['required', Rule::in(VerificationTypeEnum::values())],
            'identifier' => [
                'required',
                'string',
                Rule::when($this->input('type') === VerificationTypeEnum::Sms->value, ['regex:/^09\d{8}$/']),
                Rule::when($this->input('type') === VerificationTypeEnum::Email->value, ['email']),
            ],
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            APILib::ErrorReturn(
                source: 'Resend Code',
                message: APILib::FormatError($validator)
            )
        );
    }
}
