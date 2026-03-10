@component('mail::message')
# 📢 {{ $type }}審核結果通知

您好，您提交的{{ $type }}已完成審核。

{{-- 根據審核結果顯示不同提示 --}}
@if($approved)
✅ 恭喜您，此{{ $type }}已通過審核！系統會依照上架日期在平台上發布，感謝您的用心。
@else
❌ 很抱歉，此{{ $type }}未通過內容審核，請重新調整後再次提交審核。
@endif

# {{ $type }}標題： {{ $title }}

# 審核者： {{ $reviewer }}

# 審核時間： {{ $reviewedAt->format('Y-m-d H:i') }}

{{--    @isset($comment)--}}
{{--        - **審核意見：**--}}
{{--        > {{ $comment }}--}}
{{--    @endisset--}}

@component('mail::button', ['url' => $reviewUrl])

查看內容

@endcomponent

感謝您用心創作，讓{{ config('app.name') }}更豐富精彩！期待您帶來更多優質內容，一起打造更棒的平台環境。

{{ config('app.name') }} 內容管理團隊敬上

@endcomponent
