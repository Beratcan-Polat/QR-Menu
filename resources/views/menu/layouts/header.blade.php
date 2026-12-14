<header class="navbar navbar-expand-md sticky-top probootstrap-navbar">
    <div class="container">
        @if ($setting?->logo)
        <a class="navbar-brand menu-custom-logo" href="{{ route('menu.index') }}" aria-label="Menü ana sayfası">
            <img src="{{ asset('storage/' . $setting->logo) }}" alt="Menü logosu" height="40">
        </a>
        @else
        <a class="navbar-brand" href="{{ route('menu.index') }}" aria-label="Menü ana sayfası">Resto</a>
        @endif

        <button type="button" class="navbar-toggler navbar-toggle collapsed" data-bs-toggle="collapse" data-bs-target="#menu-navigation" aria-expanded="false" aria-controls="menu-navigation" aria-label="Kategorileri aç veya kapat">
            <span class="visually-hidden">Kategoriler</span>
            <span class="icon-bar"></span>
            <span class="icon-bar"></span>
            <span class="icon-bar"></span>
        </button>

        <nav id="menu-navigation" class="navbar-collapse collapse" aria-label="Menü kategorileri">
            <ul class="nav navbar-nav ms-auto">
                @foreach (($categories ?? collect()) as $category)
                <li><a href="#category-{{ $category->id }}">{{ $category->name }}</a></li>
                @endforeach
            </ul>
        </nav>
    </div>
</header>
