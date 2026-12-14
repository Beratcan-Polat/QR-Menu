# QR Menü (v2.0)

Restoran ve kafeler için Laravel ile geliştirilmiş masa içi (dine-in) QR menü, ortak masa sepeti, adisyon bölme, garson çağırma ve online ödeme uygulaması. Müşteriler kayıt olmadan masadaki QR kodu okutarak menüyü inceleyebilir, aynı masadaki kişilerle ortak sepet üzerinden sipariş verebilir ve hesabı bölerek ödeyebilir.

## Özellikler

### Müşteri tarafı

- Masa bazlı QR erişimi (`/m/{table_uuid}`) ve mobil öncelikli menü arayüzü.
- Kayıt veya giriş gerektirmeden tarayıcı bazlı şifreli oturum (`HttpOnly` cookie).
- Ürün eklerken opsiyon ve ekstra seçimi (boyut, süt tercihi, ekstra malzemeler vb.) ile ürün notu ekleme.
- Ürünlerde alerjen ve içerik rozetleri (`Vegan`, `Vejetaryen`, `Glutensiz`, `Acılı`, `Süt İçerir`, `Fındık / Fıstık`) ve tek dokunuşla etiket filtreleme.
- Aynı masadaki tüm cihazların ortak görebildiği ve adet güncelleyebildiği masa sipariş sepeti.
- Sipariş gönderildikten sonraki 45 saniye içinde (mutfak hazırlanıyor aşamasına geçmeden) siparişi iptal edebilme.
- Adisyon ve ödeme seçenekleri:
  - Hesabın tamamını ödeme.
  - Tutarı kişi sayısına göre eşit bölme (kuruş farkını kayıpsız dağıtma).
  - Seçili ürünleri ve adetleri ödeme (aynı anda iki kişinin aynı ürünü ödemesini engelleyen 5 dakikalık eşzamanlı ödeme kilidi ile).
- Ödeme yöntemleri: iyzico Checkout Form (Sandbox / Canlı) ile online kart ödemesi, masada POS cihazı talebi veya kasada ödeme.
- 60 saniye spam korumalı garson çağırma, hesap isteme, masaya POS isteme ve özel talep gönderme.

### Yönetim ve operasyon paneli

- Yönetici girişi ve çıkışı; isim, e-posta ve şifre güncelleme.
- Ciro ve işletme paneli: günlük, haftalık ve aylık ciro özeti, son 7 günlük ciro grafiği (Chart.js), ödeme yöntemi dağılımı, en çok satan 5 ürün ve anlık masa/sipariş/çağrı sayaçları.
- Canlı Masalar & Operasyon ekranı:
  - İlk siparişte onay bekleyen yeni masaları tek tıkla onaylama veya reddetme.
  - Aktif masaları, PIN kodlarını ve kalan adisyon bakiyelerini takip etme.
  - Mutfak sipariş durumlarını güncelleme (`Bekliyor`, `Hazırlanıyor`, `Hazır`, `Servis Edildi`).
  - Garson çağrılarını (`Görüldü`, `Tamamlandı`) ve kasa/POS ödeme taleplerini onaylama.
  - Yeni sipariş veya garson çağrısı düştüğünde Web Audio API ile sesli uyarı (aç/kapat destekli).
- Masa yönetimi: masa ekleme, düzenleme, aktif/pasif yapma, silme, tekil QR PNG indirme ve aktif tüm masalar için yazdırılabilir toplu QR kartı sayfası.
- Geçmiş adisyonlar ve oturum arşivi: kapanmış masa oturumlarını tarih ve masaya göre filtreleyip sipariş, opsiyon ve ödeme detaylarını inceleme.
- Kategori ekleme, düzenleme, silme ve sürükle-bırak ile sıralama.
- Ürün ekleme, düzenleme, silme, fotoğraf yükleme/kaldırma, alerjen rozeti seçme ve ürün ekleme/düzenleme ekranından opsiyon tanımlama.
- Restoran konum ve güvenlik ayarları: enlem/boylam, geofence yarıçapı, güvenlik modu seçimi, Host onayı ve güvenilir Wi-Fi IP tanımı.
- Menü logosu ve üst görsel ayarları ile genel QR kodu yönetimi.

## Güvenlik modları

Sistem dışarıdan (eski QR fotoğrafıyla) sahte sipariş verilmesini ve başka masaların sepetine müdahale edilmesini önlemek için yönetim panelinden seçilebilen 3 güvenlik modu sunar:

1. **İlk Siparişte Garson Onayı (Varsayılan — PIN Yok):** Müşteri QR kodu okuttuğu anda menüyü görür. İlk *"Siparişe Ekle"* işleminde konum (Haversine) veya güvenilir restoran Wi-Fi IP'si doğrulanır; gönderilen ilk sipariş garson onayına düşer. Garson onayladıktan sonra masanın sonraki tüm siparişleri doğrudan mutfağa iletilir.
2. **Sadece Konum / Wi-Fi Doğrulaması:** PIN ve garson onayı olmadan, restoran yarıçapı içindeki veya güvenilir Wi-Fi ağındaki cihazlar doğrudan sipariş verebilir.
3. **4 Haneli Masa PIN Kodu:** Garson masayı açıp 4 haneli PIN üretir; müşteri konum doğrulamasıyla birlikte bu PIN'i girmeden oturuma katılamaz.

