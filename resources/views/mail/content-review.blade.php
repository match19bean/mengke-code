@component('mail::message')
# 📋 有新{{ $type }}等待審核

您好管理者，

有一筆 「{{ $type }}」 已由使用者提交，請您前往審核。

# {{ $type }}標題： {{ $title }}

# {{ $type }}摘要： {{ $overview }}

# 提交者： {{ $submitterName }} - {{ $submitterRole }}

@isset($submitterEmail)# Email： {{ $submitterEmail }}@endisset

# 提交時間： {{ $submittedAt->format('Y-m-d H:i') }}

@component('mail::button', ['url' => $reviewUrl])

前往審核

@endcomponent

感謝您協助審核與用心把關，持續優化平台內容，共同打造優質平台。

{{ config('app.name') }}

@endcomponent
