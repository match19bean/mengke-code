<?php

namespace App\Http\Requests\CourseMeeting;

use App\Libraries\APILib;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * 建立課程會議（CourseMeeting）的驗證請求。
 *
 * course_id 由路由參數 {course} 帶入，不接受 body 傳入。
 */
class StoreCourseMeetingRequest extends FormRequest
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
            // 會議標題可省略，省略時於 Service 沿用課程名稱
            'title'    => 'nullable|string|max:255',
            // 上課開始時間為必填
            'start_at' => 'required|date',
            // 結束時間必須晚於開始時間，避免時長為負或零
            'end_at'   => 'required|date|after:start_at',
            // 狀態限定列舉值，省略時於 Model 預設 scheduled
            'status'   => 'nullable|in:scheduled,started,ended,cancelled',
        ];
    }

    /**
     * 驗證失敗時回傳統一格式的錯誤回應。
     *
     * @throws HttpResponseException
     */
    protected function failedValidation(Validator $validator): void
    {
        $source = 'Store Course Meeting';
        $error = APILib::FormatError($validator);

        throw new HttpResponseException(
            APILib::ErrorReturn(
                source: $source,
                message: $error
            )
        );
    }
}
