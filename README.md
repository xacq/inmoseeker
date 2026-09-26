<img width="292" height="99" alt="image" src="https://github.com/user-attachments/assets/73dddae0-7fcc-41f7-abae-3b3f947c8947" />


# InmoSeeker

InmoSeeker es un MVP inmobiliario desarrollado sobre WordPress que conecta solicitudes de búsqueda de inmuebles con usuarios que disponen de propiedades compatibles.

El sistema permite crear, revisar y publicar solicitudes inmobiliarias; recibir ofertas con enlaces, descripción y fotografías; y gestionar todo el flujo desde paneles diferenciados para usuarios generales y administradores.

## Funcionalidades principales

### Usuario general

- Registro e inicio de sesión.
- Creación de solicitudes mediante Fluent Forms.
- Consulta de solicitudes propias aprobadas.
- Contador de solicitudes pendientes de aprobación.
- Consulta del detalle de una solicitud propia.
- Edición de solicitudes propias.
- Revisión administrativa obligatoria después de cada edición.
- Búsqueda de solicitudes públicas aprobadas.
- Envío de ofertas de inmuebles mediante:
  - enlace opcional;
  - descripción opcional;
  - hasta cinco fotografías.
- Identificación visual del usuario y su tipo de cuenta.

### Administrador

- Panel administrativo independiente.
- Revisión y aprobación de solicitudes.
- Visualización del nombre, correo y teléfono del solicitante.
- Revisión de ofertas pendientes o contactadas.
- Visualización diferenciada de:
  - usuario que creó la solicitud;
  - usuario que ofrece el inmueble.
- Cambio de estado de las ofertas.
- Consulta de ofertas gestionadas.
- Reactivación de ofertas descartadas.
- Conservación del historial sin eliminar registros.
- Notificaciones por correo para nuevas solicitudes y ofertas.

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
Administrador aprueba
        ↓
status = read
        ↓
La solicitud aparece en Home y Buscar Solicitudes
```

Cuando el usuario edita una solicitud aprobada, esta vuelve automáticamente a `unread` y debe ser aprobada nuevamente.

## Flujo de ofertas

```text
Usuario consulta una solicitud aprobada
        ↓
Pulsa "Ofrecer inmueble"
        ↓
Envía enlace, descripción y/o fotografías
        ↓
Se crea la oferta con estado pendiente
        ↓
Administrador revisa la oferta
        ↓
