<?php

namespace App\Http\Requests\Auth;

use App\Libraries\APILib;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class FrontendSocialRegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name'             => 'required|string|max:255',
            'email'            => 'required|string|email|max:255',
            'provider'         => 'required|string|in:google,line,facebook',
            'provider_user_id' => 'required_with:provider|string|nullable',
            'access_token'     => 'nullable|string',
            'refresh_token'    => 'nullable|string',
        ];
    }

    /**
     * 自定義錯誤訊息
     */
    public function messages(): array
    {
        return [
            'name.required'         => 'Name is required.',
            'email.required'        => 'Email is required.',
            'provider.required'     => 'Provider is required.',
            'provider.string'       => 'Provider must be string.',
            'provider.in'           => 'Provider is not valid.',
            'provider_user_id.required_with'    => 'Provider user ID is required.',
            'provider_id.string'                => 'Provider id must be string.',
            'access_token.string'               => 'Access token must be string.',
            'refresh_token.string'              => 'Refresh token must be string.',
        ];
    }

    /**
     * 驗證失敗回傳
     * @throws HttpResponseException
     */
    protected function failedValidation(Validator $validator)
    {
        $source = 'Frontend Normal Registration';
        $error  = APILib::FormatError($validator);

        throw new HttpResponseException(
            APILib::ErrorReturn(
                source: $source,
                message: $error
            )
        );
    }
}
