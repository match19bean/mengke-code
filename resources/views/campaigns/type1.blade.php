@php
    $campaignId = (string) ($campaignId ?? '');
    $campaignTitle = (string) ($campaignTitle ?? 'Campaign');
    $bannerUrl = (string) ($bannerUrl ?? '#');
    $bannerImageUrl = (string) ($bannerImageUrl ?? '');
    $hasBanner = (bool) ($hasBanner ?? ($bannerImageUrl !== ''));
    $primaryTitle = (string) ($primaryTitle ?? '');
    $primaryIntro = (string) ($primaryIntro ?? '');
    $secondaryTitle = (string) ($secondaryTitle ?? '');
    $secondaryIntro = (string) ($secondaryIntro ?? '');
    $additionalTitle = (string) ($additionalTitle ?? '');
    $additionalIntro = (string) ($additionalIntro ?? '');
    $primaryItems = is_array($primaryItems ?? null) ? $primaryItems : [];
    $secondaryItems = is_array($secondaryItems ?? null) ? $secondaryItems : [];
    $additionalItems = is_array($additionalItems ?? null) ? $additionalItems : [];
    $hasPrimaryItems = $primaryItems !== [];
    $hasSecondaryItems = $secondaryItems !== [];
    $hasAdditionalItems = $additionalItems !== [];
    $trackingConfig = is_array($trackingConfig ?? null) ? $trackingConfig : [];
    $ctaConfig = is_array($ctaConfig ?? null) ? $ctaConfig : [];
@endphp

<!DOCTYPE html>
<html lang="zh-Hant">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $campaignTitle }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags((string) ($primaryIntro ?? '')), 150) }}">
    <link href="/css/campaigns/site-header.css" rel="stylesheet" type="text/css">
    <link href="/css/campaigns/type1.css" rel="stylesheet" type="text/css">
    @vite('resources/js/campaign-kit-runtime.js')
    <script>
        window.__CAMPAIGN_KIT__ = {
            tracking: @json($trackingConfig ?? []),
            cta: @json($ctaConfig ?? []),
        };
    </script>
</head>
<body>
@php
    $renderButtonText = static function (string $status): string {
        return match ($status) {
            'already_bought' => '已購買',
            'in_cart' => '已在購物車',
            default => '加入購物車',
        };
    };
@endphp

<x-campaign.site-header />

