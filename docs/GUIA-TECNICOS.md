# Guía para técnicos de Sistemas

Cómo atender los reportes de soporte en **https://soporte.capdam.gob.mx/admin**.

## Direcciones del sistema

| Dirección | Quién la usa | Para qué |
|---|---|---|
| https://soporte.capdam.gob.mx/ | Todo el personal, sin cuenta | Reportar un problema. Al enviar recibe un folio (`TK-00012`). |
| https://soporte.capdam.gob.mx/consultar | Todo el personal, sin cuenta | Ver el estado de un folio. |
| https://soporte.capdam.gob.mx/register | Personal (opcional) | Crear una cuenta para seguir sus propios reportes. |
| https://soporte.capdam.gob.mx/login | Personal con cuenta | Iniciar sesión. |
| https://soporte.capdam.gob.mx/mis-tickets | Personal con cuenta | Su historial de reportes, en tiempo real. |
| https://soporte.capdam.gob.mx/admin | Equipo de Sistemas | El panel: tickets, inventario, red y administración. |

Comparte con el personal la primera dirección; las demás están enlazadas al pie del formulario.

**Todos inician sesión con su nombre de usuario** (por ejemplo `jperez`) y contraseña. El correo es opcional y solo sirve para identificar a la persona: el sistema no envía correos. Quien tenga correo registrado también puede escribirlo en lugar del usuario.

**Las cuentas del personal y las del equipo de Sistemas son distintas.** Una cuenta creada en `/register` no tiene rol y no puede entrar a `/admin`. Las cuentas de técnicos las crea un administrador en *Administración › Usuarios* con rol `Técnico` o `Consulta`.

## Qué ve el personal

- **Sin cuenta:** con el folio en `/consultar` ve el estado, si ya lo atiende un técnico, el tema y las fechas. **No** ve nombres, la descripción ni la solución: los folios son consecutivos y cualquiera podría probar otros números.
- **Con cuenta:** en *Mis tickets* ve sus reportes completos, incluida **la solución que escribas al resolver**, y recibe un aviso (campana) cuando tomas su ticket o cambia de estado. Escribe la solución pensando en que el usuario la va a leer.
- Al enviar un reporte sin cuenta, además del folio aparece un **código de acceso** (`K7QP-M3XA`). Con folio y código, el usuario agrega ese reporte a su cuenta desde *Mis tickets › Agregar ticket*. El folio solo no basta, porque los folios son consecutivos.
- **Si el usuario no tiene el código:** en la página del ticket aparece *Código de acceso* (botón para copiar). Dáselo **solo a quien reportó**. O liga la cuenta tú mismo: *Editar* el ticket › **Cuenta del reportante**.
- Un ticket que ya está en una cuenta no se puede agregar a otra; si hace falta moverlo, cámbialo en *Cuenta del reportante*.
- En la página de un ticket, **Cuenta del reportante** indica que esa persona tiene cuenta y recibe avisos.

## Atender un ticket

Cada reporte nuevo llega como notificación a la campana del panel (se actualiza cada 30 segundos) y aparece en *Soporte › Tickets*, pestaña **Nuevos**.

1. **Clasificar** la urgencia. El usuario no la elige; la decide el técnico:

   | Urgencia | Cuándo |
   |---|---|
   | Baja | Puede esperar; no impide trabajar |
   | Media | Afecta el trabajo pero hay alternativa |
   | Alta | Impide trabajar a una persona |
   | Urgente | Detiene un área o un servicio crítico |

2. **Tomar** el ticket: queda a tu nombre y pasa a *En proceso*. Si ya lo tenía otro técnico, pide confirmación.
3. Si dependes de un tercero (proveedor, pieza, otra área), cambia el estado a *En espera* con *Editar*.
4. **Resolver**: escribe qué se hizo. El ticket pasa a *Resuelto* y, si el usuario tiene cuenta, recibe la solución.

Pestañas: *Abiertos* (nuevos, en proceso y en espera), *Nuevos*, *En proceso*, *Resueltos* y *Todos*.

Tipos de reporte:

- **Soporte general:** sin internet, red empresarial, Empress System, AGUACOM, equipo de cómputo, impresora o escáner, teléfono, otro.
- **Software:** programación / sistemas internos, accesos y permisos, credenciales / cuentas, contraseñas, correo, instalación de programas, otro.

## Historial por equipo y por persona

- **Por equipo:** abre el equipo en *Inventario › Equipos*; la pestaña **Historial de tickets** muestra todos sus reportes. La columna **Tickets** de la lista de equipos (ordenable) ayuda a detectar los equipos con más fallas.
- **Por persona:** en *Tickets*, busca su nombre. Encuentra los tickets que reportó **y** los de los equipos donde es Responsable. También puedes buscar por nombre del equipo, número de inventario (`CAP-00011`) o serie.
- En cada ticket se ven el Responsable del equipo y cuántos tickets anteriores tiene, con enlace a su historial.