Ek güvenlik katmanları:

- **Yan Masa Koruması (Host Onayı — İsteğe Bağlı):** Aktif edildiğinde masaya sonradan katılan 2. ve sonraki cihazlar adını girerek katılım isteği gönderir; ilk müşteri (Host) onaylamadan işlem yapamaz. Onay beklerken seçilen ürün korunur ve onay sonrası sepete otomatik eklenir.
- **Konum ve Wi-Fi Doğrulama:** Haversine formülü ile mesafe kontrolü ve opsiyonel güvenilir restoran Wi-Fi IP eşleşmesi.
- **Oturum ve İstek Koruması:** Şifreli `HttpOnly` cookie'ler, her istekte masa oturumu eşleşmesi kontrolü (`EnsureActiveTableSession`), katılım/sipariş hız sınırı (`RateLimiter`) ve 4 saat işlem yapılmayan oturumların otomatik kapanması.

## Kullanılan teknolojiler

- Laravel 13; oturum tabanlı yönetici kimlik doğrulaması ve cookie tabanlı misafir masa oturumu.
- PHP 8.5, Composer 2, MySQL ve Eloquent ORM (`DB::transaction`, `lockForUpdate`).
- Blade, Bootstrap 5, AdminLTE 4 ve Resto teması.
- DataTables RowReorder ile kategori sıralama, Chart.js ile ciro grafiği.
- Endroid QR Code 6.2 ile masa bazlı PNG QR üretimi.
- iyzico PHP SDK (`iyzico/iyzipay-php`) ile Checkout Form entegrasyonu.

## Gereksinimler

- PHP 8.5 ve Composer 2. Kilitli bağımlılıklar nedeniyle PHP 8.5 gereklidir.
- Çalışan bir MySQL sunucusu.
- PHP için `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `curl`, `dom`, `xml` ve PNG QR üretimi için `gd` uzantıları.

Mevcut yönetim paneli ve menü, `public` altındaki hazır CSS/JavaScript dosyalarını kullanır. Bu sayfaları çalıştırmak için Node.js veya Vite derlemesi gerekmez.

## Kurulum

1. GitHub deposunu indirin veya klonlayın ve `qr-menu-v2` dalına (branch) geçip proje klasörüne girin.
2. PHP bağımlılıklarını yükleyin:

   ```bash
   composer install
   ```

3. Ortam dosyasını oluşturun. Windows PowerShell için:

   ```powershell
   Copy-Item .env.example .env
   ```

   Linux/macOS için:

   ```bash
   cp .env.example .env
   ```

4. MySQL'de boş bir veritabanı (örneğin `qr_menu_v2`) oluşturun ve `.env` dosyasında veritabanı, saat dilimi ve ödeme bilgilerinizi düzenleyin:

   ```dotenv
   APP_TIMEZONE=Europe/Istanbul

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=qr_menu_v2
   DB_USERNAME=root
   DB_PASSWORD=

   PAYMENT_GATEWAY=iyzico
   IYZICO_API_KEY=
   IYZICO_SECRET_KEY=
   IYZICO_BASE_URL=https://sandbox-api.iyzipay.com
   IYZICO_PREFIX=QRMENU
   ```

   `IYZICO_API_KEY` ve `IYZICO_SECRET_KEY` alanları boş bırakılırsa sistem otomatik olarak yerel test ödeme akışına (`FakePaymentGateway`) geçer.

5. Uygulama anahtarını oluşturun, ayar önbelleğini temizleyin, tabloları ve örnek kayıtları hazırlayın:

   ```bash
   php artisan key:generate
   php artisan config:clear
   php artisan migrate --seed
   php artisan storage:link
   ```

   `storage:link` komutu Windows'ta izin hatası verirse geliştirici modunu etkinleştirin veya terminali yönetici olarak açın.

6. Uygulamayı başlatın:

   ```bash
   php artisan serve
   ```

## Erişim ve demo hesabı

| Sayfa | Adres |
| --- | --- |
| Salt-okunur menü | `http://127.0.0.1:8000/menu` |
| Masa QR menü ve sipariş | `http://127.0.0.1:8000/m/{table_uuid}` |
| Yönetici girişi | `http://127.0.0.1:8000/panel` |
| Ciro ve kontrol paneli | `http://127.0.0.1:8000/admin` |
| Masalar & Operasyon | `http://127.0.0.1:8000/admin/operations` |

