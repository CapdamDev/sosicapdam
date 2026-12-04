# Despliegue en producción

**Soporte Sistemas CAPDAM** en `https://soporte.capdam.gob.mx` (servidor `187.218.240.83`).

La aplicación corre en **Docker**: PHP 8.5 + Apache en un contenedor y MySQL en otro. El servidor solo necesita Docker y el Apache del sistema, que funciona como proxy con HTTPS (Let's Encrypt). **No hace falta instalar PHP ni Composer en el servidor**, y la versión de PHP del sistema no importa.

```
Internet ──HTTPS──> Cloudflare (proxy) ──HTTPS──> Apache del servidor (certbot, :80/:443)
                         │ proxy
                         ▼
                    127.0.0.1:8092 ── contenedor app (PHP 8.5 + Apache)
                                            │
                                      contenedor db (MySQL 8.4, sin puertos expuestos)
```

## Antes de empezar

1. **DNS.** Registro **A** `soporte.capdam.gob.mx → 187.218.240.83` en Cloudflare. Con el proxy activo (nube naranja), `dig` responde IPs de Cloudflare, no la del servidor: es normal. Ver [HTTPS con Cloudflare](#5-https-con-cloudflare).
2. **Servidor compartido.** El servidor aloja otros sitios (transparencia, recapdam, declaranet, GLPI...). Este despliegue solo **agrega** un sitio de Apache y un proyecto de Docker; no deshabilites sitios ni cambies puertos existentes. Puertos ya ocupados: 8080 (GLPI), 8083, 8090, 8091, 8095, 3306, 3307. Esta app usa **8092**, solo en `127.0.0.1`.
3. **Ping a la red de CAPDAM.** *Ping* y *Escanear red* se ejecutan desde el servidor. Si no está dentro de la red de CAPDAM (o por VPN), no alcanza `10.9.1.x` y todo aparecerá como "no responde". El resto del sistema funciona igual.

## 1. Docker y Apache en el servidor (Ubuntu)

En `187.218.240.83` ya están instalados Docker, Apache con `proxy`, `proxy_http`, `headers` y `ssl`, y certbot: sáltate este paso. Para un servidor nuevo:

```sh
# Docker Engine + plugin compose
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker $USER      # cierra sesión y vuelve a entrar para que aplique

# Apache como proxy + certbot
sudo apt install -y apache2 certbot python3-certbot-apache
sudo a2enmod proxy proxy_http headers ssl rewrite
```

## 2. Código y configuración

```sh
sudo mkdir -p /var/www/sosicapdam
sudo chown $USER:$USER /var/www/sosicapdam
git clone https://github.com/CapdamDev/sosicapdam.git /var/www/sosicapdam
cd /var/www/sosicapdam

cp .env.production.example .env
chmod 600 .env
```

> Si ya clonaste con `sudo` en otra carpeta y `cp` falla con *Permission denied*, la carpeta es de root: `sudo chown -R $USER:$USER <carpeta>`.

Genera la clave de la aplicación con la misma imagen (no necesita PHP en el servidor):

```sh
docker compose -f docker-compose.prod.yml build
docker run --rm --entrypoint php sosicapdam:latest artisan key:generate --show
```

Edita `.env` y completa:

```ini
APP_KEY=base64:...                 # la que imprimió el comando anterior
DB_PASSWORD=UNA-CONTRASEÑA-FUERTE
DB_ROOT_PASSWORD=OTRA-CONTRASEÑA-FUERTE
```

`APP_URL` ya viene como `https://soporte.capdam.gob.mx` y `DB_HOST=db` apunta al contenedor de MySQL: no los cambies.

## 3. Levantar los contenedores

```sh
docker compose -f docker-compose.prod.yml up -d
docker compose -f docker-compose.prod.yml logs -f app     # Ctrl+C para salir
```

Al arrancar, el contenedor corre las migraciones y cachea la configuración. Espera a ver `resuming normal operations` en el log.

Solo la primera vez, crea los roles y el usuario administrador:

```sh
docker compose -f docker-compose.prod.yml exec app php artisan db:seed --force
```

Con `APP_ENV=production` el seeder **no** crea datos ni usuarios de ejemplo.

Comprueba que responde localmente:

```sh
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8092/up     # 200
```

## 4. Apache como proxy

```sh
sudo cp docker/apache/soporte.capdam.gob.mx.conf /etc/apache2/sites-available/
sudo a2ensite soporte.capdam.gob.mx
sudo apache2ctl configtest && sudo systemctl reload apache2    # configtest primero: un error tumbaría todos los sitios
```

`http://soporte.capdam.gob.mx` ya debe mostrar la pantalla de acceso (todavía sin HTTPS).

Para permitir solo las redes de CAPDAM, descomenta el bloque `<Location />` del archivo y pon la IP pública de la oficina.

## 5. HTTPS con Cloudflare

El dominio pasa por el proxy de Cloudflare. El certificado de Let's Encrypt va en Apache y Cloudflare se conecta al servidor por HTTPS validándolo (modo **Full (strict)**).

1. En Cloudflare › DNS, pon el registro `soporte` en **DNS only** (nube gris) y espera a que `dig +short soporte.capdam.gob.mx` responda `187.218.240.83`.
2. Pide el certificado:
   ```sh
   sudo certbot --apache -d soporte.capdam.gob.mx
   ```
   Certbot crea el sitio `:443` con el certificado y redirige HTTP → HTTPS.
3. Vuelve a activar el proxy (nube naranja).
4. En Cloudflare › SSL/TLS el modo debe ser **Full (strict)**. Es una opción de toda la zona `capdam.gob.mx`: si otro sitio no tiene certificado válido, en lugar de cambiarla crea una *Configuration Rule* solo para `soporte.capdam.gob.mx` con SSL = Full (strict). **Nunca uses Flexible**: con la redirección de certbot provoca un bucle de redirecciones.

La renovación es automática y funciona aunque el proxy esté activo. Para probarla:

```sh
sudo certbot renew --dry-run
```

Opcional, una vez que HTTPS funcione: agrega HSTS dentro del `<VirtualHost *:443>` en `/etc/apache2/sites-available/soporte.capdam.gob.mx-le-ssl.conf` y recarga Apache:

```apache
Header always set Strict-Transport-Security "max-age=31536000"
```

## 6. Primer acceso

- `https://soporte.capdam.gob.mx/` es el **formulario público** para que el personal reporte problemas (sin cuenta).
- `https://soporte.capdam.gob.mx/admin` es el **panel** del equipo de Sistemas.
- Consulta de folios, cuentas opcionales y *Mis tickets*: ver la tabla de direcciones en [README.md](README.md#direcciones) y la [guía para técnicos](docs/GUIA-TECNICOS.md).

1. Entra a `https://soporte.capdam.gob.mx/admin` con el usuario `admin` y la contraseña `password`.
2. **Cambia la contraseña de inmediato**: *Administración › Usuarios*. Todos inician sesión con su nombre de usuario; el correo es opcional.
3. Crea las cuentas del equipo de Sistemas con rol `Técnico` o `Consulta`.
4. Importa el inventario: *Inventario › Equipos › Importar desde GLPI*. Sube el CSV, revisa la vista previa y confirma.
5. En *Red › Redes*, abre `10.9.1.0/24` y captura su **puerta de enlace** (la importación no la conoce).

Para comprobar que el contenedor alcanza la red de CAPDAM:

```sh
docker compose -f docker-compose.prod.yml exec -u www-data app ping -c 1 10.9.1.1
```

## Actualizar a una nueva versión

En el servidor, un solo comando:

```sh
/var/www/sosicapdam/docker/deploy.sh
```

O desde tu equipo:

```sh
ssh -p 50222 capdamredes@187.218.240.83 /var/www/sosicapdam/docker/deploy.sh
```

El script:

1. Se detiene si hay cambios hechos a mano en el servidor (se perderían).
2. Descarga los cambios de GitHub. Si no hay nada nuevo, termina sin tocar nada.
3. **Respalda la base de datos** con `docker/backup.sh`. Si el respaldo falla, no actualiza.
4. Actualiza el código y construye la imagen nueva mientras la anterior sigue atendiendo.
5. Reinicia el contenedor: corre las migraciones y actualiza los permisos de los roles (agrega los de módulos nuevos sin quitar los que se asignaron desde el panel).
6. Espera hasta 3 minutos a que responda y muestra la versión instalada.

Cada actualización queda registrada en `~/backups/sosicapdam/deploy.log`.

Opciones:

```sh
docker/deploy.sh v1.5.0     # instalar una versión concreta (por ejemplo, para regresar a la anterior)
docker/deploy.sh --force    # reconstruir aunque el código no haya cambiado
```

Si la aplicación no responde, el script muestra el log y el comando para volver a la versión anterior. Si la versión nueva ya había cambiado la base de datos, restaura también el respaldo que se hizo al inicio (ver [Restaurar un respaldo](#respaldos)).

### Versiones

La versión instalada aparece al pie del menú del panel (con el commit, por ejemplo `v1.6.0 · 746e10d`), al pie de las páginas públicas y en *Novedades* (enlace del pie del menú), que muestra el historial.

El historial está en [`CHANGELOG.md`](CHANGELOG.md) y cada versión tiene una etiqueta `vX.Y.Z` en git. Para publicar una versión (en tu equipo, no en el servidor):

1. Agrega al inicio de `CHANGELOG.md` la entrada `## [1.7.0] - AAAA-MM-DD` con los cambios, y haz commit en `main`.
2. `docker/release.sh 1.7.0`: comprueba que el CHANGELOG coincide, crea la etiqueta `v1.7.0` y la sube junto con `main`.
3. En el servidor: `docker/deploy.sh`.

Numeración: el último número sube con correcciones (1.6.1), el de en medio con funciones nuevas (1.7.0) y el primero con cambios grandes que rompen la forma de trabajar (2.0.0).

## Comandos útiles

```sh
DC="docker compose -f docker-compose.prod.yml"

$DC ps                                   # estado de los contenedores
$DC logs -f app                          # log de Apache/PHP
$DC exec app tail -f storage/logs/laravel.log
$DC exec app php artisan tinker          # consola de Laravel

# Importar GLPI desde la terminal
docker cp glpi_inventory.csv sosicapdam-prod-app-1:/tmp/glpi.csv
$DC exec app php artisan inventory:import-glpi /tmp/glpi.csv --dry-run
$DC exec app php artisan inventory:import-glpi /tmp/glpi.csv
```

En zsh usa una función en lugar de la variable: `dc() { docker compose -f docker-compose.prod.yml "$@"; }`.

## Respaldos

`docker/backup.sh` vuelca la base de datos con `mysqldump`, la comprime, verifica que el archivo sea válido y borra los respaldos de más de 30 días. Los guarda en `~/backups/sosicapdam/` del usuario que administra Docker (no necesita sudo).

En el servidor ya está programado a las 2:00 en el crontab de `capdamredes`:

```cron
0 2 * * * /var/www/sosicapdam/docker/backup.sh >> $HOME/backups/sosicapdam/backup.log 2>&1
```

Para instalarlo en otro servidor: `crontab -e` y pega esa línea. Para correrlo a mano y revisar el log:

```sh
/var/www/sosicapdam/docker/backup.sh
tail ~/backups/sosicapdam/backup.log
```

Restaurar un respaldo (el archivo ya incluye `CREATE DATABASE` y `USE`):

```sh
gunzip -c ~/backups/sosicapdam/sosicapdam-AAAA-MM-DD_HHMM.sql.gz \
  | docker compose -f docker-compose.prod.yml exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -u root'
```

Los respaldos quedan en el mismo servidor: cópialos periódicamente a otro lugar (otro servidor, NAS o nube) para protegerte de una falla del disco.

Guarda una copia de `.env` fuera del servidor: sin su `APP_KEY` no se pueden leer las sesiones ni los datos cifrados.

Los datos viven en los volúmenes de Docker `sosicapdam-prod_db` (MySQL) y `sosicapdam-prod_storage` (archivos y logs). **No uses `docker compose down -v`**: borra esos volúmenes.

## Problemas comunes

| Síntoma | Causa probable |
|---|---|
| `502 Bad Gateway` | El contenedor no está arriba o sigue migrando: `$DC ps` y `$DC logs app`. |
| El contenedor se reinicia en bucle | Falta `APP_KEY` en `.env`, o las contraseñas de MySQL no coinciden. Revisa `$DC logs app`. Si cambiaste `DB_PASSWORD` después del primer arranque, MySQL conserva la anterior: cámbiala dentro de MySQL o recrea el volumen (se pierden los datos). |
| Enlaces en `http://` o el panel sin estilos | Falta `RequestHeader set X-Forwarded-Proto` en Apache, o `APP_URL` no es `https://soporte.capdam.gob.mx`. |
| Cambios en `.env` no se aplican | Reinicia el contenedor: `$DC restart app`. |
| Ping siempre "no responde" | El servidor no alcanza la red de CAPDAM, o los equipos bloquean ICMP. |
| `cp: cannot create regular file '.env': Permission denied` | La carpeta del proyecto es de root: `sudo chown -R $USER:$USER /var/www/sosicapdam`. |
| `ERR_TOO_MANY_REDIRECTS` | Cloudflare está en modo Flexible. Cámbialo a Full (strict) para este hostname. |
| Error 526 de Cloudflare | El certificado del servidor no es válido o falta: revisa `sudo certbot certificates`. |
