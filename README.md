# PassHolder

Güvenlik odaklı PHP 8.2+, MySQL/MariaDB ve JavaScript öğrenci projesi. Güçlü parola üretimi, hashlenmiş giriş, Gmail üzerinden parola sıfırlama, dinamik karşılama ve kişisel SHA-256 dosya arşivi.

## Kurulum (XAMPP)
1. `git clone https://github.com/Xavnetex/PassHolder.git` komutuyla projeyi `C:\xampp\htdocs` altında indirin.
2. Apache ve MySQL'i başlatın. phpMyAdmin üzerinden `schema.sql` dosyasını içe aktarın.
3. `config.example.php` dosyasını `config.php` olarak kopyalayın. Yerel DB bilgilerini düzenleyin.
4. Proje dizininde `composer install` çalıştırın. Gmail hesabında iki adımlı doğrulama ve uygulama parolası oluşturun; SMTP alanlarına girin. Port 587 kullanılmaktadır.
5. `http://localhost/PassHolder/` adresinden kayıt olun ve giriş yapın. Demo için yalnızca test hesabı kullanın.
6. İsteğe bağlı yönetici: SQL üzerinden test hesabının `role` alanını `admin` yapın.

## Güvenlik
- Parolalar `password_hash` ile saklanır, `password_verify` ile doğrulanır. Admin paneli parola/hash göstermez. Tam sunucu yetkisine sahip yöneticilere karşı mutlak gizlilik garanti edilmez.
- Reset kodları hashlenir, 10 dakika geçerlidir ve tek kullanımlıktır. Reset mevcut oturumları iptal eder.
- PDO prepared statements, CSRF, HTML escape, oturum yenileme, 30 dakika zaman aşımı ve deneme sınırları.
- Dosya SHA-256 değeri tarayıcıda hesaplanır; içerik yüklenmez. Dosya adı ve digest saklanır; sunucu dosyanın digestini bağımsız doğrulamaz.
- Hash arşivinde CRUD; localStorage yalnızca tema tercihi için kullanılır.
- `config.php`, `.env`, gerçek kullanıcı verileri ve SMTP bilgileri depoya eklenmemelidir.

## Test ve dağıtım
Kayıt, yanlış/doğru parola, çıkış, hash CRUD, tema kalıcılığı, sıfırlama kodunun süresi ve tekrar kullanımı test edilmelidir. Gmail ve MySQL uçtan uca testleri henüz doğrulanmadı. GitHub Pages PHP çalıştırmaz. Üretim için HTTPS, web kökü dışında yapılandırma, ayrı sınırlı DB hesabı, e-posta sahipliği doğrulaması, deneme kayıtlarının düzenli temizlenmesi ve güvenlik denetimi gerekir. Bu proje üçüncü taraf parolalarını saklayan bir parola kasası değildir.