Seeder, 1 örnek restoran, 5 örnek masa (`Masa 1`–`Masa 5`), 4 kategori, 12 ürün, örnek ürün opsiyonları ve aşağıdaki yerel demo hesabını oluşturur:

| Alan | Değer |
| --- | --- |
| E-posta | `admin@example.com` |
| Şifre | `12345678` |

Bu hesap yerel gösterim içindir. Dışarıya açmadan önce paneldeki profil sayfasından şifresini değiştirin. Müşteriler için kayıt ve giriş bulunmaz.

## Görseller ve menü ayarları

Ürün görselleri ile panelden yüklenen logo ve üst görsel `storage/app/public` altında saklanır. Dosyalar `public/storage` bağlantısıyla sunulur ve dosya yolları veritabanında tutulur.

Yüklemelerde JPG, PNG ve WebP desteklenir. Uygulama tarafında sabit 2 MB sınırı yoktur; PHP'nin `upload_max_filesize` ve `post_max_size` ayarları geçerlidir.

## Aynı ağdaki telefondan erişim ve QR kullanımı

1. Telefonu ve bilgisayarı aynı Wi-Fi ağına bağlayın.
2. Bilgisayarın yerel IPv4 adresini bulun (Windows'ta `ipconfig`).
3. Sunucuyu ağ bağlantılarını kabul edecek şekilde başlatın:

   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```

4. Bilgisayarda yönetim panelini `http://BILGISAYAR_IP:8000/panel` üzerinden açın. **Masalar & Operasyon** veya **Masalar** sayfasında üretilen QR kodları otomatik olarak yerel IP adresinizi içerir.
5. Telefonunuzdan QR kodu okutarak masa menüsünü açın. HTTP üzerinden yerel testlerde tarayıcı konum izni vermediği için `APP_ENV=local` iken ekranda **Test Konumu** seçeneği veya **Restoran & Konum** sayfasından tanımlanan güvenilir Wi-Fi IP eşleşmesi kullanılabilir.

## Proje yapısı

| Konum | İçerik |
| --- | --- |
| `app/Contracts` | Ödeme sağlayıcı arayüz sözleşmesi (`PaymentGatewayInterface`) |
| `app/Events` | Sepet, sipariş, ödeme ve garson çağrısı yayın olayları |
| `app/Http/Controllers` | Müşteri masa erişimi, sepet, sipariş, ödeme, garson çağırma ve yönetim işlemleri |
| `app/Http/Controllers/Admin` | Operasyon, masa CRUD, ciro paneli, geçmiş adisyonlar, ürün opsiyonları ve restoran ayarları |
| `app/Http/Middleware` | Aktif masa oturumu ve misafir yetkisi doğrulama (`EnsureActiveTableSession`) |
| `app/Http/Requests` | Form doğrulama kuralları |
| `app/Models` | Restoran, masa, oturum, misafir, kategori, ürün, opsiyon, sepet, sipariş, ödeme ve çağrı modelleri |
| `app/Services` | Haversine mesafe hesabı, sipariş motoru, adisyon bölme ve iyzico / test ödeme servisleri |
| `database/migrations` | Veritabanı tablo tanımları |
| `database/seeders` | Demo yönetici, restoran, masa, kategori, ürün ve opsiyon kayıtları |
| `resources/views/admin` | Yönetim, operasyon, ciro ve arşiv sayfaları |
| `resources/views/menu` | Müşteri menüsü, masa sipariş ekranı ve ödeme sonuç sayfası |
| `public/adminlte` | Yönetim paneli tema dosyaları |
| `public/resto` | Müşteri menüsü tema, stil ve masa sipariş JavaScript dosyaları |
| `routes/web.php` | Uygulamanın web ve masa API rotaları |

## Git deposuna dahil edilmeyen dosyalar

`.env` ve diğer yerel ortam dosyaları, bağımlılık klasörleri (`vendor`, `node_modules`), veritabanı dosyaları, yüklenen görseller, oturumlar, loglar ve önbellekler `.gitignore` kurallarıyla dışarıda tutulur. Kurulum için örnek ayarlar `.env.example` dosyasında bulunur. `composer.lock`, aynı PHP bağımlılık sürümlerinin kurulması için depoda tutulur.

## Tema ve kütüphane kaynakları

- [Laravel](https://laravel.com/)
- [AdminLTE](https://adminlte.io/)
- [Resto — uiCookies](https://uicookies.com/downloads/resto-free-restaurant-responsive-bootstrap-website-template/)
- [Bootstrap](https://getbootstrap.com/)
- [DataTables RowReorder](https://datatables.net/extensions/rowreorder/)
- [Chart.js](https://www.chartjs.org/)
- [Endroid QR Code](https://github.com/endroid/qr-code)
- [iyzico PHP SDK](https://github.com/iyzico/iyzipay-php)

Üçüncü taraf tema ve kütüphaneler kendi lisans koşullarına tabidir. Kaynak dosyalardaki lisans ve telif bildirimleri korunmalıdır.
