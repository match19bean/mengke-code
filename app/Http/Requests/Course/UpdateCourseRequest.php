<?php
namespace App\Http\Requests\Course;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use App\Libraries\APILib;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateCourseRequest extends FormRequest
{
    /**
     * 是否授權此請求
     *
     * 權限（本人 teacher / admin）一律在 Controller 處理，
     * FormRequest 僅負責欄位驗證，故一律回 true。
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 驗證規則
     *
     * 更新採部分更新（PATCH 語意）：多數欄位改為 sometimes，
     * 僅在請求帶有該欄位時才驗證；title 帶入時仍不可為空。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // 授課老師，帶入時必須存在於 user_teacher 表
            'user_teacher_id'         => 'sometimes|required|exists:user_teacher,id',

            // 課程名稱：帶入時必填且不可為空
            'title'                   => 'sometimes|required|string|max:255',

            // 以下為選填基本資料
            'subtitle'                => 'sometimes|nullable|string|max:255',
            'cover_image'             => 'sometimes|nullable|string|max:255',
            'language'                => 'sometimes|nullable|string|max:50',
            'category'                => 'sometimes|nullable|string|max:100',
            'difficulty'              => 'sometimes|nullable|string|max:50',

            // 陣列型欄位
            'primary_tags'            => 'sometimes|nullable|array',
            'schedule_days'           => 'sometimes|nullable|array',
            'schedule_text'           => 'sometimes|nullable|string',
            'outline'                 => 'sometimes|nullable|array',

            // 人數與報名規則
            'max_students'            => 'sometimes|nullable|integer',
            'is_limited_time'         => 'sometimes|nullable|boolean',
            // 限時報名啟用（is_limited_time=true）時，截止時間必填
            'limited_until'           => 'sometimes|nullable|date|required_if:is_limited_time,true',
            'allow_repeat_enrollment' => 'sometimes|nullable|boolean',
            'repeat_enrollment_limit' => 'sometimes|nullable|integer',
            'requires_homework_review' => 'sometimes|nullable|boolean',

            // 課程內容
            'goal'                    => 'sometimes|nullable|string',

            // 課程狀態
            'status'                  => 'sometimes|nullable|in:draft,published,archived',
        ];
    }

    /**
     * 驗證失敗回傳
     *
     * 沿用專案慣例，將驗證錯誤格式化後以 APILib::ErrorReturn 統一回應。
     *
     * @throws HttpResponseException
     */
    protected function failedValidation(Validator $validator): void
    {
        $source = 'Update Course';
        $error  = APILib::FormatError($validator);

        throw new HttpResponseException(
            APILib::ErrorReturn(
                source: $source,
                message: $error
            )
        );
    }
}
