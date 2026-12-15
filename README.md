# PassHolder

## Sign-in and two-step verification

Every account, including administrators, must pair an authenticator on first sign-in. Complete setup privately before presenting or sharing your screen. Use an authenticator that supports six-digit TOTP codes. Store the six recovery codes offline. A recovery code is consumed when you start pairing a replacement authenticator. The original authenticator stays active until replacement succeeds. Email password resets do not remove the second factor.

Existing installations must apply the updated `schema.sql` and grant the application account SELECT, INSERT and UPDATE on `login_factors`. Back up this table with the vault and keep a protected copy of the encryption key. Old backups from before this upgrade do not contain authenticator settings. The login film uses local Three.js, Cormorant Garamond and QR Code Generator assets. The right-hand animation runs on WebGL-capable devices and respects reduced motion.

## Project Overview

PassHolder, İnternet Programcılığı II için geliştirilen bir PHP uygulamasıdır. Tarayıcıda parola üretir, dosya özetlerini karşılaştırır ve kullanıcıya özel bir hash arşivi tutar. Giriş parolaları hash olarak tutulur. Uygulama parolaları yalnızca kullanıcı kaydettiğinde kasaya eklenir.

Kasa kartlarında [Simple Icons 11.15.0](https://github.com/simple-icons/simple-icons/tree/11.15.0) paketinden alınan 55 yerel SVG simgesi kullanılır.

## Features

- Ayrı giriş, kayıt, kod isteme ve parola sıfırlama sayfaları
- Kişisel karşılama, kontrol paneli, hesap, e-posta doğrulama ve güvenlik ayarları
- 16–64 karakterli parola üretimi, karakter türü seçimi, gösterme, gizleme, kopyalama ve tahmini güç göstergesi
- Ctrl+K ile arama, klasörler, favoriler, kart ve liste görünümü, sıralama ve geri yüklenebilir çöp kutusu
- Sürükle bırak ile en fazla 50 MB dosyada SHA-256, SHA-384 ve SHA-512
- Hash karşılaştırma, kişisel arşiv, arama, filtreleme, başlık değiştirme ve silme
- Yöneticiye özel istatistikler ve olay geçmişi
- Açık ve koyu tema, dar ekran düzeni ve azaltılmış hareket desteği

## Screenshots

Giriş sayfasındaki özgün vektör çizimi aşağıdadır. Canlı görünüm için [yerel uygulamayı](http://localhost/PassHolder/) açın.

<img src="assets/safe.svg" width="420" alt="PassHolder kasa çizimi">

## Technologies

PHP 8.2+, PDO MySQL, MariaDB 10.4, Apache 2.4, Composer, PHPMailer, JavaScript, Web Crypto API ve CSS.

## Security Architecture

- `bootstrap.php` oturumu, HTTP başlıklarını ve PDO bağlantısını başlatır. `q()` parametreli sorgu çalıştırır. `e()` kullanıcı verisini HTML çıktısında kaçışlar.
- `index.php` oturum sürümünü, son sunucu işleminden itibaren 5 dakikalık süreyi ve girişten itibaren 4 saatlik üst sınırı denetler. Sayfaları role göre izin listesinden seçer. `actions.php` POST isteklerinde CSRF değerini kontrol eder ve arşiv sorgularını hesap kimliğiyle sınırlar.
- Son doğrulamadan 2 dakika sonra parola gösterme veya kopyalama için giriş parolası tekrar istenir. Kalıcı silme ve diğer oturumları kapatma işlemlerinde her zaman parola gerekir. Güvenlik ekranından kapatılan diğer oturumlar sonraki sunucu isteğinde geçersiz olur. Ekranda gösterilen parolalar 15 saniye sonra veya sekme gizlendiğinde maskelenir. Panoya kopyalanan içerik otomatik temizlenmez.
- `encodeSecret()` destekleniyorsa Argon2id, aksi halde PHP varsayılanını kullanır. `password_verify()` parolayı saklanan hash ile karşılaştırır. Şifrelemeden farklı olarak geri çözme anahtarı yoktur.
- `rate()` kısa süreli veritabanı kilidiyle IP ve adres bazlı denemeleri sayar. Aynı adrese bir dakikada bir, 15 dakikada en fazla üç kod istenebilir.
- `mail.php` tek kullanımlık 16 haneli onaltılık kodu gönderir. Doğrulama kodunun hash değeri oturumda, sıfırlama kodununki veritabanında tutulur. İkisi de 10 dakika geçerlidir. Sıfırlama işlemi kodu temizler ve oturum sürümünü artırır.
- `assets/app.js` dosya içeriğini tarayıcıda işler. Arşive kaydederken sunucuya yalnızca dosya adı, başlık ve özet gider. localStorage tema ve kasa görünümü tercihlerini tutar.

## Database Structure

| Tablo | İçerik |
| --- | --- |
| vault_items | Kullanıcı, uygulama, hesap, AES-256-GCM ile şifrelenmiş parola, klasör, favori durumu, son düzenleme ve çöp kutusuna taşınma zamanı |
| users | E-posta, parola hash değeri, rol, doğrulama tarihi, oturum sürümü ve geçici sıfırlama bilgileri |
| hashes | Hesap kimliği, başlık, dosya adı, özet ve tarih |
| attempts | Deneme grubu ve zaman |
| events | Olay türü ve zaman. Parola ve kod içermez |

## Installation

1. Projeyi `C:\xampp\htdocs\PassHolder` dizinine koyun. Apache ve MySQL servislerini başlatın.
2. PHP için pdo_mysql, openssl ve mbstring desteğini kontrol edin. Apache mod_php, mod_rewrite ve AllowOverride All kullanır.
3. Proje dizininde `composer install` çalıştırın. Bağımlılık sürümleri composer.lock içinde sabitlenir.
4. Mevcut kurulumda önce yedek alın. phpMyAdmin üzerinden `schema.sql` dosyasını MariaDB'ye aktarın. Betik eski users tablosuna verified_at ekler ve digest kapasitesini genişletir.
5. Mevcut config.php dosyasını ve işaret ettiği ayar dosyasını koruyun. İlk kurulumda config.example.php örneğini web kökünün dışındaki özel bir dizine settings.php adıyla kopyalayın. PHP işlemini çalıştıran kullanıcıya okuma izni verin. Projedeki config.php yalnızca bu dosyayı yüklemelidir. Yerel Windows kurulumunda ayarlar `%LOCALAPPDATA%\PassHolder\settings.php` dosyasında, PHP oturumları aynı dizinin `sessions` alt klasöründedir.
   Yeni kasalar için bir kez `php -r "echo bin2hex(random_bytes(32));"` çalıştırın. Sonucu özel ayarlarda `vault_key` alanına yazın. Anahtarı ayrı ve korumalı bir yerde yedekleyin. Anahtar değişirse eski kayıtlar açılamaz. Sunucu anahtara erişebilir. Uygulama ve kullanıcı adları açık olarak tutulur. Uygulama boş parolalı bağlantıları ve root hesabını kabul etmez.
6. Apache ile [PassHolder](http://localhost/PassHolder/) adresini açın. PHP geliştirme sunucusu için proje dizininde `php -S 127.0.0.1:8000 router.php` çalıştırın. VS Code PHP Server kullanıyorsanız `phpserver.router` ayarında bu dosyanın tam yolunu seçip sunucuyu yeniden başlatın. PHP geliştirme sunucusu Apache .htaccess kurallarını uygulamaz.

## Configuration

config.php ve vendor Git kapsamı dışındadır. Varsayılan `local_only` ayarı yalnızca yerel bağlantıları kabul eder. Geliştirme sunucusunu internete açmayın. Uygulamaya ayrı bir MariaDB hesabı verin. users için SELECT, INSERT(email,password_hash), UPDATE(password_hash,session_version,reset_hash,reset_until,verified_at), hashes ve vault_items için SELECT/INSERT/UPDATE/DELETE, attempts ve events için SELECT/INSERT yeterlidir.

## Gmail SMTP Setup

1. Gönderici hesabında iki adımlı doğrulamayı etkinleştirin. Hesabınız destekliyorsa [Google uygulama parolası](https://myaccount.google.com/apppasswords) oluşturun.
2. Özel ayarlar dosyasında smtp_user alanına Gmail adresini, smtp_password alanına uygulama parolasını yazın. Normal hesap parolanızı kullanmayın.
3. `php smtp-check.php` ile bağlantıyı ve oturum açmayı e-posta göndermeden kontrol edin. PHPMailer smtp.gmail.com üzerinden STARTTLS ve 587 numaralı portu kullanır.
4. Hesabım → E-postamı doğrula → Kod gönder adımlarını izleyin. Kodu aynı tarayıcıda girin. Parola kurtarma için çıkış yapıp Parolamı unuttum sayfasını kullanın.

## Usage

Girişten sonra Parolalarım ekranında Parola ekle düğmesine basın. Uygulamayı seçin veya adını yazın. Hesabınızı girip bir parola üretin ya da mevcut parolanızı kaydedin. Yıldızla favorilerinizi seçebilir, uygulama ve hesap adıyla arama yapabilirsiniz. Dosya hashleme sayfasında dosya ve algoritma seçin. Başlık girip kaydedin. Arşivde aratın, başlığını değiştirin veya silin. Karşılaştırma için bağımsız bir kaynaktan aldığınız özeti kullanın. Yönetim sayfası yalnızca veritabanında admin rolü atanmış hesaplarda görünür.

## Testing

Yerel XAMPP testlerinde kayıt, giriş, üç özet uzunluğunda CRUD, parola değişimi, çıkış, test koduyla sıfırlama ve yönetim görünümü çalıştı. JavaScript hash sonuçları bağımsız SHA hesapları ile karşılaştırıldı. Chrome'da giriş ekranı ve tema kalıcılığı kontrol edildi. Gmail STARTTLS bağlantısı kuruldu. Gerçek Gmail teslimatı doğrulanmadı.

## Known Limitations

- Çöp kutusu otomatik boşaltılmaz. Kalıcı silme işlemi uygulama üzerinden geri alınamaz.
- Kasa sunucu tarafında şifrelenir. Sunucu anahtarına ve veritabanına erişimi olan biri kayıtları çözebilir. Sunum hesaplarını ve yerel geliştirme sunucusunu gerçek parolalarla kullanmayın.

- E-posta doğrulaması isteğe bağlıdır. SMTP bilgileri yoksa kod gönderimi kullanılamaz.
- İletiler eşzamanlı gönderilir. Genel sıfırlama yanıtına rağmen yanıt süreleri değişebilir.
- Sunucu istemciden gelen hash değerini yeniden hesaplamaz. Özet eşleşmesi tek başına dosyanın kaynağını doğrulamaz.
- Yerel ders projesidir. Canlı ortam için HTTPS, web kökü dışında yapılandırma, olay saklama politikası ve bağımsız güvenlik değerlendirmesi gerekir.

## Roadmap

Asenkron e-posta kuyruğu, büyük arşivler için sayfalama ve otomatik tarayıcı testleri.

## Developer

Haktan Yürür · [Xavnetex](https://github.com/Xavnetex)