contactado / seleccionada / descartada
```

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
| `seleccionada` | Oferta aceptada y conservada como historial |
| `descartada` | Oferta descartada, con posibilidad de reactivación |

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

- **UI:** shortcodes, formularios, modales y vistas.
- **Service:** reglas de negocio, validaciones y composición de datos.
- **Repository:** consultas y escrituras en base de datos.
- **Core:** configuración, helpers, estados y funciones compartidas.

## Persistencia

Durante el MVP, las solicitudes continúan almacenándose en Fluent Forms.

```text
{$wpdb->prefix}fluentform_submissions
```

Configuración actual:

```text
form_id = 3
```

Las ofertas y sus imágenes se almacenan en:

```text
{$wpdb->prefix}inmoseeker_ofertas
{$wpdb->prefix}inmoseeker_oferta_imagenes
```

La tabla siguiente existe, pero todavía no se utiliza como persistencia principal durante el MVP:

```text
{$wpdb->prefix}inmoseeker_solicitudes
```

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
| 04B | Service Ofertas | Reglas, creación, estados y notificaciones |
| 05 | Core Admin | Funciones administrativas compartidas |

### Interfaz y controladores

| Orden | Snippet | Responsabilidad |
|---:|---|---|
| 10 | Home | Últimas solicitudes aprobadas |
| 11 | Buscar Solicitudes | Buscador, filtros y modal de ofertas |
| 12 | Mis Solicitudes | Solicitudes aprobadas del usuario y contador pendiente |
| 13 | Detalle Mi Solicitud | Detalle privado y control de propiedad |
| 14 | Revisar Solicitudes | Aprobación administrativa |
| 15 | Revisar Ofertas | Gestión de ofertas pendientes/contactadas |
| 16 | Ofertas Gestionadas | Historial de seleccionadas/descartadas |
| 17 | AJAX Ofertas | Creación de ofertas y subida de imágenes |
| 18 | Menús | Menús y redirecciones según rol |
| 19 | Logout | Redirección después de cerrar sesión |
| 20 | Editar Solicitud | Formulario y procesamiento de edición |
| 21 | Identidad Usuario | Nombre, avatar y tipo de usuario |

## Shortcodes

| Shortcode | Uso |
|---|---|
| `[ultimas_solicitudes_grid_+UX]` | Solicitudes recientes en Home |
| `[buscar_solicitudes]` | Búsqueda de solicitudes aprobadas |
| `[mis_solicitudes_inmobiliarias]` | Solicitudes aprobadas del usuario |
| `[detalle_mi_solicitud]` | Detalle privado de una solicitud |
| `[revisar_solicitudes]` | Revisión administrativa de solicitudes |
| `[revisar_ofertas]` | Revisión administrativa de ofertas |
| `[ofertas_gestionadas]` | Historial de ofertas gestionadas |
| `[editar_mi_solicitud]` | Edición de una solicitud propia |
| `[inmoseeker_usuario_actual]` | Identidad visual del usuario conectado |

## Rutas principales

### Usuario general

```text
/panel/
/panel/buscar-solicitudes/
/panel/mis-solicitudes/
/panel/mi-solicitud/?id=XX
/panel/editar-solicitud/?id=XX
```

### Administrador

```text
/administrador/
/administrador/revisar-solicitudes/
/administrador/revisar-ofertas/
/administrador/ofertas-gestionadas/
```

## Dependencias

- WordPress.
- Fluent Forms.
- User Registration & Membership.
- Code Snippets.
- Servicio SMTP configurado para `wp_mail()`.
- Biblioteca multimedia de WordPress para fotografías.
- Plugin de avatar local opcional, compatible con `get_avatar()`.

## Instalación

1. Instalar y activar las dependencias.
2. Crear el formulario de solicitudes en Fluent Forms.
3. Confirmar que el formulario utilizado tenga el ID configurado en `INMOSEEKER_FORM_SOLICITUD`.
4. Crear las tablas de ofertas e imágenes.
5. Importar y activar los snippets en su orden numérico.
6. Crear las páginas del panel y asignar los shortcodes correspondientes.
7. Configurar los menús de usuario y administrador.
8. Configurar las notificaciones de Fluent Forms.
9. Configurar SMTP y realizar pruebas de entrega.
10. Guardar nuevamente los enlaces permanentes de WordPress.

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

## Notificaciones

### Nueva solicitud

Fluent Forms envía una notificación administrativa con los datos capturados y un enlace hacia la pantalla de revisión.

### Nueva oferta

InmoSeeker utiliza `wp_mail()` para notificar a `info@inmoseeker.com` después de guardar correctamente la oferta y sus fotografías.

El fallo de una notificación no anula ni elimina la oferta registrada.

## Alcance actual del MVP

Actualmente están operativos:

- creación, revisión, aprobación y edición de solicitudes;
- búsqueda de solicitudes aprobadas;
- envío de ofertas con fotografías;
- gestión completa de estados de ofertas;
- datos de contacto de solicitantes y oferentes;
- paneles diferenciados por rol;
- notificaciones administrativas;
- trazabilidad sin eliminación de ofertas.

## Próximas mejoras

- Migrar las solicitudes desde Fluent Forms hacia la tabla propia de InmoSeeker.
- Convertir los snippets en un plugin versionado.
- Centralizar completamente las rutas y dependencias.
- Añadir pruebas automatizadas.
- Incorporar logs específicos de notificaciones y cambios de estado.
- Añadir paginación a solicitudes y ofertas.
- Incorporar controles antifraude y límites por usuario.
- Añadir notificaciones al solicitante cuando una oferta cambie de estado.

## Licencia

Proyecto privado. Todos los derechos reservados.