<div class="campaign-preview-root campaign-type1">
    <div class="campaign-type1__inner">
        @if ($hasBanner)
            <div class="campaign-type1__banner shadow-sm">
                <a
                    href="{{ $bannerUrl !== '' ? $bannerUrl : '#' }}"
                    class="js-select-promotion"
                    data-promotion-id="{{ $campaignId }}"
                    data-promotion-name="{{ $campaignTitle }}"
                >
                    <img src="{{ $bannerImageUrl }}" alt="{{ $campaignTitle }}">
                </a>
            </div>
        @endif

        @if ($hasPrimaryItems)
            <section class="campaign-type1__section shadow-sm">
                <header class="campaign-type1__section-head">
                    <h3 class="campaign-type1__title">{{ $primaryTitle }}</h3>
                </header>

                @if (! blank($primaryIntro))
                    <div class="campaign-type1__intro">{!! $primaryIntro !!}</div>
                @endif

                <ul class="campaign-type1__primary-list">
                    @foreach ($primaryItems as $item)
                        @php
                            $status = (string) ($item['cart_status'] ?? 'available');
                            $itemId = (string) ($item['id'] ?? '');
                            $itemProdNo = (string) ($item['prod_no'] ?? $itemId);
                            $itemTitle = (string) ($item['title'] ?? '');
                            $itemPrice = (int) ($item['sales_price'] ?? $item['price'] ?? 0);
                            $itemListPrice = (int) ($item['list_price'] ?? $itemPrice);
                        @endphp
                        <li class="campaign-type1__card campaign-type1__card--primary">
                            <a
                                class="campaign-type1__image-link js-select-item"
                                href="{{ (string) ($item['product_url'] ?? '#') }}"
                                data-item-id="{{ $itemProdNo }}"
                                data-item-name="{{ $itemTitle }}"
                                data-item-index="{{ (int) ($item['item_index'] ?? $loop->iteration) }}"
                                data-item-list-id="{{ (string) ($item['item_list_id'] ?? 'campaign-primary') }}"
                                data-item-list-name="{{ (string) ($item['item_list_name'] ?? '活動主打') }}"
                                data-item-price="{{ $itemPrice }}"
                                data-item-category="{{ (string) ($item['item_category'] ?? '') }}"
                            >
                                <img
                                    class="campaign-thumb"
                                    src="{{ (string) ($item['image_url'] ?? '/img/default_book_thumbnail.png') }}"
                                    alt="{{ $itemTitle }}"
                                    title="{{ $itemTitle }}"
                                    width="167"
                                    height="230"
                                >
                            </a>
                            <div class="campaign-type1__content">
                                <h4 class="campaign-title">
                                    <a
                                        class="js-select-item"
                                        href="{{ (string) ($item['product_url'] ?? '#') }}"
                                        data-item-id="{{ $itemProdNo }}"
                                        data-item-name="{{ $itemTitle }}"
                                        data-item-index="{{ (int) ($item['item_index'] ?? $loop->iteration) }}"
                                        data-item-list-id="{{ (string) ($item['item_list_id'] ?? 'campaign-primary') }}"
                                        data-item-list-name="{{ (string) ($item['item_list_name'] ?? '活動主打') }}"
                                        data-item-price="{{ $itemPrice }}"
                                        data-item-category="{{ (string) ($item['item_category'] ?? '') }}"
                                    >
                                        {{ $itemTitle }}
                                    </a>
                                </h4>
                                <ul class="list_details campaign-type1__summary">
                                    <li class="campaign-author">{{ (string) ($item['author'] ?? '') }}</li>
                                    @if ($itemListPrice > $itemPrice)
                                        <li>原價 <s>{{ number_format($itemListPrice) }}</s></li>
                                    @endif
                                    <li class="color_price">NTD {{ number_format($itemPrice) }}</li>
                                </ul>
                                <p class="campaign-type1__description line_clamp row_3">{{ (string) ($item['summary'] ?? '') }}</p>
                                <div class="campaign-type1__button-wrap">
                                    @if ($status === 'available')
                                        <form method="POST" action="{{ route('campaign.cart.add') }}" class="campaign-add-to-cart-form">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $itemId }}">
                                            <input type="hidden" name="quantity" value="1">
                                            <button
                                                type="submit"
                                                class="btn btn_cart js-add-to-cart"
                                                data-id="{{ $itemId }}"
                                                data-prod-no="{{ $itemProdNo }}"
                                                data-title="{{ $itemTitle }}"
                                                data-price="{{ $itemPrice }}"
                                                data-category="{{ (string) ($item['item_category'] ?? '') }}"
                                                data-status="available"
                                                data-item-index="{{ (int) ($item['item_index'] ?? $loop->iteration) }}"
                                                data-item-list-id="{{ (string) ($item['item_list_id'] ?? 'campaign-primary') }}"
                                                data-item-list-name="{{ (string) ($item['item_list_name'] ?? '活動主打') }}"
                                            >
                                                {{ $renderButtonText($status) }}
                                            </button>
                                        </form>
                                    @else
                                        <button type="button" class="btn btn_cart" disabled>{{ $renderButtonText($status) }}</button>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($hasSecondaryItems)
            <section class="campaign-type1__section shadow-sm">
                <header class="campaign-type1__section-head">
                    <h3 class="campaign-type1__title">{{ $secondaryTitle }}</h3>
                </header>

                @if (! blank($secondaryIntro))
                    <div class="campaign-type1__intro">{!! $secondaryIntro !!}</div>
                @endif

                <div class="campaign-type1__secondary-grid">
                    @foreach ($secondaryItems as $item)
                        @php
                            $status = (string) ($item['cart_status'] ?? 'available');
                            $itemId = (string) ($item['id'] ?? '');
                            $itemProdNo = (string) ($item['prod_no'] ?? $itemId);
                            $itemTitle = (string) ($item['title'] ?? '');
                            $itemPrice = (int) ($item['sales_price'] ?? $item['price'] ?? 0);
                            $itemListPrice = (int) ($item['list_price'] ?? $itemPrice);
                        @endphp
                        <article class="campaign-type1__card campaign-type1__card--secondary">
                            <a
                                class="campaign-type1__image-link js-select-item"
                                href="{{ (string) ($item['product_url'] ?? '#') }}"
                                data-item-id="{{ $itemProdNo }}"
                                data-item-name="{{ $itemTitle }}"
                                data-item-index="{{ (int) ($item['item_index'] ?? $loop->iteration) }}"
                                data-item-list-id="{{ (string) ($item['item_list_id'] ?? 'campaign-secondary') }}"
                                data-item-list-name="{{ (string) ($item['item_list_name'] ?? '活動次推') }}"
                                data-item-price="{{ $itemPrice }}"
                                data-item-category="{{ (string) ($item['item_category'] ?? '') }}"
                            >
                                <img
                                    class="campaign-thumb"
                                    src="{{ (string) ($item['image_url'] ?? '/img/default_book_thumbnail.png') }}"
                                    alt="{{ $itemTitle }}"
                                    title="{{ $itemTitle }}"
                                    width="167"
                                    height="230"
                                >
                            </a>
                            <div class="campaign-type1__content">
                                <h4 class="campaign-title">
                                    <a
                                        class="js-select-item"
                                        href="{{ (string) ($item['product_url'] ?? '#') }}"
                                        data-item-id="{{ $itemProdNo }}"
                                        data-item-name="{{ $itemTitle }}"
                                        data-item-index="{{ (int) ($item['item_index'] ?? $loop->iteration) }}"
                                        data-item-list-id="{{ (string) ($item['item_list_id'] ?? 'campaign-secondary') }}"
                                        data-item-list-name="{{ (string) ($item['item_list_name'] ?? '活動次推') }}"
                                        data-item-price="{{ $itemPrice }}"
                                        data-item-category="{{ (string) ($item['item_category'] ?? '') }}"
                                    >
                                        {{ $itemTitle }}
                                    </a>
                                </h4>
                                <ul class="list_details campaign-type1__summary">
                                    <li class="campaign-author">{{ (string) ($item['author'] ?? '') }}</li>
                                    @if ($itemListPrice > $itemPrice)
                                        <li>原價 <s>{{ number_format($itemListPrice) }}</s></li>
                                    @endif
                                    <li class="color_price">NTD {{ number_format($itemPrice) }}</li>
                                </ul>
                                <div class="campaign-type1__button-wrap">
                                    @if ($status === 'available')
                                        <form method="POST" action="{{ route('campaign.cart.add') }}" class="campaign-add-to-cart-form">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $itemId }}">
                                            <input type="hidden" name="quantity" value="1">
                                            <button
                                                type="submit"
                                                class="btn btn_cart js-add-to-cart"
                                                data-id="{{ $itemId }}"
                                                data-prod-no="{{ $itemProdNo }}"
                                                data-title="{{ $itemTitle }}"
                                                data-price="{{ $itemPrice }}"
                                                data-category="{{ (string) ($item['item_category'] ?? '') }}"
                                                data-status="available"
                                                data-item-index="{{ (int) ($item['item_index'] ?? $loop->iteration) }}"
                                                data-item-list-id="{{ (string) ($item['item_list_id'] ?? 'campaign-secondary') }}"
                                                data-item-list-name="{{ (string) ($item['item_list_name'] ?? '活動次推') }}"
                                            >
                                                {{ $renderButtonText($status) }}
                                            </button>
                                        </form>
                                    @else
                                        <button type="button" class="btn btn_cart" disabled>{{ $renderButtonText($status) }}</button>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($hasAdditionalItems)
            <section class="campaign-type1__section shadow-sm">
                <header class="campaign-type1__section-head">
                    <h3 class="campaign-type1__title">{{ $additionalTitle }}</h3>
                </header>

                @if (! blank($additionalIntro))
                    <div class="campaign-type1__intro">{!! $additionalIntro !!}</div>
                @endif

                <div class="campaign-type1__additional-grid">
                    @foreach ($additionalItems as $item)
                        @php
                            $status = (string) ($item['cart_status'] ?? 'available');
                            $itemId = (string) ($item['id'] ?? '');
                            $itemProdNo = (string) ($item['prod_no'] ?? $itemId);
                            $itemTitle = (string) ($item['title'] ?? '');
                            $itemPrice = (int) ($item['sales_price'] ?? $item['price'] ?? 0);
                            $itemListPrice = (int) ($item['list_price'] ?? $itemPrice);
                        @endphp
                        <article class="campaign-type1__card campaign-type1__card--additional">
                            <a
                                class="campaign-type1__image-link js-select-item"
                                href="{{ (string) ($item['product_url'] ?? '#') }}"
                                data-item-id="{{ $itemProdNo }}"
                                data-item-name="{{ $itemTitle }}"
                                data-item-index="{{ (int) ($item['item_index'] ?? $loop->iteration) }}"
                                data-item-list-id="{{ (string) ($item['item_list_id'] ?? 'campaign-additional') }}"
                                data-item-list-name="{{ (string) ($item['item_list_name'] ?? '活動加購') }}"
                                data-item-price="{{ $itemPrice }}"
                                data-item-category="{{ (string) ($item['item_category'] ?? '') }}"
                            >
                                <img
                                    class="campaign-thumb campaign-thumb--small"
                                    src="{{ (string) ($item['image_url'] ?? '/img/default_book_thumbnail.png') }}"
                                    alt="{{ $itemTitle }}"
                                    title="{{ $itemTitle }}"
                                    width="167"
                                    height="230"
                                >
                            </a>
                            <div class="campaign-type1__content">
                                <h4 class="campaign-title">
                                    <a
                                        class="js-select-item"
                                        href="{{ (string) ($item['product_url'] ?? '#') }}"
                                        data-item-id="{{ $itemProdNo }}"
                                        data-item-name="{{ $itemTitle }}"
                                        data-item-index="{{ (int) ($item['item_index'] ?? $loop->iteration) }}"
                                        data-item-list-id="{{ (string) ($item['item_list_id'] ?? 'campaign-additional') }}"
                                        data-item-list-name="{{ (string) ($item['item_list_name'] ?? '活動加購') }}"
                                        data-item-price="{{ $itemPrice }}"
                                        data-item-category="{{ (string) ($item['item_category'] ?? '') }}"
                                    >
                                        {{ $itemTitle }}
                                    </a>
                                </h4>
                                <ul class="list_details campaign-type1__summary">
                                    <li class="campaign-author">{{ (string) ($item['author'] ?? '') }}</li>
                                    @if ($itemListPrice > $itemPrice)
                                        <li>原價 <s>{{ number_format($itemListPrice) }}</s></li>
                                    @endif
                                    <li class="color_price">NTD {{ number_format($itemPrice) }}</li>
                                </ul>
                                <div class="campaign-type1__button-wrap">
                                    @if ($status === 'available')
                                        <form method="POST" action="{{ route('campaign.cart.add') }}" class="campaign-add-to-cart-form">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $itemId }}">
                                            <input type="hidden" name="quantity" value="1">
                                            <button
                                                type="submit"
                                                class="btn btn_cart js-add-to-cart"
                                                data-id="{{ $itemId }}"
                                                data-prod-no="{{ $itemProdNo }}"
                                                data-title="{{ $itemTitle }}"
                                                data-price="{{ $itemPrice }}"
                                                data-category="{{ (string) ($item['item_category'] ?? '') }}"
                                                data-status="available"
                                                data-item-index="{{ (int) ($item['item_index'] ?? $loop->iteration) }}"
                                                data-item-list-id="{{ (string) ($item['item_list_id'] ?? 'campaign-additional') }}"
                                                data-item-list-name="{{ (string) ($item['item_list_name'] ?? '活動加購') }}"
                                            >
                                                {{ $renderButtonText($status) }}
                                            </button>
                                        </form>
                                    @else
                                        <button type="button" class="btn btn_cart" disabled>{{ $renderButtonText($status) }}</button>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.CampaignKit && typeof window.CampaignKit.initType1 === 'function') {
            window.CampaignKit.initType1({
                campaignId: @js((string) ($campaignId ?? '')),
                campaignName: @js((string) ($campaignTitle ?? '')),
                currency: @js((string) data_get($trackingConfig ?? [], 'currency', 'TWD')),
                affiliation: @js((string) data_get($trackingConfig ?? [], 'affiliation', '')),
            });
        }

        var flashStatus = @json(session('campaign_cart.status'));
        if (flashStatus && window.CampaignKit && typeof window.CampaignKit.notifyCartResult === 'function') {
            window.CampaignKit.notifyCartResult(flashStatus);
        }

        var flashCartCount = Number(@json(session('campaign_cart.cart_count', 0)) || 0);
        if (flashCartCount > 0) {
            window.dispatchEvent(new CustomEvent('cart-updated', { detail: { count: flashCartCount } }));
        }
    });
</script>
</body>
</html>
