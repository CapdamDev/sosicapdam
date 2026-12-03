# Despliegue en producción

Guía para instalar **Soporte Sistemas CAPDAM** en un servidor Ubuntu/Debian con Apache, MySQL y HTTPS (Let's Encrypt). Servidor previsto: `187.218.240.83`.

En los ejemplos, `soporte.tudominio` es el dominio que apuntará al servidor: reemplázalo en todos los comandos.

## Antes de empezar

1. **Dominio.** Let's Encrypt emite certificados para nombres de dominio, no para una IP sola. Crea un registro DNS tipo **A** `soporte.tudominio → 187.218.240.83` y confirma que resuelve (`dig +short soporte.tudominio`) antes de pedir el certificado.
2. **Alcance de red para ping.** Las funciones de *Ping* y *Escanear red* se ejecutan desde el servidor. Si el servidor no está dentro de la red de CAPDAM (o conectado por VPN), no alcanzará `10.9.1.x` y todos los equipos aparecerán como "no responde". El resto del sistema funciona igual.
3. **Puertos.** Abiertos 80 y 443 (el 80 lo necesita certbot y la redirección a HTTPS). MySQL (3306) **no** debe quedar expuesto a internet.

## 1. Paquetes del sistema

PHP 8.3 o superior con las extensiones `intl`, `mbstring`, `zip`, `gd`, `pdo_mysql`, `xml`, `curl`. Ajusta `8.3` a la versión disponible en tu distribución (`apt-cache policy php`).

```sh
sudo apt update
sudo apt install -y apache2 mysql-server git unzip iputils-ping certbot python3-certbot-apache \
  php8.3-fpm php8.3-cli php8.3-intl php8.3-mbstring php8.3-zip php8.3-gd php8.3-mysql php8.3-xml php8.3-curl

# Composer
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer

# Apache con PHP-FPM
sudo a2enmod rewrite ssl headers proxy_fcgi setenvif
sudo a2enconf php8.3-fpm
```

## 2. Base de datos

```sh
sudo mysql
```
```sql
CREATE DATABASE sosicapdam CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'sosicapdam'@'localhost' IDENTIFIED BY 'UNA-CONTRASEÑA-FUERTE';
GRANT ALL PRIVILEGES ON sosicapdam.* TO 'sosicapdam'@'localhost';
FLUSH PRIVILEGES;
```

> `docker-compose.yml` y sus contraseñas son solo para desarrollo local. En producción se usa el MySQL del servidor.

## 3. Código y configuración

```sh
cd /var/www
sudo git clone https://github.com/CapdamDev/sosicapdam.git
sudo chown -R $USER:www-data sosicapdam
cd sosicapdam

composer install --no-dev --optimize-autoloader   # también publica el CSS/JS de Filament
cp .env.example .env
php artisan key:generate
```

Edita `.env`:

```ini
APP_NAME="Soporte Sistemas CAPDAM"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://soporte.tudominio
APP_LOCALE=es

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sosicapdam
DB_USERNAME=sosicapdam
DB_PASSWORD=UNA-CONTRASEÑA-FUERTE

SESSION_SECURE_COOKIE=true
LOG_LEVEL=warning
```

> `APP_ENV=production` es importante: con él, el seeder **no** crea datos de ejemplo ni los usuarios de prueba.

Instala la base de datos, cachea la configuración y da permisos de escritura:

```sh
php artisan migrate --seed --force
php artisan optimize
php artisan filament:optimize

sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

## 4. Apache

Crea `/etc/apache2/sites-available/sosicapdam.conf`:

```apache
<VirtualHost *:80>
    ServerName soporte.tudominio
    DocumentRoot /var/www/sosicapdam/public

    <Directory /var/www/sosicapdam/public>
        AllowOverride All
        Require all granted
        # Opcional: permitir solo la red de CAPDAM
        # Require ip 10.9.1.0/24 IP-PUBLICA-DE-LA-OFICINA
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/sosicapdam-error.log
    CustomLog ${APACHE_LOG_DIR}/sosicapdam-access.log combined
</VirtualHost>
```

```sh
sudo a2ensite sosicapdam
sudo a2dissite 000-default
sudo apache2ctl configtest && sudo systemctl reload apache2
```

Comprueba que `http://soporte.tudominio` muestra la pantalla de acceso antes de seguir.

## 5. HTTPS

```sh
sudo certbot --apache -d soporte.tudominio
```

Certbot crea el sitio en el puerto 443, instala el certificado y agrega la redirección HTTP → HTTPS. La renovación es automática; para comprobarla:

```sh
sudo certbot renew --dry-run
```

Opcional, después de verificar que HTTPS funciona: agrega HSTS dentro del `<VirtualHost *:443>` que generó certbot (`sosicapdam-le-ssl.conf`):

```apache
Header always set Strict-Transport-Security "max-age=31536000"
```

## 6. Primer acceso

1. Entra a `https://soporte.tudominio` con `admin@capdam.local` / `password`.
2. **Cambia la contraseña de inmediato**: *Administración › Usuarios › Administrador*. Cambia también el correo a uno real.
3. Crea las cuentas del equipo de Sistemas y asígnales rol (`Técnico` o `Consulta`).
4. Importa el inventario: *Inventario › Equipos › Importar desde GLPI*, sube el CSV, revisa la vista previa y confirma. Desde la terminal también se puede:
   ```sh
   php artisan inventory:import-glpi /ruta/glpi_inventory.csv --dry-run   # solo vista previa
   php artisan inventory:import-glpi /ruta/glpi_inventory.csv
   ```
5. En *Red › Redes*, abre la red importada y captura su **puerta de enlace** (la importación no la conoce).

Para comprobar que el servidor puede hacer ping a la red de CAPDAM:

```sh
sudo -u www-data ping -c 1 10.9.1.1
```

## Actualizar a una nueva versión

```sh
cd /var/www/sosicapdam
php artisan down
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan filament:optimize
php artisan up
```

Si se agregaron permisos nuevos en `app/Support/Permissions.php`, vuelve a correr el seeder de roles. Es seguro: no quita permisos asignados desde el panel.

```sh
php artisan db:seed --class=RolesAndPermissionsSeeder --force
```

## Respaldos

Respaldo diario de la base de datos a las 2:00, conservando 30 días (`sudo crontab -e`):

```cron
0 2 * * * mysqldump --single-transaction sosicapdam | gzip > /var/backups/sosicapdam-$(date +\%F).sql.gz && find /var/backups -name 'sosicapdam-*.sql.gz' -mtime +30 -delete
```

Guarda una copia de `.env` fuera del servidor: sin su `APP_KEY` las sesiones y datos cifrados no se pueden recuperar.

## Problemas comunes

| Síntoma | Causa probable |
|---|---|
| Error 500 sin detalle | Revisa `storage/logs/laravel.log` y `/var/log/apache2/sosicapdam-error.log`. Suele ser permisos de `storage/` o `.env` incompleto. |
| 404 en todo menos la portada | Falta `a2enmod rewrite` o `AllowOverride All`. |
| Panel sin estilos | `APP_URL` no coincide con el dominio, o `composer install` no corrió completo (vuelve a correr `php artisan filament:upgrade`). |
| Cambios en `.env` no se aplican | La configuración está cacheada: `php artisan optimize`. |
| Ping siempre "no responde" | El servidor no alcanza la red de CAPDAM, o los equipos bloquean ICMP en su firewall. |
| Subir el CSV falla | Revisa `upload_max_filesize` y `post_max_size` en `/etc/php/8.3/fpm/php.ini` (mínimo 5M) y reinicia `php8.3-fpm`. |

## Si el servidor es Rocky Linux / RHEL

Los pasos son los mismos con estas diferencias: Apache es `httpd`, el sitio va en `/etc/httpd/conf.d/sosicapdam.conf`, el usuario es `apache` en lugar de `www-data`, y con SELinux activo hace falta:

```sh
sudo setsebool -P httpd_can_network_connect_db 1
sudo chcon -R -t httpd_sys_rw_content_t storage bootstrap/cache
```
