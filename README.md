<img width="292" height="99" alt="InmoSeeker" src="https://github.com/user-attachments/assets/73dddae0-7fcc-41f7-abae-3b3f947c8947" />

# InmoSeeker

InmoSeeker es un MVP inmobiliario desarrollado sobre WordPress que conecta solicitudes de búsqueda de inmuebles con usuarios que pueden ofrecer propiedades compatibles.

El sistema permite crear, revisar, aprobar, corregir y publicar solicitudes; recibir ofertas con enlace, descripción y fotografías; gestionar ofertas desde un panel administrativo; y notificar por correo y mediante una sección de novedades a los usuarios involucrados.

## Estado actual

El MVP está operativo con una arquitectura modular basada en snippets y separación por capas:

```text
Shortcode / UI
      ↓
Service
      ↓
Repository
      ↓
WordPress / Base de datos
```

Las solicitudes continúan utilizando Fluent Forms como persistencia principal durante esta etapa del MVP. Las ofertas y sus imágenes se almacenan en tablas propias de InmoSeeker.

---

## Funcionalidades principales

### Usuario general

- Registro e inicio de sesión.
- Área de usuario independiente.
- Creación de solicitudes mediante Fluent Forms.
- Consulta de solicitudes propias.
- Consulta del detalle de una solicitud.
- Edición y corrección de solicitudes propias.
- Revisión administrativa obligatoria después de cada edición.
- Búsqueda de solicitudes públicas aprobadas.
- Envío de ofertas de inmuebles mediante:
  - enlace opcional;
  - descripción opcional;
  - hasta cinco fotografías.
- Sección **Novedades** para recibir cambios relacionados con solicitudes y ofertas.
- Acceso directo desde una notificación de rechazo hacia la solicitud que debe corregirse.
- Marcado de notificaciones como leídas.
- Identificación visual del usuario, avatar y tipo de cuenta.

### Administrador

- Panel administrativo independiente.
- Revisión de solicitudes pendientes.
- Aprobación o rechazo de solicitudes.
- Registro de observaciones cuando una solicitud requiere correcciones.
- Notificación por correo al solicitante cuando su solicitud requiere cambios.
- Generación de notificación interna en **Novedades** para que el usuario pueda corregirla.
- Visualización del nombre, correo, teléfono e ID del solicitante.
- Revisión de ofertas en estados:
  - `pendiente`;
  - `contactado`.
- Filtros administrativos de ofertas por:
  - estado;
  - ID de oferta;
  - ofertante por ID, nombre o correo;
  - ID de solicitud;
  - ID del solicitante.
- Visualización diferenciada de:
  - ofertante;
  - solicitud relacionada;
  - solicitante.
- Edición administrativa de la descripción de una oferta antes de seleccionarla.
- Retiro de fotografías de una oferta sin eliminar físicamente los archivos de la biblioteca multimedia.
- Cambio de estado de las ofertas.
- Selección del contenido que se compartirá con el solicitante:
  - enlace del inmueble;
  - descripción;
  - fotografías.
- Consulta de ofertas gestionadas.
- Reactivación de ofertas descartadas.
- Conservación del historial sin eliminar registros.
- Notificación por correo al administrador cuando se crea una nueva oferta.

---

## Flujo de solicitudes

```text
Usuario crea una solicitud
        ↓
Fluent Forms guarda la submission
        ↓
InmoSeeker asigna status = unread
        ↓
Administrador revisa la solicitud
        ↓
┌──────────────────────┬────────────────────────┐
│ Aprobar              │ Requiere correcciones  │
└──────────┬───────────┴────────────┬───────────┘
           ↓                        ↓
      status = read           usuario recibe:
           ↓                  - correo
Solicitud publicada           - novedad
                              - acceso a corregir
                                      ↓
                             usuario edita solicitud
                                      ↓
                               status = unread
                                      ↓
                              nueva revisión admin
```

Cuando un usuario edita una solicitud previamente aprobada, esta vuelve a estado pendiente de revisión.

---

## Flujo de ofertas

```text
Usuario consulta una solicitud aprobada
        ↓
Pulsa "Ofrecer inmueble"
        ↓
Envía enlace, descripción y/o fotografías
        ↓
Se crea la oferta
        ↓
estado = pendiente
        ↓
Correo al administrador
        ↓
Administrador revisa la oferta
        ↓
pendiente ↔ contactado
        ↓
┌──────────────────────┬──────────────────────┐
│ Seleccionada         │ Descartada           │
└──────────┬───────────┴──────────┬───────────┘
           ↓                      ↓
Admin elige qué                  queda en
compartir                        historial
           ↓
Correo al solicitante
con enlace, descripción
y/o fotografías
```

---

## Estados

### Solicitudes

| Estado | Significado |
|---|---|
| `unread` | Pendiente de revisión administrativa |
| `read` | Aprobada y publicada |

### Ofertas

