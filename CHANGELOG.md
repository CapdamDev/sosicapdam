# Historial de versiones

Cada versión tiene su etiqueta `vX.Y.Z` en git. El sistema muestra la versión actual al pie del menú del panel y la lista completa en *Novedades*.

## [1.8.0] - 2026-12-04

- **Control de correos** (*Inventario › Correos*): cuentas de correo y las personas que usan cada una; una cuenta compartida puede tener varias.
- Porcentaje de buzón lleno, copiado de la barra de Hostinger con *Actualizar uso*. Alerta desde el 80 % (amarillo) y el 90 % (rojo) en el menú y en el Escritorio.
- *Registrar respaldo*: bitácora de respaldos manuales con uso antes y después, ubicación y quién lo hizo.
- Búsqueda de cuentas por correo o por nombre de la persona.

## [1.7.0] - 2026-12-04

- **Inicio de sesión con nombre de usuario** en el panel y en las cuentas del personal. El correo pasa a ser opcional (el sistema no envía correos); quien lo tenga puede usarlo para entrar.
- Los usuarios existentes recibieron como usuario la parte de su correo antes de la "@" (con un número si se repetía).
- *Usuarios* muestra y busca por usuario, nombre y apellidos.

## [1.6.0] - 2026-12-03

- **Reportes para el Jefe de Sistemas** (*Soporte › Reportes*): semanal, quincenal, mensual, trimestral, anual o personalizado, comparado con el periodo anterior.
- Tiempos de espera, solución y atención (promedio y mediana), cumplimiento de metas por urgencia, ranking de técnicos, temas, áreas y equipos con más reportes, horas pico, abiertos más antiguos y exportación a CSV.
- Nuevo permiso *Tickets: reportes y métricas* (solo Administrador por omisión).
- Las horas se muestran en hora local (antes en UTC, 6 horas adelantadas).
- La versión del sistema aparece en el panel y en las páginas públicas; página *Novedades*.
- Script de actualización en producción (`docker/deploy.sh`): respaldo, actualización y verificación.

## [1.5.0] - 2026-12-03

- *Mis tickets › Agregar ticket*: agrega a tu cuenta un reporte anterior con su folio y su código de acceso.
- Cada ticket tiene un código de acceso privado; los técnicos lo ven en el ticket y pueden ligar la cuenta del reportante.

## [1.4.0] - 2026-12-03

- Consulta de folios sin cuenta (`/consultar`): solo estado, tema y fechas.
- Cuentas opcionales para el personal (`/register`, `/login`): *Mis tickets* en tiempo real y avisos cuando cambia su ticket.
- Guía para técnicos y direcciones del sistema en la documentación.

## [1.3.0] - 2026-12-03

- Historial de tickets en cada equipo y número de tickets en la lista de Equipos.
- La búsqueda de tickets encuentra también por el Responsable, nombre, inventario o serie del equipo.
- Un ticket se liga al equipo cuyo Responsable coincide con el nombre de quien reporta.

## [1.2.0] - 2026-12-03

- Catálogo de Direcciones; cada Departamento pertenece a una Dirección.
- El formulario de tickets pide la Dirección y después solo sus departamentos.

## [1.1.0] - 2026-12-03

- Tickets de soporte: formulario público sin cuenta (Soporte general y Software) con folio.
- Los técnicos clasifican la urgencia, toman y resuelven tickets, con notificación de reportes nuevos.

## [1.0.0] - 2026-12-03

- Inventario de equipos con sede, responsable e IPs; importación desde GLPI.
- Redes y direcciones IP: pool por red, siguiente IP libre, ping y escaneo de red.
- Calculadora de redes.
- Usuarios, roles y permisos.
- Producción en Docker con HTTPS y respaldo nocturno.