Un ticket se liga al equipo automáticamente cuando lo que el usuario escribió coincide con el nombre, número de inventario o serie de un equipo, o cuando su nombre completo coincide con el Responsable de **un solo** equipo. Si no se ligó, edita el ticket y elige el equipo: a partir de ahí aparece en su historial.

## Dirección y Departamento

Mientras no haya Direcciones capturadas, el formulario pide Dirección y Departamento como texto libre. Al capturarlas en *Organización › Direcciones* y *Organización › Departamentos*, el formulario cambia solo a listas: primero la Dirección y después solo sus departamentos (con un campo para escribir uno que no esté). Los tickets se pueden filtrar por Dirección.

## Ayudar al personal

- **Perdió el folio:** si tiene cuenta, está en *Mis tickets*. Si no, búscalo en *Tickets* por su nombre.
- **Quiere ver un reporte anterior en su cuenta:** dale el folio y el código de acceso, o ligalo tú desde *Editar*.
- **Olvidó su usuario o contraseña:** el sistema no envía correos. Un administrador busca la cuenta en *Administración › Usuarios* (por nombre, usuario o correo) y le asigna una contraseña nueva.
- **"Demasiados intentos":** el formulario acepta 5 reportes cada 10 minutos por conexión, la consulta de folios 30 y *Agregar ticket* 10. En una oficina detrás de una sola IP pública se comparte el límite; espera unos minutos.

## Reportes (Jefe de Sistemas)

*Soporte › Reportes* (`/admin/reportes`). Requiere el permiso **Tickets: reportes y métricas**, que por omisión solo tiene `Administrador` (incluye el ranking de técnicos); se puede dar a otro rol en *Administración › Roles*.

**Periodo:** semanal (lunes a domingo), quincenal (1–15 y 16–fin de mes), mensual, trimestral, anual o personalizado. Elige cualquier día dentro del periodo, o usa *Anterior* / *Siguiente*. Se puede filtrar por técnico, tipo (Soporte general / Software) y Dirección. Cada cifra se compara con el periodo anterior de la misma duración.

| Métrica | Qué mide |
|---|---|
| Recibidos | Tickets reportados en el periodo |
| Resueltos | Tickets resueltos en el periodo (aunque se hayan reportado antes) |
| Pendientes ahora | Abiertos en este momento, sin importar el periodo |
| Espera | Del reporte a que un técnico lo toma |
| Tiempo de solución | Del reporte a resuelto (lo que vive el usuario) |
| Atención | De que se toma a que se resuelve (el trabajo del técnico) |
| Cumplimiento de metas | % de resueltos dentro de la meta de su urgencia: Urgente 4 h, Alta 8 h, Media 24 h, Baja 72 h. Los que no tienen urgencia no cuentan: clasifícalos |
| Tasa de resolución | De los recibidos en el periodo, cuántos ya se cerraron |

Los tiempos son de reloj (incluyen noches y fines de semana) y se muestran como promedio y **mediana**: la mediana no se deforma por un ticket que se quedó abierto una semana.

También muestra: recibidos vs resueltos por día/semana/mes, temas más reportados, a qué hora y qué día llegan los reportes, ranking de técnicos, desempeño por urgencia, áreas que más reportan, equipos con más fallas y los abiertos más antiguos. **Exportar CSV** descarga cada ticket del periodo con sus tiempos (se abre en Excel).

## Correos

*Inventario › Correos* (`/admin/correos`) lleva las cuentas de correo de Hostinger y quién usa cada una.

- **Cuentas compartidas:** una cuenta puede tener varias personas (por ejemplo, `auxiliarcompras@` la usan tres personas para estar en el mismo canal). Agrégalas en *Usuarios de la cuenta*. La lista marca las compartidas y se puede filtrar por ellas.
- **Buscar por persona:** escribe el nombre en la búsqueda de Correos o en la búsqueda global (Ctrl+K) y aparecen todas las cuentas que usa.
- **No se guardan contraseñas** de los correos.

### Buzón lleno

El sistema no se conecta a Hostinger: el uso se **copia de la barra de Hostinger**.

1. En la lista, botón **Actualizar uso** de la cuenta: escribe lo usado y la capacidad en GB, tal como lo muestra Hostinger (1 GB = 1024 MB; por ejemplo, 512 MB son 0.5 GB).
2. El sistema calcula el porcentaje: verde, amarillo desde el **80 %** (hay que respaldar) y rojo desde el **90 %**.
3. El menú *Correos* muestra cuántos buzones están al 80 % o más, y el Escritorio la lista *Buzones de correo por respaldar*. La columna *Revisado* indica qué tan reciente es el dato: actualízalo seguido.

### Respaldo manual

Cuando respaldes un buzón para vaciarlo, regístralo con **Registrar respaldo** (en el menú ⋮ de la fila o en la página de la cuenta): fecha, uso antes y después, y dónde quedó el respaldo (carpeta del NAS, disco, etc.). El uso de la cuenta se actualiza con el valor "después" y la pestaña **Respaldos** de la cuenta guarda el historial con quién lo hizo y cuánto se liberó.
