# PassHolder

## Project Overview

PassHolder, İnternet Programcılığı II için geliştirilen bir PHP uygulamasıdır. Tarayıcıda parola üretir, dosya özetlerini karşılaştırır ve kullanıcıya özel bir hash arşivi tutar. Hesap parolaları geri okunamaz. Üretilen diğer parolalar arşivlenmez.

## Features

- Ayrı giriş, kayıt, kod isteme ve parola sıfırlama sayfaları
- Kişisel karşılama, kontrol paneli, hesap, e-posta doğrulama ve güvenlik ayarları
- 24 karakterli parola üretimi, gösterme, gizleme, kopyalama ve tahmini güç göstergesi
- Sürükle bırak ile en fazla 50 MB dosyada SHA-256, SHA-384 ve SHA-512
- Hash karşılaştırma, kişisel arşiv, arama, filtreleme, başlık değiştirme ve silme
- Yöneticiye özel istatistikler ve olay geçmişi
- Açık ve koyu tema, dar ekran düzeni ve azaltılmış hareket desteği

## Screenshots

Giriş sayfasındaki özgün vektör çizimi aşağıdadır. Canlı görünüm için [yerel uygulamayı](http://localhost/PassHolder/) açın.

<img src="assets/vault.svg" width="420" alt="PassHolder parmak izi ve kalkan çizimi">

## Technologies

PHP 8.2+, PDO MySQL, MariaDB 10.4, Apache 2.4, Composer, PHPMailer, JavaScript, Web Crypto API ve CSS.

## Security Architecture

- `bootstrap.php` oturumu, HTTP başlıklarını ve PDO bağlantısını başlatır. `q()` parametreli sorgu çalıştırır. `e()` kullanıcı verisini HTML çıktısında kaçışlar.
- `index.php` oturum sürümünü ve 30 dakikalık hareketsizlik sınırını denetler. Sayfaları role göre izin listesinden seçer. `actions.php` POST isteklerinde CSRF değerini kontrol eder ve arşiv sorgularını hesap kimliğiyle sınırlar.
- `encodeSecret()` destekleniyorsa Argon2id, aksi halde PHP varsayılanını kullanır. `password_verify()` parolayı saklanan hash ile karşılaştırır. Şifrelemeden farklı olarak geri çözme anahtarı yoktur.
- `rate()` kısa süreli veritabanı kilidiyle IP ve adres bazlı denemeleri sayar. Aynı adrese bir dakikada bir, 15 dakikada en fazla üç kod istenebilir.
- `mail.php` tek kullanımlık 16 haneli onaltılık kodu gönderir. Doğrulama kodunun hash değeri oturumda, sıfırlama kodununki veritabanında tutulur. İkisi de 10 dakika geçerlidir. Sıfırlama işlemi kodu temizler ve oturum sürümünü artırır.
- `assets/app.js` dosya içeriğini tarayıcıda işler. Arşive kaydederken sunucuya yalnızca dosya adı, başlık ve özet gider. localStorage yalnızca tema tercihini tutar.

## Database Structure

| Tablo | İçerik |
| --- | --- |
| users | E-posta, parola hash değeri, rol, doğrulama tarihi, oturum sürümü ve geçici sıfırlama bilgileri |
| hashes | Hesap kimliği, başlık, dosya adı, özet ve tarih |
| attempts | Deneme grubu ve zaman |
| events | Olay türü ve zaman. Parola ve kod içermez |

## Installation

1. Projeyi `C:\xampp\htdocs\PassHolder` dizinine koyun. Apache ve MySQL servislerini başlatın.
2. PHP için pdo_mysql, openssl ve mbstring desteğini kontrol edin. Apache mod_php, mod_rewrite ve AllowOverride All kullanır.
3. Proje dizininde `composer install` çalıştırın. Bağımlılık sürümleri composer.lock içinde sabitlenir.
4. Mevcut kurulumda önce yedek alın. phpMyAdmin üzerinden `schema.sql` dosyasını MariaDB'ye aktarın. Betik eski users tablosuna verified_at ekler ve digest kapasitesini genişletir.
5. Mevcut config.php dosyasını koruyun. İlk kurulumda config.example.php dosyasını config.php olarak kopyalayın ve yerel bilgileri girin.
6. [PassHolder](http://localhost/PassHolder/) adresini açın. VS Code PHP Server, Apache .htaccess kurallarını uygulamaz.

## Configuration

config.php ve vendor Git kapsamı dışındadır. Örnek root ayarı yalnızca yerel ilk kurulum içindir. Uygulamaya ayrı bir MariaDB hesabı verin. users için SELECT, INSERT(email,password_hash), UPDATE(password_hash,session_version,reset_hash,reset_until,verified_at), hashes için SELECT/INSERT/UPDATE/DELETE, attempts ve events için SELECT/INSERT yeterlidir.

## Gmail SMTP Setup

1. Gönderici hesabında iki adımlı doğrulamayı etkinleştirin. Hesabınız destekliyorsa [Google uygulama parolası](https://myaccount.google.com/apppasswords) oluşturun.
2. Yalnızca yerel config.php dosyasında smtp_user alanına Gmail adresini, smtp_password alanına uygulama parolasını yazın. Normal hesap parolanızı kullanmayın.
3. `php smtp-check.php` ile bağlantıyı ve oturum açmayı e-posta göndermeden kontrol edin. PHPMailer smtp.gmail.com üzerinden STARTTLS ve 587 numaralı portu kullanır.
4. Hesabım → E-postamı doğrula → Kod gönder adımlarını izleyin. Kodu aynı tarayıcıda girin. Parola kurtarma için çıkış yapıp Parolamı unuttum sayfasını kullanın.

## Usage

Kayıttan sonra giriş yapın. Karşılama ekranından panele geçin. Dosya hashleme sayfasında dosya ve algoritma seçin. Başlık girip kaydedin. Arşivde aratın, başlığını değiştirin veya silin. Karşılaştırma için bağımsız bir kaynaktan aldığınız özeti kullanın. Yönetim sayfası yalnızca veritabanında admin rolü atanmış hesaplarda görünür.

## Testing

Yerel XAMPP testlerinde kayıt, giriş, üç özet uzunluğunda CRUD, parola değişimi, çıkış, test koduyla sıfırlama ve yönetim görünümü çalıştı. JavaScript hash sonuçları bağımsız SHA hesapları ile karşılaştırıldı. Chrome'da giriş ekranı ve tema kalıcılığı kontrol edildi. Gmail STARTTLS bağlantısı kuruldu. Gerçek Gmail teslimatı doğrulanmadı.

## Known Limitations

- E-posta doğrulaması isteğe bağlıdır. SMTP bilgileri yoksa kod gönderimi kullanılamaz.
- İletiler eşzamanlı gönderilir. Genel sıfırlama yanıtına rağmen yanıt süreleri değişebilir.
- Sunucu istemciden gelen hash değerini yeniden hesaplamaz. Özet eşleşmesi tek başına dosyanın kaynağını doğrulamaz.
- Yerel ders projesidir. Canlı ortam için HTTPS, web kökü dışında yapılandırma, olay saklama politikası ve bağımsız güvenlik değerlendirmesi gerekir.

## Roadmap

Asenkron e-posta kuyruğu, büyük arşivler için sayfalama ve otomatik tarayıcı testleri.

## Developer

Haktan Yürür · [Xavnetex](https://github.com/Xavnetex)
