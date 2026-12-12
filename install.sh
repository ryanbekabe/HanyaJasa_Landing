#!/usr/bin/env bash
# Pemasang landing page HanyaJasa (hanyajasa.my.id): sudo bash install.sh
# Data layanan diambil dari API https://www.hanyajasa.com/api/layanan (lihat README).
set -euo pipefail
FQDN="${FQDN:-hanyajasa.my.id}"
WWW="www.$FQDN"
TUJUAN="/var/www/html/web/$FQDN"
CACHE=/var/cache/hanyajasa-landing
FPM="${FPM:-/run/php/php8.3-fpm.sock}"
DIR="$(cd "$(dirname "$0")" && pwd)"
[ "$(id -u)" = 0 ] || { echo "Jalankan dengan sudo."; exit 1; }
[ -S "$FPM" ] || { echo "Soket PHP-FPM $FPM tidak ada."; exit 1; }

echo "== Menyalin kode ke $TUJUAN"
install -d -m 755 "$TUJUAN"
rsync -a --delete --exclude='.git' "$DIR/lib" "$DIR/public" "$TUJUAN/"
chown -R root:root "$TUJUAN"
find "$TUJUAN" -type d -exec chmod 755 {} + && find "$TUJUAN" -type f -exec chmod 644 {} +

echo "== Folder cache"
install -d -m 750 -o www-data -g www-data "$CACHE"

echo "== Apache"
a2enmod -q proxy_fcgi headers rewrite ssl >/dev/null
tulis_vhost() { # $1 = dengan SSL (1/0)
  local situs="    DocumentRoot $TUJUAN/public
    DirectoryIndex index.php
    LimitRequestBody 1024
    <Directory $TUJUAN/public>
        Options -Indexes
        AllowOverride None
        Require method GET HEAD
        <FilesMatch \\.php\$>
            SetHandler \"proxy:unix:$FPM|fcgi://localhost/\"
        </FilesMatch>
    </Directory>
    <Directory $TUJUAN/public/aset>
        Header set Cache-Control \"public, max-age=2592000, immutable\"
    </Directory>
    Header always set X-Content-Type-Options \"nosniff\"
    Header always set Referrer-Policy \"strict-origin-when-cross-origin\"
    Header always set X-Frame-Options \"SAMEORIGIN\"
    Header always set Permissions-Policy \"camera=(), microphone=(), geolocation=()\"
    Header always set Content-Security-Policy \"default-src 'self'; img-src 'self' https://www.hanyajasa.com data:; script-src 'self'; style-src 'self'; connect-src 'none'; object-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'self'\"
    ErrorLog \${APACHE_LOG_DIR}/error-$FQDN.log
    CustomLog \${APACHE_LOG_DIR}/access-$FQDN.log combined"
  if [ "$1" = 1 ]; then
    cat <<E2
<VirtualHost *:80>
    ServerName $FQDN
    ServerAlias $WWW
    RewriteEngine on
    RewriteCond %{REQUEST_URI} !^/\.well-known/acme-challenge/
    RewriteRule ^ https://$FQDN%{REQUEST_URI} [END,NE,R=permanent]
</VirtualHost>
<IfModule mod_ssl.c>
<VirtualHost *:443>
    ServerName $WWW
    SSLCertificateFile /etc/letsencrypt/live/$FQDN/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/$FQDN/privkey.pem
    Include /etc/letsencrypt/options-ssl-apache.conf
    Redirect permanent / https://$FQDN/
</VirtualHost>
<VirtualHost *:443>
    ServerName $FQDN
$situs
    Header always set Strict-Transport-Security "max-age=31536000"
    SSLCertificateFile /etc/letsencrypt/live/$FQDN/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/$FQDN/privkey.pem
    Include /etc/letsencrypt/options-ssl-apache.conf
</VirtualHost>
</IfModule>
E2
  else
    printf '<VirtualHost *:80>\n    ServerName %s\n    ServerAlias %s\n%s\n</VirtualHost>\n' "$FQDN" "$WWW" "$situs"
  fi
}
VH=/etc/apache2/sites-available/$FQDN.conf
if [ ! -f "/etc/letsencrypt/live/$FQDN/fullchain.pem" ]; then
  tulis_vhost 0 > "$VH"
  a2ensite -q "$FQDN" >/dev/null
  apache2ctl configtest && systemctl reload apache2
  # certonly: certbot tidak mengubah vhost mana pun
  certbot certonly --apache -d "$FQDN" -d "$WWW" --non-interactive --agree-tos --register-unsafely-without-email
fi
tulis_vhost 1 > "$VH"
a2ensite -q "$FQDN" >/dev/null
apache2ctl configtest && systemctl reload apache2

echo "== Mengisi cache pertama"
curl -fsS -o /dev/null "https://$FQDN/" && echo "OK"
echo
echo "Selesai: https://$FQDN"
