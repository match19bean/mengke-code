@php
    $record = $getRecord()->loadMissing('orderInvoices');
    $InvoiceTypeLabel = match($record->invoice_type) {
        \App\Enums\InvoiceTypeEnum::DUPLICATE_MEMBER,
        \App\Enums\InvoiceTypeEnum::DUPLICATE_MOBILE,
        \App\Enums\InvoiceTypeEnum::DUPLICATE_CERTIFICATION => \App\Enums\InvoiceTypeEnum::DUPLICATE->getLabel(),
        \App\Enums\InvoiceTypeEnum::DONATION => \App\Enums\InvoiceTypeEnum::DONATION->getLabel(),
        \App\Enums\InvoiceTypeEnum::TRIPLICATE => \App\Enums\InvoiceTypeEnum::TRIPLICATE->getLabel()
    }
@endphp
<div class="grid grid-rows-2 text-sm leading-6 text-gray-950 dark:text-white ">
    <div class="col-span-2">
        {{ $InvoiceTypeLabel }}
    </div>
    @forelse($record->orderInvoices as $invoice)
        <div class="col-span-2">
            {{ $invoice->order_number }}
        </div>
        <div class="fi-ta-text-item inline-flex items-center gap-1.5">
            <span style="--c-50:var(--success-50);--c-400:var(--success-400);--c-600:var(--success-600);"
                  class="fi-badge flex items-center justify-center gap-x-1 rounded-md text-xs
                                   font-medium ring-1 ring-inset px-2 min-w-6 py-1 fi-color-custom
                                   bg-custom-50 text-custom-600 ring-custom-600/10 dark:bg-custom-400/10
                                   dark:text-custom-400 dark:ring-custom-400/30 fi-color-success">
                                <span class="grid">
                                    <span class="truncate">
                                        {{ $invoice->status->getLabel() }}
                                    </span>
                                </span>
            </span>
            {{ $invoice->number }}
        </div>
    @empty
        @if($record->status === \App\Enums\OrderStatusEnum::COMPLETE)
            <div class="fi-ta-text-item inline-flex items-center gap-1.5">
            <span style="--c-50:var(--warning-50);--c-400:var(--warning-400);--c-600:var(--warning-600);"
                  class="fi-badge flex items-center justify-center gap-x-1 rounded-md text-xs
                                   font-medium ring-1 ring-inset px-2 min-w-6 py-1 fi-color-custom
                                   bg-custom-50 text-custom-600 ring-custom-600/10 dark:bg-custom-400/10
                                   dark:text-custom-400 dark:ring-custom-400/30 fi-color-success">
                                <span class="grid">
                                    <span class="truncate">
                                        待開立
                                    </span>
                                </span>
            </span>
            </div>
        @endif
    @endforelse
</div>

