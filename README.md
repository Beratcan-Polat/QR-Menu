# QR Menü

Restoran ve kafeler için Laravel ile geliştirilmiş QR menü uygulaması. Müşteriler kayıt olmadan menüyü inceleyebilir. Yönetici; kategorileri, ürünleri, menü görsellerini ve QR bağlantısını panelden yönetebilir.

## Özellikler

- Yönetici girişi ve çıkışı; isim, e-posta ve şifre güncelleme.
- Kategori ekleme, düzenleme, silme ve aktif/pasif durumu.
- Kategorileri sürükleyip bırakarak sıralama ve otomatik kaydetme.
- Ürün ekleme, düzenleme, silme, fotoğraf yükleme ve kaldırma.
- Ürün fiyatı, açıklaması ve stok durumu yönetimi.
- Mobil uyumlu müşteri menüsü, ürün arama ve büyük görselli ürün detay penceresi.
- Tükenen ürünlerde durum etiketi; görseli olmayan ürünlerde varsayılan görsel.
- Panelden menü logosu ve üst görselini değiştirme, varsayılan görsellere dönme.
- Menü bağlantısını panelden değiştirme, QR önizlemesi ve PNG indirme.

## Kullanılan teknolojiler

- Laravel 13; başlangıç paketi kullanılmadan hazırlanmış oturum tabanlı kimlik doğrulama.
- PHP 8.5, Composer 2, MySQL ve Eloquent ORM.
- Blade, Bootstrap 5, AdminLTE ve Resto teması.
- DataTables ve RowReorder ile kategori sıralama.
- Endroid QR Code 6.2 ile PNG QR üretimi.

## Gereksinimler

- PHP 8.5 ve Composer 2. Kilitli bağımlılıklar nedeniyle PHP 8.5 gereklidir.
- Çalışan bir MySQL sunucusu.
- PHP için `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `dom`, `xml` ve PNG QR üretimi için `gd` uzantıları.

Mevcut yönetim paneli ve menü, `public` altındaki hazır CSS/JavaScript dosyalarını kullanır. Bu sayfaları çalıştırmak için Node.js veya Vite derlemesi gerekmez.

## Kurulum

1. GitHub deposunu indirin veya klonlayın ve terminalde proje klasörüne girin.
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

4. MySQL'de boş bir `qr_menu` veritabanı oluşturun. `.env` dosyasında kendi veritabanı bilgilerinizi düzenleyin:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=qr_menu
   DB_USERNAME=root
   DB_PASSWORD=
   ```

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
| Müşteri menüsü | `http://127.0.0.1:8000/menu` |
| Yönetici girişi | `http://127.0.0.1:8000/panel` |
| Yönetim paneli | `http://127.0.0.1:8000/admin` |

Seeder, 4 kategori, 12 örnek ürün ve aşağıdaki yerel demo hesabını oluşturur:

| Alan | Değer |
| --- | --- |
| E-posta | `admin@example.com` |
| Şifre | `12345678` |

Bu hesap yerel gösterim içindir. Dışarıya açmadan önce paneldeki profil sayfasından şifresini değiştirin. Müşteriler için kayıt ve giriş bulunmaz.

Seeder ilk kurulumda kullanılmalıdır. Tekrar çalıştırılması örnek kategorilerin sırasını ve örnek ürünlerin fiyat, açıklama ve stok durumlarını yeniden ayarlar.

## Görseller ve menü ayarları

Ürün görselleri ile panelden yüklenen logo ve üst görsel `storage/app/public` altında saklanır. Dosyalar `public/storage` bağlantısıyla sunulur. Dosya yolları veritabanında tutulur.

Yerel yüklemeler ve veritabanı Git deposuna dahil edilmez. Yeni kurulumda örnek ürünler varsayılan ürün görselini kullanır; fotoğraflar panelden yüklenebilir. Menü logosu ve üst görseli yüklenmemişse temanın mevcut varsayılan görselleri kullanılır.

