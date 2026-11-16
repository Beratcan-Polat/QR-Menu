<nav class="app-header navbar navbar-expand bg-body">
  <div class="container-fluid">
    <ul class="navbar-nav">
      <li class="nav-item">
        <button type="button" class="nav-link" data-lte-toggle="sidebar" aria-label="Sol menüyü aç veya kapat">
          <i class="bi bi-list" aria-hidden="true"></i>
        </button>
      </li>

      <li class="nav-item d-none d-md-block">
        <a href="{{ route('admin.dashboard') }}" class="nav-link">
          QR Menü Yönetimi
        </a>
      </li>
    </ul>

    <ul class="navbar-nav ms-auto">
      <li class="nav-item d-flex align-items-center me-3">
        <a href="{{ route('admin.profile.edit') }}" class="btn btn-outline-secondary btn-sm" aria-label="Profilimi düzenle" title="Profilimi düzenle">
          <i class="bi bi-person-circle me-1" aria-hidden="true"></i>
          {{ auth()->user()->name }}
        </a>
      </li>

      <li class="nav-item">
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>
            Çıkış Yap
          </button>
        </form>
      </li>

    </ul>
  </div>
</nav>
