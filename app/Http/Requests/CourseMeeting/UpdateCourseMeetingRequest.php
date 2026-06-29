<?php

namespace App\Http\Requests\CourseMeeting;

use App\Libraries\APILib;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * 更新課程會議（CourseMeeting）的驗證請求。
 *
 * 採部分更新（partial update）：欄位皆為 sometimes，僅驗證實際傳入的欄位。
 * course_id 由路由參數 {course} 帶入，不接受 body 傳入。
 */
class UpdateCourseMeetingRequest extends FormRequest
{
    /**
     * 授權檢查交由 Controller / Service 層處理（本人老師或 admin），此處一律放行。
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 驗證規則。
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            // 僅在有傳入時驗證，未傳則維持原值
            'title'    => 'sometimes|nullable|string|max:255',
            'start_at' => 'sometimes|date',
            // 有傳入時結束時間必須晚於開始時間
            'end_at'   => 'sometimes|date|after:start_at',
            'status'   => 'sometimes|in:scheduled,started,ended,cancelled',
        ];
    }

    /**
     * 驗證失敗時回傳統一格式的錯誤回應。
     *
     * @throws HttpResponseException
     */
    protected function failedValidation(Validator $validator): void
    {
        $source = 'Update Course Meeting';
        $error = APILib::FormatError($validator);

        throw new HttpResponseException(
            APILib::ErrorReturn(
                source: $source,
                message: $error
            )
        );
    }
}
