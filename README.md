# Soporte de Sistemas CAPDAM

Sistema de soporte del departamento de Sistemas de CAPDAM, hecho con Laravel 13 y Filament 5.

## Direcciones

| URL | Para | Uso |
|---|---|---|
| https://soporte.capdam.gob.mx/ | Todo el personal (sin cuenta) | Reportar un problema y recibir un folio |
| https://soporte.capdam.gob.mx/consultar | Todo el personal (sin cuenta) | Consultar el estado de un folio |
| https://soporte.capdam.gob.mx/register | Personal (opcional) | Crear una cuenta para seguir sus reportes |
| https://soporte.capdam.gob.mx/login | Personal con cuenta | Iniciar sesión |
| https://soporte.capdam.gob.mx/mis-tickets | Personal con cuenta | Historial de sus reportes en tiempo real, con avisos. *Agregar ticket* suma un reporte anterior con su folio y código de acceso |
| https://soporte.capdam.gob.mx/admin | Equipo de Sistemas | Panel: tickets, inventario, red, administración |

Todos inician sesión con su **usuario** (nombre de usuario) y contraseña; el correo es opcional y el sistema no envía correos. Las cuentas creadas en `/register` no tienen rol y no entran a `/admin`.

## Documentación

- [Guía para técnicos](docs/GUIA-TECNICOS.md): atender tickets, urgencias, historial por equipo y por persona, ayudar al personal, y qué mide cada reporte.
- [Despliegue en producción](DEPLOY.md): Docker, Apache, HTTPS, respaldos, actualización con `docker/deploy.sh`.
- [Historial de versiones](CHANGELOG.md).

## Módulos

- **Tickets de soporte**: el personal reporta problemas en `https://soporte.capdam.gob.mx/` sin iniciar sesión (Soporte general: internet, red empresarial, Empress System, AGUACOM, equipo; Software: programación, accesos, credenciales, contraseñas) y recibe un folio. Los técnicos ven los reportes en el panel, los clasifican por urgencia, los toman y los resuelven. Reciben una notificación en el panel por cada reporte nuevo. Cualquiera puede consultar el estado de un folio en `/consultar`; quien quiera, crea una cuenta opcional (`/register`) para ver su historial en "Mis tickets" y recibir avisos cuando su ticket cambia.
- **Reportes** (`/admin/reportes`, Jefe de Sistemas): semanal, quincenal, mensual, trimestral, anual o personalizado. Recibidos y resueltos, tiempos de espera, solución y atención (promedio y mediana), cumplimiento de metas por urgencia, ranking de técnicos, temas, áreas y equipos con más reportes, horas pico y exportación a CSV. Definiciones en la [guía](docs/GUIA-TECNICOS.md#reportes-jefe-de-sistemas).
- **Organización**: catálogo de Direcciones y sus Departamentos, usado en el formulario de tickets y en el inventario.
- **Correos**: cuentas de correo (Hostinger) y las personas que usan cada una; una cuenta compartida tiene varias. Porcentaje de buzón lleno capturado de Hostinger, alerta desde el 80 %, y bitácora de respaldos manuales.
- **Inventario de equipos**: PCs, laptops, impresoras, servidores y equipo de red, con especificaciones, sede, departamento, responsable, garantía y las IPs asignadas.
- **Importación desde GLPI**: botón *Importar desde GLPI* en Equipos (sube el CSV, revisa la vista previa y confirma) o `php artisan inventory:import-glpi archivo.csv --dry-run`. Se puede repetir con exportaciones nuevas: actualiza en vez de duplicar.
- **Redes y direcciones IP**: segmentos con VLAN, puerta de enlace y DNS; pool de IPs por red (disponible / asignada / reservada); siguiente IP libre; ping individual, por lote o escaneo de toda la red para detectar IPs en uso no documentadas.
- **Calculadora de redes**: máscara, wildcard, broadcast, rango de hosts, división en subredes, máscara sugerida por número de hosts y verificación de una IP contra las redes registradas.
- **Usuarios y roles**: inicio de sesión con nombre de usuario (correo opcional). Roles `Administrador`, `Técnico` (opera todo menos usuarios y roles) y `Consulta` (solo lectura + calculadora). Los permisos se editan desde el panel.

## Instalación local

Requisitos: PHP 8.3+ y Composer. Docker se usa para MySQL.

```sh
composer install
cp .env.example .env && php artisan key:generate
docker compose up -d
php artisan migrate --seed
php artisan serve
```

Entra a http://localhost:8000/admin con el usuario `admin` y la contraseña `password` (cámbiala). Con `APP_ENV=local`, el seeder también crea datos de ejemplo y los usuarios `tecnico`, `tecnico2` y `consulta` (contraseña `password`).

> Las funciones de ping usan el comando `ping` del servidor: solo alcanzan los hosts visibles desde esa máquina, y un equipo que bloquea ICMP aparece como "no responde".

## Pruebas

```sh
docker exec sosicapdam_db mysql -uroot -proot -e "CREATE DATABASE IF NOT EXISTS sosicapdam_test; GRANT ALL ON sosicapdam_test.* TO 'sosicapdam'@'%';"
php artisan test
```

## Producción

Ver [DEPLOY.md](DEPLOY.md). Las mismas rutas existen en local: http://localhost:8000/, `/consultar`, `/register`, `/mis-tickets` y `/admin`.
