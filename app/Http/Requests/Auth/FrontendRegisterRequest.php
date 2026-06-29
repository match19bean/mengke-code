<?php

namespace App\Http\Requests\Auth;

use App\Libraries\APILib;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class FrontendRegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'                  => 'required|string|max:255',
            'email'                 => 'required|email|unique:users,email',
            'phone'                 => 'required|regex:/^09\d{8}$/|unique:users,phone',
            'password'              => 'required|string|min:8|confirmed',
            'password_confirmation' => 'required|string|min:8',
        ];
    }

    /**
     * 自定義錯誤訊息
     */
    public function messages(): array
    {
        return [
            'name.required'                  => 'Name is required.',
            'email.required'                 => 'Email is required.',
            'phone.required'                 => 'Phone is required.',
            'phone.regex'                    => 'Phone must be a valid Taiwan mobile number (09XXXXXXXX).',
            'phone.unique'                   => 'Phone already registered.',
            'email.email'                    => 'Email is invalid.',
            'email.required_without'         => 'Email address is required.',
            'password.required_without'      => 'Password is required.',
            'password.min'                   => 'Password must be at least 8 characters.',
            'password_confirmation.required' => 'Confirm Password is required.',
            'password.confirmed'             => 'Password does not match.',
        ];
    }

    /**
     * 驗證失敗回傳
     * @throws HttpResponseException
     */
    protected function failedValidation(Validator $validator)
    {
        $source = 'Frontend Normal Registration';
        $error = APILib::FormatError($validator);

        throw new HttpResponseException(
            APILib::ErrorReturn(
                source: $source,
                message: $error
            )
        );
    }
}
