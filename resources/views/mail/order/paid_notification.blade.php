@component('mail::message')

# 訂單 {{$order->number}}

@component('mail::panel')
@component('mail::table')
| <div style="width:390px; border-bottom: 1px solid #0c0c0d;">商品名稱</div> | <div style="border-bottom: 1px solid #0c0c0d;">數量</div> |
|---|---:|
@foreach($orderDetails as $orderDetail)
| <div style="width:390px">{!! $orderDetail->title !!}</div> | {{ $orderDetail->qty }} |
@endforeach
| <div style="border-top: 1px solid #0c0c0d;">結帳金額:</div> | <div style="border-top: 1px solid #0c0c0d;">NT${{ number_format($order->total_sales_price, 0) }}</div> |
| 付款方式: | {{ $order->payment_type->getLabel() }} |
@endcomponent
@endcomponent

{{ config('app.name') }}
@endcomponent