| Estado | Significado |
|---|---|
| `pendiente` | Oferta nueva pendiente de gestión |
| `contactado` | El administrador inició contacto |
| `seleccionada` | Oferta seleccionada y conservada como historial |
| `descartada` | Oferta descartada, con posibilidad de reactivación |

Reglas actuales:

```text
pendiente → contactado
contactado → pendiente

pendiente/contactado → seleccionada
pendiente/contactado → descartada

descartada → puede reactivarse

seleccionada → solo lectura
```

---

## Arquitectura

El proyecto utiliza una arquitectura por capas:

```text
Shortcode / UI
      ↓
Service
      ↓
Repository
      ↓
WordPress / Base de datos
```

- **UI:** shortcodes, formularios, modales, vistas y filtros.
- **Service:** reglas de negocio, validaciones, composición de datos y notificaciones.
- **Repository:** consultas y escrituras en base de datos.
- **Core:** configuración, helpers, estados y funciones compartidas.

---

## Persistencia

### Solicitudes

Durante el MVP, las solicitudes continúan almacenándose en Fluent Forms:

```text
{$wpdb->prefix}fluentform_submissions
```

Configuración actual:

```text
form_id = 3
```

### Ofertas

```text
{$wpdb->prefix}inmoseeker_ofertas
{$wpdb->prefix}inmoseeker_oferta_imagenes
```

Existe también:

```text
{$wpdb->prefix}inmoseeker_solicitudes
```

pero todavía no se utiliza como persistencia principal de solicitudes durante el MVP.

---

## Snippets

### Core y acceso a datos

| Orden | Snippet | Responsabilidad |
|---:|---|---|
| 00 | InmoSeeker Loader | Inicialización del núcleo |
| 01 | Core Config | Constantes, tablas, formulario y estados |
| 02 | Core Helpers | Utilidades compartidas |
| 03 | Core Solicitudes | Compatibilidad y funciones base de solicitudes |
| 03A | Repository Solicitudes | Acceso a datos de solicitudes |
| 03B | Service Solicitudes | Reglas y composición de solicitudes |
| 03C | Nueva Solicitud Pendiente | Fuerza nuevas solicitudes a `unread` |
| 04 | Core Ofertas | Funciones base de ofertas |
| 04A | Repository Ofertas | Acceso a datos de ofertas e imágenes |
| 04B | Service Ofertas | Creación, estados, edición y notificaciones |
| 05 | Core Admin | Funciones administrativas compartidas |
| 06 | Core Notificaciones | Gestión de novedades/notificaciones internas |

### Interfaz y controladores

| Orden | Snippet | Responsabilidad |
|---:|---|---|
| 10 | Home | Últimas solicitudes aprobadas |
| 11 | Buscar Solicitudes | Buscador, filtros y modal de ofertas |
| 12 | Mis Solicitudes | Solicitudes del usuario |
| 13 | Detalle Mi Solicitud | Detalle privado y control de propiedad |
| 14 | Revisar Solicitudes | Aprobación/rechazo administrativo |
| 15 | Revisar Ofertas | Gestión, edición y filtros de ofertas pendientes/contactadas |
| 16 | Ofertas Gestionadas | Historial de seleccionadas/descartadas |
| 17 | AJAX Ofertas | Creación de ofertas, imágenes y notificación al administrador |
| 18 | Menús | Menús y redirecciones según rol |
| 19 | Logout | Redirección después de cerrar sesión |
| 20 | Editar Solicitud | Formulario y procesamiento de edición |
| 21 | Identidad Usuario | Nombre, avatar y tipo de usuario |
| 22 | Dashboard Usuario | Panel principal del usuario |
| 23 | Dashboard Administrador | Panel principal del administrador |
| 24 | Novedades Usuario | Historial y notificaciones del usuario |

---

## Shortcodes

| Shortcode | Uso |
|---|---|
| `[ultimas_solicitudes_grid_+UX]` | Solicitudes recientes en Home |
| `[buscar_solicitudes]` | Búsqueda de solicitudes aprobadas |
| `[mis_solicitudes_inmobiliarias]` | Solicitudes del usuario |
| `[detalle_mi_solicitud]` | Detalle privado de una solicitud |
| `[revisar_solicitudes]` | Revisión administrativa de solicitudes |
| `[revisar_ofertas]` | Revisión administrativa de ofertas |
| `[ofertas_gestionadas]` | Historial de ofertas gestionadas |
| `[editar_mi_solicitud]` | Edición de una solicitud propia |
| `[inmoseeker_usuario_actual]` | Identidad visual del usuario conectado |
| `[inmoseeker_novedades]` | Novedades del usuario |

---

## Rutas principales

### Usuario general

```text
/panel/
/panel/crear-solicitud/
/panel/buscar-solicitudes/
/panel/mis-solicitudes/
/panel/mi-solicitud/?id=XX
/panel/novedades/
```

La ruta de edición debe corresponder al permalink real de la página que contiene:

```text
[editar_mi_solicitud]
```

y recibe el identificador mediante:

