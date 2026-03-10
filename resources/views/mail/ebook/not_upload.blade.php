@component('mail::message')

@component('mail::panel')

# 電子書：{{$productTitle}}：EPUB檔案未成功上傳，商品狀態自動調整為：{{ \App\Enums\ActiveEnum::FALSE->getLabel() }}。


請確認電子書檔名為{{ trans('cruds.product.fields.number') }}，重新上傳後再調整商品狀態為：{{ \App\Enums\ActiveEnum::TRUE->getLabel() }}。

@endcomponent

{{ config('app.name') }}

@endcomponent
