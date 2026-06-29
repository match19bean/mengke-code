<?php
namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use App\Libraries\APILib;
use Illuminate\Http\Exceptions\HttpResponseException;

class FrontendLoginRequest extends FormRequest
{
    public function rules(): array
    {
        // 登入方式二選一
        return [
            // 帳密登入
            'email'            => 'required_without:provider|email|nullable',
            'password'         => 'required_without:provider|string|nullable',

            // 第三方登入
            'provider'         => 'required_without:email|string|in:google,line,facebook,apple|nullable',
            'provider_user_id' => 'required_with:provider|string|nullable',
        ];
    }

    /**
     * 自定義錯誤訊息
     */
    public function messages(): array
    {
        return [
            'email.required_without' => 'Email address is required.',
            'password.required_without' => 'Password is required.',
            'provider.required_without' => 'Provider is required.',
            'provider.required_with' => 'Provider is required.',
            'provider_user_id.required_with' => 'Provider user ID is required.',
        ];
    }

    /**
     * 驗證失敗回傳
     * @throws HttpResponseException
     */
    protected function failedValidation(Validator $validator)
    {
        $source = 'Frontend Login';
        $error  = APILib::FormatError($validator);

        throw new HttpResponseException(
            APILib::ErrorReturn(
                source: $source,
                message: $error
            )
        );
    }
}
