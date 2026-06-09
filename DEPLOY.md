# Panduan Deploy — SiGuru Islam (VPS Sumopod)

Target: VPS Ubuntu/Debian dengan akses SSH root. Web stack: **Apache + mod_php + MySQL**.
Aplikasi akan disajikan di `https://DOMAIN/islamic-studies/` (tanpa ubah kode).

> Ganti `DOMAIN` dengan domain/subdomain kamu, dan `IP_VPS` dengan IP server Sumopod.

---

## 1. Masuk ke server

```bash
ssh root@IP_VPS
```

## 2. Pasang web server, PHP, MySQL

```bash
apt update && apt upgrade -y
apt install -y apache2 php php-mysql php-mbstring libapache2-mod-php mysql-server unzip
systemctl enable --now apache2 mysql
```

Cek PHP aktif:
```bash
php -v
```

## 3. Amankan MySQL & buat database

```bash
mysql_secure_installation     # set root password, jawab Y untuk sisanya
```

Lalu buat database + user khusus aplikasi (JANGAN pakai root untuk app):
```bash
mysql -u root -p
```
```sql
CREATE DATABASE siguru_islam CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'siguru_user'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_KUAT';
GRANT ALL PRIVILEGES ON siguru_islam.* TO 'siguru_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

## 4. Upload file aplikasi (via Git)

Project ini punya repo Git sendiri. Clone langsung di server:
```bash
cd /var/www/html
git clone https://github.com/USERNAME/REPO.git islamic-studies
```
> Ganti `USERNAME/REPO` sesuai repo GitHub kamu.

Hasil akhir: file berada di `/var/www/html/islamic-studies/` (ada folder `api/`, file `.html`, `setup.php`, dll).
Catatan: `api/config.php` TIDAK ikut ter-clone (sengaja di-`.gitignore` agar password tidak bocor) — dibuat di langkah berikutnya.

> Alternatif tanpa git: `scp -r "islamic studies"/* root@IP_VPS:/var/www/html/islamic-studies/` (jalankan di laptop).

## 5. Konfigurasi koneksi database

Buat `config.php` dari template, lalu isi kredensial asli:
```bash
cd /var/www/html/islamic-studies
cp api/config.example.php api/config.php
nano api/config.php
```
Sesuaikan:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'siguru_islam');
define('DB_USER', 'siguru_user');
define('DB_PASS', 'GANTI_PASSWORD_KUAT');   // sama dgn langkah 3
```

## 6. Import skema database

```bash
mysql -u siguru_user -p siguru_islam < /var/www/html/islamic-studies/islamic-studies-schema.sql
```

## 7. Set kepemilikan & izin file

```bash
chown -R www-data:www-data /var/www/html/islamic-studies
find /var/www/html/islamic-studies -type d -exec chmod 755 {} \;
find /var/www/html/islamic-studies -type f -exec chmod 644 {} \;
```

## 8. Konfigurasi Apache (virtual host)

```bash
nano /etc/apache2/sites-available/siguru.conf
```
Isi:
```apache
<VirtualHost *:80>
    ServerName DOMAIN
    DocumentRoot /var/www/html

    <Directory /var/www/html/islamic-studies>
        Options -Indexes
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog  ${APACHE_LOG_DIR}/siguru_error.log
    CustomLog ${APACHE_LOG_DIR}/siguru_access.log combined
</VirtualHost>
```
Aktifkan:
```bash
a2dissite 000-default.conf
a2ensite siguru.conf
apache2ctl configtest && systemctl reload apache2
```

> Arahkan dulu DNS domain (A record) ke `IP_VPS` lewat panel domain kamu.

## 9. Pasang HTTPS (wajib — cookie sesi butuh `secure`)

```bash
apt install -y certbot python3-certbot-apache
certbot --apache -d DOMAIN
```
Certbot otomatis bikin vhost :443 + redirect HTTP→HTTPS. Cookie sesi otomatis jadi `secure` karena `isHttps()` mendeteksi HTTPS.

## 10. Buat akun supervisor pertama

1. Ganti dulu kunci setup di `setup.php` (konstanta `SETUP_KEY`):
   ```bash
   nano /var/www/html/islamic-studies/setup.php
   ```
2. Buka di browser: `https://DOMAIN/islamic-studies/setup.php`
3. Isi form (pakai kunci yang baru) → buat akun supervisor.

## 11. ⚠️ Bersih-bersih setelah berhasil

```bash
rm /var/www/html/islamic-studies/setup.php
rm /var/www/html/islamic-studies/islamic-studies-schema.sql   # opsional, sudah diimport
```
> setup.php sudah otomatis terkunci setelah supervisor dibuat, tapi tetap hapus untuk kebersihan.

## 12. Selesai — uji coba

Buka `https://DOMAIN/islamic-studies/islamic-studies-login.html`, login dengan akun supervisor, lalu buat akun guru dari dalam aplikasi.

---

## Catatan

- **Mau di root domain** (`https://DOMAIN/` tanpa `/islamic-studies`)? Taruh file langsung di `/var/www/html/`, lalu di `islamic-studies-api.js` ubah `const BASE_URL = ''`.
- **Firewall**: kalau pakai UFW, buka port web — `ufw allow 'Apache Full' && ufw allow OpenSSH && ufw enable`.
- **Backup DB rutin**: `mysqldump -u siguru_user -p siguru_islam > backup_$(date +%F).sql`.
- **Jangan commit `api/config.php` berisi password asli** ke Git publik.
