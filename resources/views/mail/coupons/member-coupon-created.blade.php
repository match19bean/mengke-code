<x-mail::message>
# {{ __('cruds.coupon.title') . '：' . $coupon->title }}

## 馬上來逛 [https://www.cptw.com.tw](https://www.cptw.com.tw)

## {{ __('cruds.coupon.fields.amount') . '：' . (($coupon->amount > 1) ? ('折 $' . number_format($coupon->amount, 0)) : (rtrim($coupon->amount*100,0) . '折'))}}

## {{ __('cruds.coupon.fields.trigger_amount') . '：' . (($coupon->trigger_amount) ? ('低消' . $coupon->trigger_amount) : '無限制')}}

## {{ __('cruds.coupon.fields.start_date') . '：' . $coupon->start_date?->format('Y-m-d H:i') }}

## {{ __('cruds.coupon.fields.end_date') . '：' . ($coupon->end_date ? $coupon->end_date->format('Y-m-d H:i') : '無限制') }}

{{ config('app.name') }}
</x-mail::message>
