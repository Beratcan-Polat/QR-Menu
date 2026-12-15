# QR Menü V2

Restoran ve kafeler için Laravel ile geliştirilmiş; **masa bazlı QR**, **ortak masa sepeti**, **adisyon bölme**, **garson çağırma** ve **iyzico Sandbox online ödeme** özelliklerini bir arada sunan masa içi (dine-in) sipariş ve adisyon yönetim sistemi.

Müşteriler herhangi bir kayıt veya giriş işlemi yapmadan masadaki QR kodu okutarak menüyü inceleyebilir, opsiyonlu sipariş verebilir, hesabı kişi sayısına veya seçili ürünlere göre bölüşerek ödeyebilir ve garson çağırabilir.

> İlk salt-okunur sürüm için [`main`](../../tree/main) dalına veya [`v1.0`](../../releases/tag/v1.0) etiketine göz atabilirsiniz.

---

## Ekran Görüntüleri

### Mobil Müşteri Deneyimi (Masa Menüsü ve Ürün Opsiyonları)

| Masa Menüsü & Etiket Filtreleme | Ürün Detayı & Opsiyon Seçimi |
| :---: | :---: |
| <img src="docs/screenshots/mobile-menu.jpg" alt="Mobil Masa Menüsü" width="280"> | <img src="docs/screenshots/mobile-product-modal.jpg" alt="Ürün Opsiyon Seçimi" width="280"> |

### Yönetim ve Operasyon Paneli

#### Kontrol Paneli ve Ciro Özeti
![Kontrol Paneli ve Ciro Özeti](docs/screenshots/admin-dashboard.png)

#### Canlı Masalar, PIN ve Operasyon Ekranı
![Masalar ve Operasyon Ekranı](docs/screenshots/admin-operations.png)

---

## Özellikler

### Müşteri Tarafı (Masa İçi Akış)
- **Kayıtsız Masa Erişimi:** Her tarayıcıya imzalı ve `HttpOnly` şifreli `guest_token` atanır; müşteri kayıt olmadan sipariş verebilir.
- **Ortak Masa Sepeti:** Aynı masadaki tüm misafirler aynı sepete ürün ekleyebilir, adedi güncelleyebilir ve her kalemin kimin tarafından eklendiğini görebilir.
- **Ürün Opsiyonları ve Notlar:** Boyut, süt seçimi, ekstra malzeme gibi ek ücretli veya ücretsiz opsiyonlar kuruş hassasiyetiyle sunucuda hesaplanır.
- **Alerjen ve Etiket Filtreleme:** `Vegan`, `Vejetaryen`, `Glutensiz`, `Acılı`, `Süt İçerir` ve `Fındık / Fıstık` rozetleri ile hızlı filtreleme.
- **45 Saniye İptal Penceresi:** Mutfak siparişi hazırlamaya başlamadan önce ilk 45 saniye içinde yanlış verilen sipariş iptal edilebilir.
- **3 Yöntemli Adisyon Bölme ve Ödeme:**
  - *Hesabın Tamamını Öde*, *Tutarı Eşit Böl* (kuruş yuvarlama garantili) veya *Seçili Ürünleri Öde* (`locked_until` eşzamanlı ödeme kilidi ile).
  - **Online Kart (iyzico Sandbox Checkout Form)**, **Masada POS** veya **Kasada Ödeme** desteği.
- **Garson Çağırma:** *Garson Çağır*, *Hesap İstiyorum*, *Masaya POS* ve *Özel Talep* seçenekleri (60 saniyelik spam koruması ile).

### Güvenlik ve Dışarıdan Sipariş Koruması
- **Yönetim Panelinden Seçilebilir 3 Güvenlik Modu:**
  1. **İlk Siparişte Garson Onayı (Önerilen):** QR okutulduğunda menü hemen açılır; sadece masanın ilk siparişi garson onayına düşer, onay sonrası tüm siparişler doğrudan mutfağa iletilir.
  2. **Sadece Konum / Wi-Fi Doğrulaması:** PIN ve garson onayı olmadan konum veya restoran Wi-Fi ağı üzerinden otomatik doğrulama.
  3. **4 Haneli Masa PIN Kodu:** Garsonun masayı açarken ürettiği tek oturumluk PIN ile giriş.
