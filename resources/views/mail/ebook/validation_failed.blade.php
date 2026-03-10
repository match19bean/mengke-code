<x-mail::message>
# EPUB 檢核未通過通知

商品建立者您好，以下商品的 EPUB 檢核結果為「不通過」。

<x-mail::panel>
商品 ID：{{ $productId }}  
商品標題：{{ $productTitle }}  
建立者：{{ $creatorName }}{{ $creatorEmail ? '（'.$creatorEmail.'）' : '' }}  
觸發來源：{{ $trigger }}  
最終結果：{{ data_get($snapshot, 'finalVerifiedOutcome', '不通過') }}
</x-mail::panel>

## 檢核結果

- TOC：{{ data_get($snapshot, 'tocOutcome', '不通過') }}
- Spine：{{ data_get($snapshot, 'spineOutcome', '不通過') }}
- Metadata：{{ data_get($snapshot, 'metadataOutcome', '不通過') }}
- Manifest：{{ data_get($snapshot, 'manifestOutcome', '不通過') }}
- Writing Mode：{{ data_get($snapshot, 'writingMode', '無法判斷') }}

@if($validationMessage)
## 失敗摘要

{{ $validationMessage }}
@endif

<x-mail::button :url="$productUrl">
前往商品後台
</x-mail::button>

{{ config('app.name') }} 系統通知
</x-mail::message>
