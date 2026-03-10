@component('mail::message')

# 訂單 {{$orderNoWithTax}} 發票已開立 {{$invoiceNumber}}。

{{ config('app.name') }}

@endcomponent