- **Konum (Geofence) ve Güvenilir Wi-Fi IP:** Tarayıcı konumu Haversine formülü ile restoran yarıçapı içinde doğrulanır; istenirse restoranın Wi-Fi IP adresi güvenilir olarak tanımlanabilir.
- **Yan Masa Koruması (Host Onayı):** Opsiyonel olarak aynı masaya sonradan katılan cihazların ilk müşterinin (Host) onayını alması zorunlu tutulabilir.
- **Oturum İzolasyonu ve Zaman Aşımı:** `EnsureActiveTableSession` middleware'i masa yetkisini her istekte doğrular; kapanan oturumlar ve eski QR fotoğrafları engellenir.

### Yönetim ve Operasyon Paneli (AdminLTE 4)
- **Kontrol Paneli ve Ciro Özeti:** Günlük/haftalık/aylık ciro, ödeme yöntemi dağılımı, en çok satan 5 ürün ve Chart.js ile son 7 günlük ciro grafiği.
- **Canlı Masalar & Operasyon:** Onay bekleyen masalar, masa PIN'leri, mutfak sipariş durumu (`Bekliyor`, `Hazırlanıyor`, `Hazır`, `Servis Edildi`), bekleyen kasa/POS ödemeleri, garson çağrıları ve Web Audio API ile sesli uyarı.
- **Masa Yönetimi ve Toplu QR Yazdırma:** Masa ekleme/düzenleme/silme, tekil QR PNG indirme ve tüm aktif masalar için yazdırılabilir QR kart sayfası.
- **Geçmiş Adisyonlar & Oturum Arşivi:** Kapanmış masa oturumlarını tarih ve masaya göre filtreleme; sipariş ve ödeme bölüşme detaylarını inceleme.
- **Menü, Kategori, Ürün Opsiyonu ve Konum Ayarları:** Sürükle-bırak kategori sıralama, ürün görseli/opsiyon/etiket yönetimi, logo/banner ve restoran geofence ayarları.

---

## Kullanılan Teknolojiler

- **Backend:** PHP 8.5, Laravel 13, MySQL, Eloquent ORM
- **Ödeme:** `iyzico/iyzipay-php` (Checkout Form Sandbox & `Retrieve` doğrulaması)
- **QR Üretimi:** `endroid/qr-code`
- **Arayüz:** Blade, Bootstrap 5, AdminLTE 4, Resto teması, Chart.js, DataTables RowReorder, Web Audio API

---

## Gereksinimler

- PHP 8.5 ve Composer 2
- MySQL 8+ (satır kilitleme / `lockForUpdate` için)
- PHP uzantıları: `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `curl`, `dom`, `xml`, `gd`

---

## Kurulum

1. Depoyu klonlayın (V2 dalı varsayılandır) ve proje klasörüne girin:

   ```bash
   git clone https://github.com/Beratcan-Polat/QR-Menu.git
   cd QR-Menu
   ```

2. PHP bağımlılıklarını yükleyin:

   ```bash
   composer install
   ```

3. Ortam dosyasını oluşturun:

   ```powershell
   Copy-Item .env.example .env
   ```

4. MySQL'de boş bir veritabanı oluşturup `.env` içindeki veritabanı ve saat dilimi ayarlarını düzenleyin:

   ```dotenv
   APP_TIMEZONE=Europe/Istanbul

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=qr_menu_v2
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. *(İsteğe bağlı — Online Kart Ödemesi için)* iyzico Sandbox anahtarlarınızı `.env` dosyasına ekleyin. Anahtar girilmezse veya `PAYMENT_GATEWAY=fake` seçilirse dahili test ödeme simülasyonu çalışır:

   ```dotenv
   PAYMENT_GATEWAY=iyzico
   IYZICO_API_KEY=sandbox-...
   IYZICO_SECRET_KEY=sandbox-...
   IYZICO_BASE_URL=https://sandbox-api.iyzipay.com
   IYZICO_PREFIX=QRMENU
   ```

   > **Windows Notu:** Yerel Windows ortamında cURL SSL sertifika hatası (`unable to get local issuer certificate`) alırsanız `php.ini` içinde `curl.cainfo` ve `openssl.cafile` yolunu geçerli bir `ca-bundle.crt` / `cacert.pem` dosyasına yönlendirin.