```text
?id=XX
```

### Administrador

```text
/administrador/
/administrador/revisar-solicitudes/
/administrador/revisar-ofertas/
/administrador/ofertas-gestionadas/
```

---

## Gestión de ofertas

La pantalla **Revisar ofertas** trabaja únicamente con ofertas:

```text
pendiente
contactado
```

### Filtros disponibles

El administrador puede combinar filtros por:

```text
Estado
Oferta ID
Ofertante: ID, nombre o correo
Solicitud ID
Solicitante ID
```

Los filtros operan sobre las ofertas en revisión y mantienen visible el formulario aunque no existan coincidencias.

### Edición administrativa

Antes de seleccionar una oferta, el administrador puede:

- modificar la descripción;
- dejar la descripción vacía;
- retirar fotografías de la relación con la oferta;
- conservar el enlace como referencia;
- decidir posteriormente si comparte ese enlace con el solicitante.

Las fotografías retiradas no se eliminan físicamente de WordPress; únicamente se elimina su relación con la oferta.

### Información compartida

Al marcar una oferta como `seleccionada`, el administrador puede decidir qué contenido recibe el solicitante:

```text
Enlace del inmueble
Descripción
Fotografías
```

Se requiere seleccionar al menos una opción.

---

## Novedades

La sección **Novedades** muestra actualizaciones relacionadas con el usuario autenticado.

Actualmente soporta:

- solicitudes aprobadas;
- solicitudes que requieren correcciones;
- indicador de notificación nueva;
- marcado de todas las notificaciones como leídas;
- acceso directo a corregir una solicitud rechazada.

Las notificaciones internas y los correos son mecanismos independientes.

---

## Notificaciones por correo

### Nueva solicitud

El administrador recibe la notificación correspondiente al flujo de creación de solicitudes.

### Solicitud con correcciones

El solicitante recibe:

- correo con la observación administrativa;
- notificación en **Novedades**;
- acceso a la pantalla de edición de su solicitud.

### Nueva oferta

Después de guardar correctamente una oferta y sus fotografías, InmoSeeker utiliza:

```php
wp_mail()
```

para notificar al administrador.

Destinatario corporativo actual:

```text
info@inmoseeker.com
```

El envío está integrado con el servicio SMTP configurado en WordPress. En pruebas recientes el registro de correo muestra el envío mediante Sendinblue/Brevo.

El fallo de una notificación no elimina ni revierte la oferta ya registrada.

### Oferta seleccionada

Cuando el administrador selecciona una oferta, InmoSeeker puede enviar al solicitante únicamente el contenido autorizado:

- enlace;
- descripción;
- fotografías.

---

## Dependencias

- WordPress.
- Fluent Forms.
- User Registration & Membership.
- Code Snippets.
- Servicio SMTP compatible con `wp_mail()`.
- Biblioteca multimedia de WordPress para fotografías.
- Sistema de avatar compatible con `get_avatar()`.

---

## Seguridad implementada

- Validación de sesión.
- Validación de propiedad mediante `user_id`.
- Capacidades administrativas mediante `manage_options`.
- Nonces en formularios y peticiones AJAX.
- Consultas preparadas y API `$wpdb`.
- Sanitización de datos de entrada.
- Escape de datos en la salida.
- Validación de extensiones y tamaño de imágenes.
- Límite de cinco fotografías por oferta.
- Redirecciones seguras.
- Solicitudes editadas retiradas de publicación hasta nueva aprobación.
- Separación entre panel administrativo y área de usuario.

---

## Alcance actual del MVP

Actualmente están operativos:

- creación, revisión, aprobación y corrección de solicitudes;
- búsqueda de solicitudes aprobadas;
- edición de solicitudes propias;
- envío de ofertas con enlace, descripción y fotografías;
- notificación administrativa por nuevas ofertas;
- edición administrativa de ofertas;
- filtros para revisión de ofertas;
- gestión completa de estados de ofertas;
- selección de información que se comparte con el solicitante;
- datos de contacto de solicitantes y ofertantes;
- paneles diferenciados por rol;
- novedades internas del usuario;
- notificaciones por correo;
- trazabilidad sin eliminación de ofertas.

---

## Próximas mejoras

- Migrar las solicitudes desde Fluent Forms hacia la tabla propia de InmoSeeker.
- Convertir los snippets en un plugin versionado.
- Centralizar completamente las rutas y dependencias.
- Añadir pruebas automatizadas.
- Incorporar un log propio de cambios de estado y auditoría administrativa.
- Añadir paginación a solicitudes y ofertas.
- Mover los filtros de ofertas al Repository/SQL cuando el volumen de datos lo requiera.
- Incorporar controles antifraude y límites por usuario.
- Ampliar las notificaciones de ofertas y solicitudes.
- Refinar permisos para permitir, si se decide, que una misma cuenta administrativa utilice también el flujo de usuario general.

---

## Licencia

Proyecto privado. Todos los derechos reservados.
