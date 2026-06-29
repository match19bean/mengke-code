<?php

namespace App\Http\Requests\Test;

use App\Enums\RolesEnum;
use App\Libraries\APILib;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class SendSmsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('sanctum');

        return $user !== null
            && ($user->hasRole(RolesEnum::SUPER_ADMIN) || $user->hasRole(RolesEnum::ADMIN));
    }

    public function rules(): array
    {
        return [
            'phone'   => ['required', 'string', 'regex:/^09\d{8}$/'],
            'message' => ['required', 'string', 'max:1000'],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(
            APILib::ErrorReturn(
                source: 'Test SMS',
                message: APILib::FormatError($validator),
                httpCode: 422
            )
        );
    }
}
