@extends('menu.layouts.master')

@section('title', $table->table_number . ' - QR Menü')

@push('styles')
<link rel="stylesheet" href="{{ asset('resto/css/table-order.css') }}?v=6">
@endpush

@section('content')
@php
    $isPinMode = $securityMode === 'pin_required';
    $canBrowseMenu = $verified || ! $isPinMode;
@endphp

<div
    id="table-order-app"
    data-verify-url="{{ route('table.access.verify', ['table_uuid' => $table->table_uuid]) }}"
    data-join-url="{{ route('table.access.join', ['table_uuid' => $table->table_uuid]) }}"
    data-security-mode="{{ $securityMode }}"
    data-require-host-approval="{{ $requireHostApproval ? '1' : '0' }}"
    data-has-active-session="{{ $activeSession ? '1' : '0' }}"
    data-verified="{{ $verified ? '1' : '0' }}"
    data-approval-status="{{ $approvalStatus ?? '' }}"
    data-is-host="{{ $isHost ? '1' : '0' }}"
    data-trusted-wifi="{{ $trustedWifiMatched ? '1' : '0' }}"
    data-is-local="{{ app()->isLocal() ? '1' : '0' }}"
    data-restaurant-lat="{{ $table->restaurant?->latitude }}"
    data-restaurant-lng="{{ $table->restaurant?->longitude }}"
