<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
        <a href="{{ route('admin.dashboard') }}" class="brand-link">
            <i class="bi bi-cup-hot-fill me-2" aria-hidden="true"></i>
            <span class="brand-text fw-light">QR Menü</span>
        </a>
    </div>

    <div class="sidebar-wrapper">
        <nav class="mt-2" aria-label="Yönetim menüsü">
            <ul class="nav sidebar-menu flex-column">
                <li class="nav-header">YÖNETİM</li>

                <li class="nav-item">
                    <a
                        href="{{ route('admin.dashboard') }}"
                        @class([ 'nav-link' , 'active'=> request()->routeIs('admin.dashboard'),
                        ])
                        >
                        <i class="nav-icon bi bi-speedometer2" aria-hidden="true"></i>
                        <p>Kontrol Paneli</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a
                        href="{{ route('admin.operations.index') }}"
                        @class([ 'nav-link' , 'active'=> request()->routeIs('admin.operations.*'),
                        ])
                        >
                        <i class="nav-icon bi bi-grid-1x2" aria-hidden="true"></i>
                        <p>Masalar &amp; Operasyon</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a
                        href="{{ route('admin.sessions.index') }}"
                        @class([ 'nav-link' , 'active'=> request()->routeIs('admin.sessions.*'),
                        ])
                        >
                        <i class="nav-icon bi bi-clock-history" aria-hidden="true"></i>
                        <p>Geçmiş Adisyonlar</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a
                        href="{{ route('admin.tables.index') }}"
                        @class([ 'nav-link' , 'active'=> request()->routeIs('admin.tables.*'),
                        ])
                        >
                        <i class="nav-icon bi bi-table" aria-hidden="true"></i>
                        <p>Masalar</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a
                        href="{{ route('admin.categories.index') }}"
                        @class([ 'nav-link' , 'active'=> request()->routeIs('admin.categories.*'),
                        ])
                        >
                        <i class="nav-icon bi bi-tags" aria-hidden="true"></i>
                        <p>Kategoriler</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a
                        href="{{ route('admin.products.index') }}"
                        @class([ 'nav-link' , 'active'=> request()->routeIs('admin.products.*'),
                        ])
                        >
                        <i class="nav-icon bi bi-box-seam" aria-hidden="true"></i>
                        <p>Ürünler</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a
                        href="{{ route('admin.qr.index') }}"
                        @class([ 'nav-link' , 'active'=> request()->routeIs('admin.qr.*'),
                        ])
                        >
                        <i class="nav-icon bi bi-qr-code" aria-hidden="true"></i>
                        <p>QR Kod</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a
                        href="{{ route('admin.settings.edit') }}"
                        @class([ 'nav-link' , 'active'=> request()->routeIs('admin.settings.*'),
                        ])
                        >
                        <i class="nav-icon bi bi-images" aria-hidden="true"></i>
                        <p>Menü Ayarları</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a
                        href="{{ route('admin.restaurant.edit') }}"
                        @class([ 'nav-link' , 'active'=> request()->routeIs('admin.restaurant.*'),
                        ])
                        >
                        <i class="nav-icon bi bi-geo-alt" aria-hidden="true"></i>
                        <p>Restoran &amp; Konum</p>
                    </a>
                </li>

            </ul>
        </nav>
    </div>
</aside>