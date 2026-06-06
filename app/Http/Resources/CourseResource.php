<?php

namespace App\Http\Resources;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 課程（Course）API 輸出格式。
 *
 * 內嵌 meetings（會議場次清單），各場 meeting_url 的時間／身分判斷
 * 由 CourseMeetingResource 負責。
 *
 * @mixin Course
 */
class CourseResource extends JsonResource
{
    /**
     * 轉換為陣列輸出。
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ulid' => $this->ulid,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'status' => $this->status,
            'language' => $this->language,
            'category' => $this->category,
            'difficulty' => $this->difficulty,
            // 老師資訊僅輸出對外可見的 id 與顯示名稱
            'teacher' => $this->whenLoaded('teacher', fn (): ?array => $this->teacher === null ? null : [
                'id' => $this->teacher->id,
                'display_name' => $this->teacher->display_name,
            ]),
            'max_students' => $this->max_students,
            // 會議清單；未 load 時不輸出，避免觸發額外查詢（N+1）
            'meetings' => CourseMeetingResource::collection($this->whenLoaded('meetings')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
