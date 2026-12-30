#!/usr/bin/env bash
# Memasang atau memperbarui Vocably di server cPanel. Jalankan dari Terminal cPanel:
#   bash deploy/pasang.sh
# Password dan kunci API diketik langsung di Terminal dan hanya disimpan di file .env.
set -euo pipefail
cd "$(dirname "$0")/.."

gagal() { echo "GAGAL: $*" >&2; exit 1; }

PHP=""
for calon in "${PHP_BIN:-}" /opt/cpanel/ea-php84/root/usr/bin/php /opt/alt/php84/usr/bin/php /usr/local/bin/ea-php84 php; do
    [ -n "$calon" ] && command -v "$calon" >/dev/null 2>&1 || continue
    if "$calon" -r 'exit(PHP_VERSION_ID >= 80300 && PHP_SAPI === "cli" ? 0 : 1);' 2>/dev/null; then PHP="$calon"; break; fi
done
[ -n "$PHP" ] || gagal "PHP 8.3 ke atas tidak ditemukan. Pasang PHP 8.4 lewat cPanel, atau jalankan: PHP_BIN=/lokasi/php bash deploy/pasang.sh"
echo "PHP: $PHP ($("$PHP" -r 'echo PHP_VERSION;'))"

KURANG=$("$PHP" -r 'echo implode(" ", array_filter(["ctype","curl","dom","fileinfo","filter","iconv","mbstring","openssl","pdo_mysql","session","tokenizer"], fn ($e) => ! extension_loaded($e)));')
[ -z "$KURANG" ] || gagal "Ekstensi PHP belum aktif: $KURANG. Aktifkan di cPanel, lalu jalankan lagi."

if [ ! -f composer.phar ]; then
    echo "Mengunduh Composer.."
    "$PHP" -r 'copy("https://getcomposer.org/installer", "composer-setup.php") || exit(1);' || gagal "Composer tidak bisa diunduh."
    RESMI=$("$PHP" -r 'echo trim(file_get_contents("https://composer.github.io/installer.sig"));')
    NYATA=$("$PHP" -r 'echo hash_file("sha384", "composer-setup.php");')
    if [ -z "$RESMI" ] || [ "$RESMI" != "$NYATA" ]; then rm -f composer-setup.php; gagal "Tanda tangan Composer tidak cocok."; fi
    "$PHP" composer-setup.php --quiet
    rm -f composer-setup.php
fi
"$PHP" composer.phar install --no-dev --optimize-autoloader --no-interaction --no-progress

if [ ! -f .env ]; then
    echo
    echo "Isi data berikut. Password dan kunci API tidak tampil saat diketik."
    read -rp "Alamat aplikasi [https://vocably.speakverse.id]: " V_URL
    read -rp "Nama database: " V_DB
    read -rp "User database: " V_USER
    read -rsp "Password database: " V_PASS; echo
    read -rsp "Kunci API AI: " V_KEY; echo
    export V_URL="${V_URL:-https://vocably.speakverse.id}" V_DB V_USER V_PASS V_KEY
    "$PHP" -r '
        try { new PDO("mysql:host=localhost;dbname=".getenv("V_DB"), getenv("V_USER"), getenv("V_PASS")); }
        catch (Throwable $e) { fwrite(STDERR, $e->getMessage()."\n"); exit(1); }' || gagal "Database tidak bisa dibuka. Periksa nama, user, password, dan izin user. File .env belum dibuat."
    (umask 077; "$PHP" -r '
        $isi = file_get_contents(".env.example");
        $nilai = ["APP_ENV" => "production", "APP_DEBUG" => "false", "LOG_LEVEL" => "warning",
            "APP_URL" => getenv("V_URL"), "SESSION_SECURE_COOKIE" => str_starts_with(getenv("V_URL"), "https://") ? "true" : "false",
            "DB_HOST" => "localhost", "DB_DATABASE" => getenv("V_DB"), "DB_USERNAME" => getenv("V_USER"),
            "DB_PASSWORD" => getenv("V_PASS"), "OPENAI_API_KEY" => getenv("V_KEY")];
        foreach ($nilai as $nama => $v) {
            $v = in_array($v, ["true", "false"], true) ? $v : "\x22".addcslashes($v, "\\\x22\x24")."\x22";
            $isi = preg_replace_callback("/^".$nama."=.*$/m", fn () => $nama."=".$v, $isi);
        }
        file_put_contents(".env", $isi) || exit(1);')
    unset V_PASS V_KEY
    "$PHP" artisan key:generate --force
    BARU=1
fi

"$PHP" artisan config:clear
if [ -n "${BARU:-}" ] || [ "${1:-}" = "--isi-kata" ]; then
    "$PHP" artisan migrate --seed --force
else
    "$PHP" artisan migrate --force
fi
"$PHP" artisan optimize

echo
echo "Selesai. Document root domain harus mengarah ke: $(pwd)/public"
echo "Kode untuk mendaftar sebagai guru: $PHP artisan vocably:kode-guru"
