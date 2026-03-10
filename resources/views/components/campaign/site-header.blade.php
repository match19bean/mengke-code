@php
    $menuItems = is_array($campaignHeaderMenuItems ?? null) ? $campaignHeaderMenuItems : [];
    $logoUrl = (string) ($campaignHeaderLogoUrl ?? '');
    $searchBaseUrl = (string) ($campaignHeaderSearchBaseUrl ?? '/shop/search');
    $memberUrl = (string) ($campaignHeaderMemberUrl ?? '/login');
    $cartUrl = (string) ($campaignHeaderCartUrl ?? '/cart');
    $cartCount = max(0, (int) ($campaignHeaderCartCount ?? 0));
    $cartCountLabel = $cartCount > 99 ? '99+' : (string) $cartCount;
@endphp

<header class="campaign-site-header" data-campaign-header>
    <div class="campaign-site-header__inner">
        <a class="campaign-site-header__logo-link" href="{{ route('home') }}" aria-label="回到首頁">
            @if ($logoUrl !== '')
                <img class="campaign-site-header__logo" src="{{ $logoUrl }}" alt="解鎖">
            @else
                <span class="campaign-site-header__logo-text">解鎖</span>
            @endif
        </a>

        <nav class="campaign-site-header__nav" aria-label="主選單">
            @foreach ($menuItems as $item)
                <a
                    class="campaign-site-header__nav-link {{ (bool) ($item['active'] ?? false) ? 'is-active' : '' }}"
                    href="{{ (string) ($item['href'] ?? '#') }}"
                >
                    {{ (string) ($item['title'] ?? '') }}
                </a>
            @endforeach
        </nav>

        <div class="campaign-site-header__actions">
            <form
                class="campaign-site-header__search-form"
                data-campaign-search-form
                action="{{ $searchBaseUrl }}"
                method="GET"
            >
                <label class="campaign-site-header__search-label" for="campaign-header-search">
                    <span class="sr-only">搜尋</span>
                    <input
                        id="campaign-header-search"
                        data-campaign-search-input
                        class="campaign-site-header__search-input"
                        type="text"
                        name="keyword"
                        placeholder="搜尋書籍"
                        maxlength="120"
                    >
                </label>
                <button type="submit" class="campaign-site-header__icon-btn" aria-label="搜尋">
                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path d="M10.5 3a7.5 7.5 0 0 1 5.95 12.07l4.24 4.23-1.42 1.42-4.23-4.24A7.5 7.5 0 1 1 10.5 3Zm0 2a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11Z" />
                    </svg>
                </button>
            </form>

            <a class="campaign-site-header__icon-btn" href="{{ $memberUrl }}" aria-label="會員中心">
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M12 12a5 5 0 1 1 0-10 5 5 0 0 1 0 10Zm0 2c4.42 0 8 2.24 8 5v3h-2v-3c0-1.45-2.63-3-6-3s-6 1.55-6 3v3H4v-3c0-2.76 3.58-5 8-5Z" />
                </svg>
            </a>

            <a class="campaign-site-header__icon-btn campaign-site-header__cart-btn" href="{{ $cartUrl }}" aria-label="購物車">
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M3 4h2l2.1 9.37a2 2 0 0 0 1.95 1.63h7.8a2 2 0 0 0 1.95-1.56L21 7H7.17l-.42-2H3V4Zm6 15a2 2 0 1 1 0 4 2 2 0 0 1 0-4Zm8 0a2 2 0 1 1 0 4 2 2 0 0 1 0-4Z" />
                </svg>
                <span
                    class="campaign-site-header__cart-badge {{ $cartCount > 0 ? '' : 'is-hidden' }}"
                    data-campaign-cart-count
                >
                    {{ $cartCountLabel }}
                </span>
            </a>
        </div>
    </div>
</header>
<div class="campaign-site-header__spacer" aria-hidden="true"></div>

<script>
    (function () {
        if (window.__campaignSiteHeaderInitialized === true) {
            return;
        }

        window.__campaignSiteHeaderInitialized = true;

        var header = document.querySelector('[data-campaign-header]');
        if (!header) {
            return;
        }

        var badge = header.querySelector('[data-campaign-cart-count]');
        var searchForm = header.querySelector('[data-campaign-search-form]');
        var searchInput = header.querySelector('[data-campaign-search-input]');

        var setCartCount = function (count) {
            if (!badge) {
                return;
            }

            var numericCount = Number(count || 0);
            if (!Number.isFinite(numericCount) || numericCount <= 0) {
                badge.textContent = '0';
                badge.classList.add('is-hidden');
                return;
            }

            badge.textContent = numericCount > 99 ? '99+' : String(numericCount);
            badge.classList.remove('is-hidden');
        };

        window.addEventListener('cart-updated', function (event) {
            var count = event && event.detail ? event.detail.count : 0;
            setCartCount(count);
        });

        if (!searchForm || !searchInput) {
            return;
        }

        searchForm.addEventListener('submit', function (event) {
            event.preventDefault();

            var keyword = searchInput.value.trim();
            if (keyword === '') {
                searchInput.focus();
                return;
            }

            window.location.assign('{{ rtrim($searchBaseUrl, '/') }}/' + encodeURIComponent(keyword));
        });
    })();
</script>