>
    <div id="table-toast-box" class="table-toast-box"></div>

    <section class="probootstrap-section-bg overlay menu-banner" aria-labelledby="menu-title">
        @if ($setting?->banner)
        <img class="menu-banner-image" src="{{ asset('storage/' . $setting->banner) }}" alt="" fetchpriority="high">
        @endif
        <div class="container text-center">
            <div class="probootstrap-heading">
                <p class="primary-heading">{{ $table->restaurant?->name ?? 'Lezzetlerimiz' }}</p>
                <h1 id="menu-title" class="secondary-heading">{{ $table->table_number }}</h1>
            </div>
            <p class="menu-banner-note">
                @if ($isPinMode && ! $activeSession)
                    Bu masa için henüz aktif oturum açılmamıştır.
                @elseif ($isPinMode && ! $verified)
                    Sipariş oluşturmak için masa PIN kodunu doğrulayınız.
                @elseif ($approvalStatus === 'pending')
                    Masa sahibinin katılım onayı bekleniyor.
                @else
                    Menümüzü inceleyip doğrudan sipariş oluşturabilirsiniz.
                @endif
            </p>
        </div>
    </section>

    <section class="probootstrap-section probootstrap-bg-white menu-content">
        <div class="container">
            @if ($isPinMode && ! $activeSession)
                <div class="table-access-card text-center">
                    <h2 class="h4 mb-3">Masa Henüz Açılmadı</h2>
                    <p class="text-muted mb-3">
                        Bu masa için aktif bir oturum bulunmamaktadır. Servis personelimizden masayı açmasını rica edebilirsiniz.
                    </p>
                    <button type="button" class="btn btn-primary" onclick="window.location.reload()">Tekrar Kontrol Et</button>
                </div>
            @elseif ($isPinMode && ! $verified)
                <div class="table-access-card">
                    <h2 class="h4 text-center mb-3">Masa Doğrulama</h2>
                    <p class="small text-muted text-center mb-4">
                        Masadaki 4 haneli PIN kodunu girerek masa oturumuna katılabilirsiniz.
                    </p>

                    <form id="table-verify-form">
                        <div class="mb-3">
                            <label for="verify-pin" class="form-label">4 Haneli Masa PIN Kodu</label>
                            <input id="verify-pin" type="text" inputmode="numeric" maxlength="4" pattern="[0-9]{4}" class="form-control table-pin-input" placeholder="0000" required>
                        </div>

                        <div class="mb-3">
                            <label for="verify-nickname" class="form-label">Adınız (İsteğe Bağlı)</label>
                            <input id="verify-nickname" type="text" maxlength="50" class="form-control" placeholder="Adınız">
                        </div>

                        <input type="hidden" id="verify-lat">
                        <input type="hidden" id="verify-lng">

                        @if (! $trustedWifiMatched)
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <span id="geo-status" class="small text-muted">Konum bekleniyor...</span>
                            <div class="d-flex gap-2">
                                <button type="button" id="detect-location-btn" class="btn btn-sm btn-outline-secondary">Konumu Al</button>
                                @if (app()->isLocal())
                                <button type="button" id="use-test-location-btn" class="btn btn-sm btn-outline-primary">Test Konumu</button>
                                @endif
                            </div>
                        </div>
                        @else
                        <div class="alert alert-success py-2 small mb-3">Restoran Wi-Fi ağı doğrulandı.</div>
                        @endif

                        <button type="submit" class="btn btn-primary w-100">Oturuma Katıl</button>
                    </form>
                </div>
            @endif

            @if ($canBrowseMenu)
                @if ($approvalStatus === 'pending')
                    <div id="guest-pending-banner" class="alert alert-warning text-center mb-4">
                        Katılım isteğiniz masa sahibine iletildi. Onaylandığında sipariş verebilirsiniz.
                    </div>
                @elseif ($approvalStatus === 'rejected')
                    <div class="alert alert-danger text-center mb-4">
                        Masaya katılım isteğiniz reddedildi. Lütfen servis personelinden destek alınız.
                    </div>
                @endif

                <div id="host-approval-box" class="alert alert-info mb-4" hidden>
                    <div class="fw-semibold mb-2">Masaya Katılım İstekleri</div>
                    <div id="host-pending-list" class="d-flex flex-column gap-2"></div>
                </div>

                <div id="products">
                    @if ($categories->isNotEmpty())
                        <nav class="category-links" aria-label="Kategorilere git">
                            @foreach ($categories as $category)
                            <a href="#category-{{ $category->id }}">{{ $category->name }}</a>
                            @endforeach
                        </nav>

                        <div class="tag-filter-bar" id="tag-filter-bar" role="group" aria-label="Etiket filtresi">
                            <button type="button" class="tag-filter-pill is-active" data-filter-tag="all">Tümü</button>
                            @foreach (\App\Models\Product::AVAILABLE_TAGS as $tagKey => $tagMeta)
                            <button type="button" class="tag-filter-pill" data-filter-tag="{{ $tagKey }}">{{ $tagMeta['label'] }}</button>
                            @endforeach
                        </div>

                        @foreach ($categories as $category)
                        <section id="category-{{ $category->id }}" class="menu-category" aria-labelledby="category-title-{{ $category->id }}">
                            <div class="probootstrap-heading dark text-center">
                                <p class="primary-heading">Menümüzden</p>
                                <h2 id="category-title-{{ $category->id }}" class="secondary-heading">{{ $category->name }}</h2>
                                <span class="seperator" aria-hidden="true">* * *</span>
                            </div>

                            <div class="row gx-lg-5">
                                @foreach ($category->products->split(2) as $products)
                                <div class="col-md-6">
                                    <ul class="menus">
                                        @foreach ($products as $product)
                                        @php
                                            $productTags = is_array($product->tags) ? $product->tags : [];
                                            $productOptions = $product->options->map(function ($option) {
                                                return [
                                                    'id' => $option->id,
                                                    'group_name' => $option->group_name,
                                                    'name' => $option->name,
                                                    'extra_price' => $option->extra_price,
                                                ];
                                            })->values();
                                        @endphp
                                        <li @class(['opacity-75' => ! $product->is_available, 'menu-product-item' => true]) data-product-tags="{{ implode(',', $productTags) }}">
                                            <figure class="image">
                                                @if ($product->image)
                                                <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" width="100" height="100" loading="lazy">
                                                @else
                                                <img src="{{ asset('resto/img/urun-varsayilan.png') }}" alt="Ürün görseli bulunmuyor" width="100" height="100" loading="lazy">
                                                @endif
                                            </figure>

                                            <div class="text">
                                                <span class="price">{{ number_format((float) $product->price, 2, ',', '.') }} TL</span>
                                                <h3>{{ $product->name }}</h3>
                                                @if ($product->description)
                                                <p>{{ $product->description }}</p>
                                                @endif
                                                @if (! empty($productTags))
                                                <div class="product-tag-list">
                                                    @foreach ($productTags as $tagKey)
                                                        @if (isset(\App\Models\Product::AVAILABLE_TAGS[$tagKey]))
                                                        <span class="badge {{ \App\Models\Product::AVAILABLE_TAGS[$tagKey]['badge'] }} product-tag-badge">{{ \App\Models\Product::AVAILABLE_TAGS[$tagKey]['label'] }}</span>
                                                        @endif
                                                    @endforeach
                                                </div>
                                                @endif
                                                @if (! $product->is_available)
                                                <span class="badge text-bg-secondary mt-2">Tükendi</span>
                                                @else
                                                <span class="product-details-label">Siparişe ekle</span>
                                                @endif
                                            </div>

                                            <button
                                                type="button"
                                                class="product-details-trigger table-product-trigger"
                                                data-product-id="{{ $product->id }}"
                                                data-product-name="{{ $product->name }}"
                                                data-product-description="{{ $product->description }}"
                                                data-product-category="{{ $category->name }}"
                                                data-product-price-kurus="{{ $product->priceInKurus() }}"
                                                data-product-image="{{ $product->image ? asset('storage/' . $product->image) : asset('resto/img/urun-varsayilan.png') }}"
                                                data-product-available="{{ $product->is_available ? '1' : '0' }}"
                                                data-product-options="{{ json_encode($productOptions) }}"
                                                aria-label="{{ $product->name }} ürününü incele ve siparişe ekle">
                                            </button>
                                        </li>
                                        @endforeach
                                    </ul>
                                </div>
                                @endforeach
                            </div>
                        </section>
                        @endforeach
                    @else
                        <div class="menu-empty text-center">
                            <h2>Menüde henüz ürün bulunmuyor.</h2>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </section>

    @if ($canBrowseMenu)
    <div class="table-bottom-bar">
        <div class="table-bottom-grid">
            <button type="button" class="table-nav-btn table-nav-btn-primary" data-bs-toggle="modal" data-bs-target="#table-cart-modal">
                <span class="nav-label">Masa Sepeti</span>
                <span class="nav-meta"><span id="bottom-cart-count">0</span> ürün</span>
            </button>

            <button type="button" class="table-nav-btn" data-bs-toggle="modal" data-bs-target="#table-bill-modal">
                <span class="nav-label">Hesap &amp; Ödeme</span>
                <span class="nav-meta" id="bottom-bill-amount">0,00 TL</span>
            </button>

            <button type="button" class="table-nav-btn table-nav-btn-accent" data-bs-toggle="modal" data-bs-target="#table-waiter-modal">
                <span class="nav-label">Garson Çağır</span>
                <span class="nav-meta">Servis talebi</span>
            </button>
        </div>
    </div>

    <div class="modal fade" id="table-join-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="quick-join-title">Masaya Katılım Doğrulaması</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3" id="quick-join-desc">
                        Sipariş verebilmek için restoranda bulunduğunuzu doğrulamanız gerekmektedir.
                    </p>
                    <div class="mb-3">
                        <label for="quick-join-nickname" class="form-label small" id="quick-join-nickname-label">Adınız (İsteğe Bağlı)</label>
                        <input type="text" id="quick-join-nickname" class="form-control form-control-sm" maxlength="50" placeholder="Adınız">
                    </div>
                    <div id="quick-join-status" class="small text-muted mb-3"></div>
                    <div class="d-grid gap-2">
                        @if ($trustedWifiMatched)
                        <button type="button" class="btn btn-primary" id="quick-join-wifi-btn">Katılım İsteği Gönder</button>
                        @else
                        <button type="button" class="btn btn-primary" id="quick-join-gps-btn">Konum ile Doğrula ve Devam Et</button>
                        @if (app()->isLocal())
                        <button type="button" class="btn btn-outline-primary" id="quick-join-test-btn">Test Konumu ile Devam Et</button>
                        @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade product-detail" id="table-product-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="modal-product-title">Ürün</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
                </div>
                <div class="modal-body p-0">
                    <img id="modal-product-image" class="product-detail-image" alt="">
                    <div class="product-detail-content">
                        <p class="product-detail-category" id="modal-product-category"></p>
                        <p class="product-detail-description" id="modal-product-description"></p>
                        <p class="product-detail-price mb-3" id="modal-product-price"></p>

                        <div id="modal-product-options"></div>

                        <div class="mb-3">
                            <label for="modal-product-note" class="form-label small">Ürün Notu (İsteğe Bağlı)</label>
                            <input type="text" id="modal-product-note" class="form-control form-control-sm" maxlength="255">
                        </div>

                        <div class="modal-order-footer">
                            <div class="qty-stepper">
                                <button type="button" class="qty-stepper-btn" id="modal-qty-minus" aria-label="Adet azalt">−</button>
                                <input type="number" id="modal-product-qty" class="qty-stepper-input" value="1" min="1" max="50" readonly>
                                <button type="button" class="qty-stepper-btn" id="modal-qty-plus" aria-label="Adet artır">+</button>
                            </div>
                            <button type="button" class="modal-add-btn" id="modal-add-cart-btn">
                                <span>Siparişe Ekle</span>
                                <span>&middot;</span>
                                <span id="modal-add-cart-price">0,00 TL</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="table-cart-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5">Masa Sipariş Sepeti</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
                </div>
                <div class="modal-body">
                    <div id="shared-cart-list"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary w-100" id="submit-order-btn">Siparişi Onayla ve Gönder</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="table-bill-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5">Adisyon ve Ödeme</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
                </div>
                <div class="modal-body">
                    <div id="bill-summary-box" class="p-3 rounded bg-light mb-3"></div>

                    <h3 class="h6 mb-2">Sipariş Geçmişi</h3>
                    <div id="table-orders-list" class="mb-4"></div>

                    <h3 class="h6 mb-2">Ödeme Planı</h3>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label for="payment-split-type" class="form-label small">Ödeme Seçeneği</label>
                            <select id="payment-split-type" class="form-select form-select-sm">
                                <option value="full">Hesabın Tamamını Öde</option>
                                <option value="equal">Tutarı Eşit Böl</option>
                                <option value="by_items">Seçili Ürünleri Öde</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="payment-method" class="form-label small">Ödeme Yöntemi</label>
                            <select id="payment-method" class="form-select form-select-sm">
                                <option value="online_card">Online Kart ile Ödeme</option>
                                <option value="table_pos">Masada POS ile Ödeme</option>
                                <option value="cashier">Kasada Ödeme</option>
                            </select>
                        </div>
                    </div>

                    <div id="equal-split-wrap" class="mb-3" hidden>
                        <label for="equal-split-count" class="form-label small">Bölünecek Kişi Sayısı</label>
                        <input type="number" id="equal-split-count" class="form-control form-control-sm" value="2" min="2" max="50">
                    </div>

                    <div id="by-items-split-wrap" class="mb-3" hidden>
                        <label class="form-label small">Ödemek İstediğiniz Ürün ve Adetleri Seçin</label>
                        <div id="bill-items-selector" class="border rounded p-2"></div>
                    </div>

                    <button type="button" class="btn btn-primary w-100 mb-3" id="initiate-payment-btn">Ödemeyi Başlat</button>

                    <div id="online-checkout-box" class="alert alert-info mb-0" hidden>
                        <div class="fw-semibold mb-2">Online Ödeme Onayı — Tutar: <span id="online-checkout-amount"></span></div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-success flex-grow-1" data-online-result="success">Ödemeyi Onayla</button>
                            <button type="button" class="btn btn-sm btn-outline-danger flex-grow-1" data-online-result="failed">Ödemeyi İptal Et</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="table-waiter-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5">Garson Çağır</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
                </div>
                <div class="modal-body">
                    <div class="d-grid gap-2 mb-3">
                        <button type="button" class="btn btn-outline-primary" data-waiter-type="call_waiter">Garson Çağır</button>
                        <button type="button" class="btn btn-outline-secondary" data-waiter-type="request_bill">Hesap İstiyorum</button>
                        <button type="button" class="btn btn-outline-secondary" data-waiter-type="request_pos">Masaya POS Cihazı İstiyorum</button>
                    </div>
                    <div class="mb-2">
                        <label for="waiter-call-note" class="form-label small">Özel Talep / Not</label>
                        <input type="text" id="waiter-call-note" class="form-control form-control-sm" maxlength="255" placeholder="Talebinizi kısaca belirtebilirsiniz">
                    </div>
                    <button type="button" class="btn btn-primary w-100" data-waiter-type="other">Özel Talep Gönder</button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('resto/js/table-order.js') }}?v=8"></script>
@endpush
