@php
    $record = $getRecord();
@endphp
<div class="text-sm">
    @switch($record->type)
        @case(App\Enums\Coupon\CouponAllTypeEnum::MEMBER)
            <div>
                金額：{{ $record->amount}}
            </div>
            <div>
                會員：{{ $record->loadMissing('user')->user?->name}}
            </div>
            <div>
                Email：{{ $record->loadMissing('user')->user?->email}}
            </div>
            @break
        @case(\App\Enums\Coupon\CouponAllTypeEnum::SCHEDULE_REGISTER)
        @case(\App\Enums\Coupon\CouponAllTypeEnum::SCHEDULE_BIRTHDAY)
        @case(\App\Enums\Coupon\CouponAllTypeEnum::SCHEDULE_LINE_BINDING)
        @case(\App\Enums\Coupon\CouponAllTypeEnum::SCHEDULE_LINE_KEYWORD)
            <div>
                金額：{{ $record->amount}}
            </div>
            @break
        @case(\App\Enums\Coupon\CouponAllTypeEnum::PROMOTION)
            <div>
                {{ __('cruds.coupon.fields.code')  }}：<br>{{ $record->code}}
            </div>
            <div>
                {{ __('cruds.coupon.fields.limit_qty')  }}：<br>{{ $record->limit_qty ?? '未設定'}}
            </div>
            @if($record->limit_qty)
                <div>
                    {{ __('cruds.coupon.fields.left_qty')  }}：<br>{{ $record->left_qty ?? '未設定'}}
                </div>
            @endif
            @break
    @endswitch
</div>