Yüklemelerde JPG, PNG ve WebP desteklenir. Uygulamada 2 MB sınırı yoktur; PHP'nin `upload_max_filesize` ve `post_max_size` ayarları geçerlidir. Gerektiğinde kullanılan PHP yapılandırmasında bu değerler artırılıp sunucu yeniden başlatılmalıdır.

## Aynı ağdaki telefondan erişim ve QR kullanımı

1. Telefonu ve bilgisayarı aynı Wi-Fi ağına bağlayın.
2. Bilgisayarın yerel IPv4 adresini bulun. Windows'ta `ipconfig` kullanabilirsiniz.
3. `.env` içindeki `APP_URL` değerini, bilgisayarın adresi ve portuyla güncelleyin.
4. Sunucuyu ağ bağlantılarını kabul edecek şekilde başlatın:

   ```bash
   php artisan config:clear
   php artisan serve --host=0.0.0.0 --port=8000
   ```

5. Telefonda `http://BILGISAYAR_IP:8000/menu` adresini açın. Gerekirse işletim sisteminin güvenlik duvarında özel ağ için erişime izin verin.
6. Panelde **QR Kod** sayfasına aynı menü bağlantısını yazıp kaydedin. PNG dosyasını indirip telefondan okutun.

`BILGISAYAR_IP` yerine gerçek yerel adresi yazın. Telefon için `127.0.0.1` ve `localhost` bilgisayarı göstermez. Bilgisayarın IP adresi değişirse paneldeki QR bağlantısı güncellenmeli ve yeni QR indirilmelidir. Bilgisayar ve sunucu açık kaldığı sürece bu yöntemle yerel erişim sağlanır.

Logo, ürün veya fiyat değişiklikleri menü bağlantısını değiştirmez; bunlar için QR'ı yeniden üretmek gerekmez.

## Proje yapısı

| Konum | İçerik |
| --- | --- |
| `app/Http/Controllers` | Giriş, kategori, ürün, menü, QR, profil ve menü ayarları işlemleri |
| `app/Http/Requests` | Form doğrulama kuralları |
| `app/Models` | Kullanıcı, kategori, ürün ve ayar modelleri |
| `database/migrations` | Veritabanı tablo tanımları |
| `database/seeders` | Demo yönetici, kategori ve ürün kayıtları |
| `resources/views/admin` | Yönetim paneli sayfaları |
| `resources/views/menu` | Müşteri menüsü ve ürün detay penceresi |
| `public/adminlte` | Yönetim paneli tema dosyaları |
| `public/resto` | Müşteri menüsü tema dosyaları |
| `public/vendor/datatables` | Tablo ve sürükleyerek sıralama dosyaları |
| `routes/web.php` | Uygulamanın web rotaları |

## Git deposuna dahil edilmeyen dosyalar

`.env` ve diğer yerel ortam dosyaları, bağımlılık klasörleri (`vendor`, `node_modules`), veritabanı dosyaları, yüklenen görseller, oturumlar, loglar ve önbellekler `.gitignore` kurallarıyla dışarıda tutulur. Kurulum için güvenli örnek ayarlar `.env.example` dosyasında bulunur. `composer.lock`, aynı PHP bağımlılık sürümlerinin kurulması için depoda tutulur.

## Tema ve kütüphane kaynakları

- [Laravel](https://laravel.com/)
- [AdminLTE](https://adminlte.io/)
- [Resto — uiCookies](https://uicookies.com/downloads/resto-free-restaurant-responsive-bootstrap-website-template/)
- [Bootstrap](https://getbootstrap.com/)
- [DataTables RowReorder](https://datatables.net/extensions/rowreorder/)
- [Endroid QR Code](https://github.com/endroid/qr-code)

Üçüncü taraf tema ve kütüphaneler kendi lisans koşullarına tabidir. Kaynak dosyalardaki lisans ve telif bildirimleri korunmalıdır.
