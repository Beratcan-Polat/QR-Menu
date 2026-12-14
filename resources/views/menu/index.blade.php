@extends('menu.layouts.master')

@section('title', 'Menü')

@section('content')
<section class="probootstrap-section-bg overlay menu-banner" aria-labelledby="menu-title">
    @if ($setting?->banner)
    <img class="menu-banner-image" src="{{ asset('storage/' . $setting->banner) }}" alt="" fetchpriority="high">
    @endif
    <div class="container text-center">
        <div class="probootstrap-heading">
            <p class="primary-heading">Lezzetlerimiz</p>
            <h1 id="menu-title" class="secondary-heading">Menü</h1>
        </div>
        <p class="menu-banner-note">Taze hazırlanan lezzetler, keyifli molalar.</p>
    </div>
</section>

<section class="probootstrap-section probootstrap-bg-white menu-content">
    <div class="container">
        <form method="GET" action="{{ route('menu.index') }}#products" class="probootstrap-form menu-search mx-auto" role="search">
            <label for="search" class="form-label">Menüde bir lezzet ara</label>
            <div class="d-flex gap-2">
                <input id="search" type="search" name="search" value="{{ $search }}" class="form-control" placeholder="Kahve, tatlı, yemek..." maxlength="100">
                @if (! empty($selectedTag))
                <input type="hidden" name="tag" value="{{ $selectedTag }}">
                @endif
                <button type="submit" class="btn btn-primary">Ara</button>
            </div>
            @if ($search !== '' || ! empty($selectedTag))
            <a href="{{ route('menu.index') }}#products" class="d-inline-block mt-2 small">Filtreleri temizle</a>
            @endif
        </form>

        <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
            <a href="{{ route('menu.index', array_filter(['search' => $search])) }}#products" class="btn btn-sm {{ empty($selectedTag) ? 'btn-primary' : 'btn-outline-secondary' }}">Tümü</a>
            @foreach (\App\Models\Product::AVAILABLE_TAGS as $tagKey => $tagMeta)
            <a href="{{ route('menu.index', array_filter(['search' => $search, 'tag' => $tagKey])) }}#products" class="btn btn-sm {{ ($selectedTag ?? '') === $tagKey ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $tagMeta['label'] }}</a>
            @endforeach
        </div>

        <div id="products">
            @if ($categories->isNotEmpty())
            <nav class="category-links" aria-label="Kategorilere git">
                @foreach ($categories as $category)
                <a href="#category-{{ $category->id }}">{{ $category->name }}</a>
                @endforeach
            </nav>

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
                            <li @class(['opacity-75'=> ! $product->is_available])>
                                <figure class="image">
                                    @if ($product->image)
                                    <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" width="100" height="100" loading="lazy">
                                    @else
                                    <img
                                        src="{{ asset('resto/img/urun-varsayilan.png') }}"
                                        alt="Ürün görseli bulunmuyor"
                                        width="100"
                                        height="100"
                                        loading="lazy">
                                    @endif
                                </figure>

                                <div class="text">
                                    <span class="price">{{ number_format((float) $product->price, 2, ',', '.') }} TL</span>
                                    <h3>{{ $product->name }}</h3>
                                    @if ($product->description)
                                    <p>{{ $product->description }}</p>
                                    @endif
                                    @if (! empty($product->tags))
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        @foreach ($product->tags as $tagKey)
                                            @if (isset(\App\Models\Product::AVAILABLE_TAGS[$tagKey]))
                                            <span class="badge {{ \App\Models\Product::AVAILABLE_TAGS[$tagKey]['badge'] }}">{{ \App\Models\Product::AVAILABLE_TAGS[$tagKey]['label'] }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                    @endif
                                    @if (! $product->is_available)
                                    <span class="badge text-bg-secondary mt-2">Tükendi</span>
                                    @endif
                                    <span class="product-details-label">Detayları incele</span>
                                </div>

                                <button
                                    type="button"
                                    class="product-details-trigger"
                                    data-bs-toggle="modal"
                                    data-bs-target="#product-detail"
                                    data-product-name="{{ $product->name }}"
                                    data-product-description="{{ $product->description }}"
                                    data-product-category="{{ $category->name }}"
                                    data-product-price="{{ number_format((float) $product->price, 2, ',', '.') }} TL"
                                    data-product-image="{{ $product->image ? asset('storage/' . $product->image) : asset('resto/img/urun-varsayilan.png') }}"
                                    data-product-available="{{ $product->is_available ? '1' : '0' }}"
                                    aria-label="{{ $product->name }} ürününün detaylarını incele">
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
            <div class="text-center py-5" role="status">
                @if ($search !== '')
                <p>Aramanıza uygun ürün bulunamadı.</p>
                <a href="{{ route('menu.index') }}">Tüm ürünleri göster</a>
                @else
                <p class="mb-0">Menümüz hazırlanıyor. Lütfen daha sonra tekrar kontrol edin.</p>
                @endif
            </div>
            @endif
        </div>
    </div>
</section>

@include('menu.partials.product-detail')
@endsection
