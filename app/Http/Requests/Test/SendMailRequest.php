<?php

namespace App\Http\Requests\Test;

use App\Enums\RolesEnum;
use App\Libraries\APILib;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class SendMailRequest extends FormRequest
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
            'email'   => ['required', 'email'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string'],
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(
            APILib::ErrorReturn(
                source: 'Test Mail',
                message: APILib::FormatError($validator),
                httpCode: 422
            )
        );
    }
}
