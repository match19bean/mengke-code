<div>
    @if($getRecord()->invoice_type == \App\Enums\InvoiceTypeEnum::TRIPLICATE)
        @php
            $titleName = __('cruds.order.fields.invoice_code_triplicate_title');
            $codeName = __('cruds.order.fields.invoice_code_triplicate_code');
        @endphp
    @elseif(in_array($getRecord()->invoice_type,
            [\App\Enums\InvoiceTypeEnum::DUPLICATE_MOBILE,
             \App\Enums\InvoiceTypeEnum::DUPLICATE_CERTIFICATION]))
        @php $codeName = __('cruds.order.fields.invoice_code_duplicate') @endphp
    @elseif($getRecord()->invoice_type == \App\Enums\InvoiceTypeEnum::DONATION)
        @php
            $codeName = __('cruds.order.fields.invoice_code_donation');
            $donationUnit = \App\Models\InvoiceDonation::query()->where('code', $getRecord()->invoice_code['code'])->first()?->name;
        @endphp
    @endif
    <div class="grid grid-cols-1 lg:grid-cols-2 fi-fo-component-ctn">
        @if(isset($titleName))
            <div class="col-1">
                <div class="fi-in-entry-wrp">
                    <div class="grid gap-y-2">
                        <div class="flex items-center gap-x-3 justify-between">
                            <dt class="fi-in-entry-wrp-label inline-flex items-center gap-x-3">
                                <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                    {{ $titleName }}
                                </span>
                            </dt>
                        </div>
                        <div class="grid auto-cols-fr gap-y-2">
                            <dd class="">
                                <div class="fi-in-text w-full">
                                    <div class="fi-in-affixes flex">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex ">
                                                <div class="flex max-w-max" style="">
                                                    <div class="fi-in-text-item inline-flex items-center gap-1.5">

                                                        <div class="text-sm leading-6 text-gray-950 dark:text-white "
                                                             style="">
                                                            {{ $getRecord()->invoice_code['title'] }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </dd>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        @if(isset($codeName))
            <div class="col-1">
                <div class="fi-in-entry-wrp">
                    <div class="grid gap-y-2">
                        <div class="flex items-center gap-x-3 justify-between ">
                            <dt class="fi-in-entry-wrp-label inline-flex items-center gap-x-3">
                                <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                                    {{ $codeName }}
                                </span>
                            </dt>
                        </div>
                        <div class="grid auto-cols-fr gap-y-2">
                            <dd class="">
                                <div class="fi-in-text w-full">
                                    <div class="fi-in-affixes flex">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex">
                                                <div class="flex max-w-max">
                                                    <div class="fi-in-text-item inline-flex items-center gap-1.5">
                                                        <div class="text-sm leading-6 text-gray-950 dark:text-white">
                                                            {{ $donationUnit ?? $getRecord()->invoice_code['code'] }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </dd>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>