6. Uygulama anahtarını üretin, tabloları oluşturup örnek verileri yükleyin ve depolama bağlantısını kurun:

   ```bash
   php artisan key:generate
   php artisan config:clear
   php artisan migrate --seed
   php artisan storage:link
   ```

7. Sunucuyu başlatın:

   ```bash
   php artisan serve
   ```

---

## Erişim ve Demo Hesabı

| Sayfa | Adres |
| --- | --- |
| Genel Menü (Salt-okunur) | `http://127.0.0.1:8000/menu` |
| Masa QR Girişi | `http://127.0.0.1:8000/m/{table_uuid}` |
| Yönetici Girişi | `http://127.0.0.1:8000/panel` |
| Yönetim Paneli | `http://127.0.0.1:8000/admin` |
| Masalar & Canlı Operasyon | `http://127.0.0.1:8000/admin/operations` |

Seeder varsayılan olarak 1 örnek restoran, 5 masa, 4 kategori, opsiyonlu ürünler ve şu yönetici hesabını oluşturur:

| Alan | Değer |
| --- | --- |
| E-posta | `admin@example.com` |
| Şifre | `12345678` |

---

## Aynı Ağdaki Telefondan Test

1. Bilgisayarın yerel IP adresini öğrenin (`ipconfig`).
2. Sunucuyu ağa açık başlatın:

   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```

3. Bilgisayardan `http://BILGISAYAR_IP:8000/admin/operations` adresini açıp bir masanın QR kodunu telefondan okutun.
4. Yerel ağda `http://` üzerinde tarayıcı GPS izni veremeyeceği için geliştirme modunda (`APP_ENV=local`) doğrulama penceresinde **"Test Konumu ile Devam Et"** seçeneğini veya **Restoran & Konum** sayfasındaki **Güvenilir Wi-Fi IP** ayarını kullanabilirsiniz.

---

## Proje Yapısı

| Konum | İçerik |
| --- | --- |
| `app/Contracts` | Ödeme sağlayıcı arayüzü (`PaymentGatewayInterface`) |
| `app/Events` | Gerçek zamanlı yayın olayları (`CartUpdated`, `OrderStatusChanged`, `PaymentUpdated`, `WaiterCallCreated`) |
| `app/Http/Controllers` | Misafir menüsü, masa erişimi, ortak sepet, sipariş, ödeme, host onayı ve garson çağırma |
| `app/Http/Controllers/Admin` | Operasyon paneli, masa CRUD, ciro dashboard'u, geçmiş adisyonlar ve restoran ayarları |
| `app/Http/Middleware` | `EnsureActiveTableSession` masa ve oturum izolasyonu |
| `app/Services` | `HaversineDistance`, `OrderService`, `BillSplitService`, `IyzicoPaymentGateway`, `FakePaymentGateway` |
| `database/migrations` | Tüm tablo ve şema tanımları |
| `resources/views/admin` | AdminLTE 4 yönetim, operasyon ve rapor sayfaları |
| `resources/views/menu` | Resto temalı masa menüsü ve ödeme sonuç ekranları |

---

## Git Deposuna Dahil Edilmeyen Dosyalar

`.env`, `vendor`, `node_modules`, yerel veritabanı ve yüklenen görseller `.gitignore` ile hariç tutulur; API anahtarları hiçbir zaman depoya eklenmez.

## Tema ve Kütüphane Kaynakları

- [Laravel](https://laravel.com/)
- [AdminLTE](https://adminlte.io/)
- [Resto — uiCookies](https://uicookies.com/downloads/resto-free-restaurant-responsive-bootstrap-website-template/)
- [Bootstrap](https://getbootstrap.com/)
- [Chart.js](https://www.chartjs.org/)
- [DataTables RowReorder](https://datatables.net/extensions/rowreorder/)
- [Endroid QR Code](https://github.com/endroid/qr-code)
- [iyzico iyzipay-php](https://github.com/iyzico/iyzipay-php)
