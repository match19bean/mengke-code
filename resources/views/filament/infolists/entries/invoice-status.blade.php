<div>
    @forelse($getRecord()->orderInvoices as $invoice)
        <div class="grid grid-cols-4 pb-1">
            <div>
                <div class="fi-in-entry-wrp">
                    <div class="grid gap-y-2">
                        <div class="flex items-center gap-x-3 justify-between ">
                            <dt class="fi-in-entry-wrp-label inline-flex items-center gap-x-3">
                        <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                            {{ trans('cruds.orderInvoice.fields.order_number') }}({{ $invoice->taxLabel }})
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
                                                        <div class="text-sm leading-6 text-gray-950 dark:text-white">
                                                            {{ $invoice->order_number }}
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
            <div>
                <div class="fi-in-entry-wrp">
                    <div class="grid gap-y-2">
                        <div class="flex items-center gap-x-3 justify-between ">
                            <dt class="fi-in-entry-wrp-label inline-flex items-center gap-x-3">
                        <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                            {{ trans('cruds.orderInvoice.fields.total_sales_price') }}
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
                                                        <div class="text-sm leading-6 text-gray-950 dark:text-white">
                                                            {{ $invoice->total_sales_price }}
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
            <div>
                <div class="fi-in-entry-wrp">
                    <div class="grid gap-y-2">
                        <div class="flex items-center gap-x-3 justify-between ">
                            <dt class="fi-in-entry-wrp-label inline-flex items-center gap-x-3">
                        <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                            {{ trans('cruds.orderInvoice.fields.number') }}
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
                                                        <div class="text-sm leading-6 text-gray-950 dark:text-white">
                                                            {{ $invoice->number }}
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
            <div>
                <div class="fi-in-entry-wrp">
                    <div class="grid gap-y-2">
                        <div class="flex items-center gap-x-3 justify-between ">
                            <dt class="fi-in-entry-wrp-label inline-flex items-center gap-x-3">
                        <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                            {{ trans('global.status') }}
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
                                                        <div class="text-sm leading-6 text-gray-950 dark:text-white">
                                                            <div class="flex w-max" style="">
                                                                <span @style([
                                                                '--c-50:var(--success-50)' => $invoice->status ===
                                                                \App\Enums\InvoiceStatusEnum::COMPLETE,
                                                                '--c-400:var(--success-400)' => $invoice->status ===
                                                                \App\Enums\InvoiceStatusEnum::COMPLETE,
                                                                '--c-600:var(--success-600)'=> $invoice->status ===
                                                                \App\Enums\InvoiceStatusEnum::COMPLETE,
                                                                '--c-50:var(--warning-50)' => $invoice->status !==
                                                                \App\Enums\InvoiceStatusEnum::COMPLETE,
                                                                '--c-400:var(--warning-400)' => $invoice->status !==
                                                                \App\Enums\InvoiceStatusEnum::COMPLETE,
                                                                '--c-600:var(--warning-600)'=> $invoice->status !==
                                                                \App\Enums\InvoiceStatusEnum::COMPLETE
                                                                ])
                                                                      class="fi-badge flex items-center justify-center gap-x-1
                                                                rounded-md text-xs font-medium ring-1 ring-inset px-2
                                                                min-w-6 py-1 fi-color-custom
                                                                bg-custom-50 text-custom-600 ring-custom-600/10
                                                                dark:bg-custom-400/10 dark:text-custom-400
                                                                dark:ring-custom-400/30 fi-color-success">
                                                                <span class="grid">
                                                                        <span class="truncate">
                                                                            {{ $invoice->status->getLabel() }}
                                                                        </span>
                                                                    </span>
                                                                </span>
                                                            </div>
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
        </div>
    @empty
        <div class="grid grid-cols-4 pb-1">
            <div>
                <div class="fi-in-entry-wrp">
                    <div class="grid gap-y-2">
                        <div class="flex items-center gap-x-3 justify-between ">
                            <dt class="fi-in-entry-wrp-label inline-flex items-center gap-x-3">
                        <span class="text-sm font-medium leading-6 text-gray-950 dark:text-white">
                            {{ trans('global.status') }}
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
                                                        <div class="text-sm leading-6 text-gray-950 dark:text-white">
                                                            <div class="flex w-max" style="">
                                                                <span style="--c-50:var(--warning-50);--c-400:var(--warning-400);--c-600:var(--warning-600);"
                                                                      class="fi-badge flex items-center justify-center gap-x-1
                                                                rounded-md text-xs font-medium ring-1 ring-inset px-2
                                                                min-w-6 py-1 fi-color-custom
                                                                bg-custom-50 text-custom-600 ring-custom-600/10
                                                                dark:bg-custom-400/10 dark:text-custom-400
                                                                dark:ring-custom-400/30 fi-color-success">
                                                                <span class="grid">
                                                                        <span class="truncate">
                                                                            尚未開立
                                                                        </span>
                                                                    </span>
                                                                </span>
                                                            </div>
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
        </div>
    @endforelse
</div>