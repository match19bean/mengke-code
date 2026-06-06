<?php
namespace App\Http\Requests\Course;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use App\Libraries\APILib;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreCourseRequest extends FormRequest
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
     * 對應 spec「StoreCourseRequest」欄位表；
     * 建立課程時必填欄位為 user_teacher_id 與 title，其餘皆為 nullable。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // 授課老師，必須存在於 user_teacher 表
            'user_teacher_id'         => 'required|exists:user_teacher,id',

            // 課程名稱必填
            'title'                   => 'required|string|max:255',

            // 以下為選填基本資料
            'subtitle'                => 'nullable|string|max:255',
            'cover_image'             => 'nullable|string|max:255',
            'language'                => 'nullable|string|max:50',
            'category'                => 'nullable|string|max:100',
            'difficulty'              => 'nullable|string|max:50',

            // 陣列型欄位
            'primary_tags'            => 'nullable|array',
            'schedule_days'           => 'nullable|array',
            'schedule_text'           => 'nullable|string',
            'outline'                 => 'nullable|array',

            // 人數與報名規則
            'max_students'            => 'nullable|integer',
            'is_limited_time'         => 'nullable|boolean',
            // 限時報名啟用（is_limited_time=true）時，截止時間必填
            'limited_until'           => 'nullable|date|required_if:is_limited_time,true',
            'allow_repeat_enrollment' => 'nullable|boolean',
            'repeat_enrollment_limit' => 'nullable|integer',
            'requires_homework_review' => 'nullable|boolean',

            // 課程內容
            'goal'                    => 'nullable|string',

            // 課程狀態，未帶時由 Service 預設 draft
            'status'                  => 'nullable|in:draft,published,archived',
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
        $source = 'Store Course';
        $error  = APILib::FormatError($validator);

        throw new HttpResponseException(
            APILib::ErrorReturn(
                source: $source,
                message: $error
            )
        );
    }
}
