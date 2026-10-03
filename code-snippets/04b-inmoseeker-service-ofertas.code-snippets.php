<?php

/**
 * 04B - INMOSEEKER SERVICE OFERTAS
 */
/**
 * ==========================================================
 * INMOSEEKER
 * SERVICE - OFERTAS
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}


/*
|--------------------------------------------------------------------------
| Ofertas para revisar
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_get_ofertas_revision')) {

    function inmoseeker_service_get_ofertas_revision() {

        $ofertas =
            inmoseeker_repo_get_ofertas_revision();


        foreach ($ofertas as $oferta) {

            /*
             * Solicitud relacionada
             */

            $oferta->solicitud =
                inmoseeker_service_get_solicitud(
                    $oferta->solicitud_id
                );


            /*
             * Usuario
             */

            $oferta->usuario =
                inmoseeker_get_usuario(
                    $oferta->usuario_id
                );


            /*
             * Imágenes
             */

            $oferta->imagenes =
                inmoseeker_repo_get_imagenes_oferta(
                    $oferta->id
                );
        }


        return $ofertas;
    }
}


/*
|--------------------------------------------------------------------------
| Actualizar estado
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_update_estado_oferta')) {

    function inmoseeker_service_update_estado_oferta(
        $oferta_id,
        $estado
    ) {

        $oferta_id = absint($oferta_id);

        $estado =
            sanitize_key($estado);


        $permitidos = [
            INMOSEEKER_ESTADO_PENDIENTE,
            INMOSEEKER_ESTADO_CONTACTADO,
            INMOSEEKER_ESTADO_SELECCIONADA,
            INMOSEEKER_ESTADO_DESCARTADA
        ];


        if (
            !$oferta_id
            ||
            !in_array(
                $estado,
                $permitidos,
                true
            )
        ) {
            return false;
        }


        return
            inmoseeker_repo_update_estado_oferta(
                $oferta_id,
                $estado
            );
    }
}

/*
|--------------------------------------------------------------------------
| Ofertas gestionadas
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_get_ofertas_gestionadas')) {

    function inmoseeker_service_get_ofertas_gestionadas() {

        $ofertas =
            inmoseeker_repo_get_ofertas_gestionadas();


        foreach ($ofertas as $oferta) {

            $oferta->solicitud =
                inmoseeker_service_get_solicitud(
                    $oferta->solicitud_id
                );


            $oferta->usuario =
                inmoseeker_get_usuario(
                    $oferta->usuario_id
                );


            $oferta->imagenes =
                inmoseeker_repo_get_imagenes_oferta(
                    $oferta->id
                );
        }


        return $ofertas;
    }
}


/*
|--------------------------------------------------------------------------
| Crear oferta
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_crear_oferta')) {

    function inmoseeker_service_crear_oferta($datos) {

        $solicitud_id =
            absint(
                $datos['solicitud_id'] ?? 0
            );

        if (!$solicitud_id) {
            return new WP_Error(
                'solicitud_invalida',
                'La solicitud no es válida.'
            );
        }


        if (
            !inmoseeker_repo_solicitud_publica_existe(
                $solicitud_id
            )
        ) {

            return new WP_Error(
                'solicitud_no_disponible',
                'La solicitud ya no está disponible.'
            );
        }


        $usuario =
            wp_get_current_user();


        if (!$usuario || !$usuario->ID) {

            return new WP_Error(
                'usuario_invalido',
                'Debes iniciar sesión.'
            );
        }


        $oferta_id =
            inmoseeker_repo_crear_oferta(
                [
                    'solicitud_id' =>
                        $solicitud_id,

                    'usuario_id' =>
                        (int) $usuario->ID,

                    'email' =>
                        sanitize_email(
                            $usuario->user_email
                        ),

                    'enlace_inmueble' =>
                        esc_url_raw(
                            $datos['enlace_inmueble']
                            ?? ''
                        ),

                    'informacion_inmueble' =>
                        sanitize_textarea_field(
                            $datos['informacion_inmueble']
                            ?? ''
                        )
                ]
            );


        if (!$oferta_id) {

            return new WP_Error(
                'oferta_no_creada',
                'No se pudo registrar la oferta.'
            );
        }


        return $oferta_id;
    }
}

/*
|--------------------------------------------------------------------------
| Resumen de ofertas por usuario
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_get_resumen_ofertas_usuario')) {

    function inmoseeker_service_get_resumen_ofertas_usuario(
        $usuario_id
    ) {

        $usuario_id = absint($usuario_id);

        $resumen = [
            'total'         => 0,
            'pendientes'    => 0,
            'contactadas'   => 0,
            'seleccionadas' => 0,
            'descartadas'   => 0,
        ];

        if (!$usuario_id) {
            return $resumen;
        }

        $datos =
            inmoseeker_repo_get_resumen_ofertas_usuario(
                $usuario_id
            );

        if (!is_array($datos)) {
            return $resumen;
        }

        foreach ($resumen as $clave => $valor) {
            $resumen[$clave] =
                isset($datos[$clave])
                    ? (int) $datos[$clave]
                    : 0;
        }

        return $resumen;
    }
}



/*
|--------------------------------------------------------------------------
| Notificar nueva oferta
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_notificar_nueva_oferta')) {

    function inmoseeker_service_notificar_nueva_oferta(
        $oferta_id,
        $solicitud_id,
        $enlace_inmueble,
        $informacion_inmueble,
        $imagenes_guardadas
    ) {

        $oferta_id =
            absint($oferta_id);

        $solicitud_id =
            absint($solicitud_id);

        if (
            !$oferta_id
            ||
            !$solicitud_id
        ) {
            return false;
        }

        $usuario =
            wp_get_current_user();

        if (
            !$usuario
            ||
            !$usuario->ID
        ) {
            return false;
        }

        $telefono =
            get_user_meta(
                $usuario->ID,
                INMOSEEKER_META_TELEFONO,
                true
            );

        $destinatario =
            'info@inmoseeker.com';

        $asunto =
            '[InmoSeeker] Nueva oferta para la solicitud #'
            . $solicitud_id;

        $url_revision =
            home_url(
                '/administrador/revisar-ofertas/'
            );

        $oferta_id_html =
            esc_html($oferta_id);

        $solicitud_id_html =
            esc_html($solicitud_id);

        $nombre_html =
            esc_html(
                $usuario->display_name
            );

        $email_html =
            esc_html(
                $usuario->user_email
            );

        $telefono_html =
            esc_html(
                $telefono
                    ? $telefono
                    : 'No registrado'
            );

        $imagenes_html =
            esc_html(
                absint($imagenes_guardadas)
            );

        $enlace_html =
            !empty($enlace_inmueble)
                ? '<a href="'
                    . esc_url($enlace_inmueble)
                    . '" style="color:#12284c;">'
                    . esc_html($enlace_inmueble)
                    . '</a>'
                : 'No proporcionado';

        $informacion_html =
            !empty($informacion_inmueble)
                ? nl2br(
                    esc_html(
                        $informacion_inmueble
                    )
                )
                : 'No proporcionada';

        $url_revision_html =
            esc_url(
                $url_revision
            );

        $mensaje = <<<HTML
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nueva oferta pendiente</title>
</head>

<body style="margin:0; padding:0; background:#f4f6f8; font-family:Arial,Helvetica,sans-serif; color:#333333;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f8; padding:30px 15px;">
<tr>
<td align="center">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:650px; background:#ffffff; border-radius:10px; overflow:hidden; border:1px solid #e5e7eb;">

<tr>
<td align="center" style="background:#ffffff; padding:24px;">

<img
    src="https://inmoseeker.com/wp-content/uploads/2026/09/logo_main_limpio-removebg-preview.png"
    alt="InmoSeeker"
    width="220"
    style="display:block; max-width:220px; width:100%; height:auto; border:0;"
>

</td>
</tr>

<tr>
<td style="padding:30px;">

<h1 style="margin:0 0 15px; color:#12284c; font-size:24px; line-height:1.3;">
    Nueva oferta pendiente de revisión
</h1>

<p style="margin:0 0 20px; color:#555555; font-size:15px; line-height:1.6;">
    Un usuario ha ofrecido un inmueble para una solicitud publicada en InmoSeeker.
    La oferta permanece pendiente de gestión administrativa.
</p>

<div style="margin:20px 0; padding:20px; background:#f8f9fb; border-left:4px solid #f9423a; border-radius:6px;">

<p style="margin:0 0 10px;">
    <strong>Oferta:</strong> #{$oferta_id_html}
</p>

<p style="margin:0 0 10px;">
    <strong>Solicitud relacionada:</strong> #{$solicitud_id_html}
</p>

<p style="margin:0 0 10px;">
    <strong>Usuario que ofrece:</strong> {$nombre_html}
</p>

<p style="margin:0 0 10px;">
    <strong>Correo:</strong>
    <a href="mailto:{$email_html}" style="color:#12284c;">
        {$email_html}
    </a>
</p>

<p style="margin:0 0 10px;">
    <strong>Teléfono:</strong> {$telefono_html}
</p>

<p style="margin:0 0 10px;">
    <strong>Enlace del inmueble:</strong><br>
    {$enlace_html}
</p>

<p style="margin:0 0 10px;">
    <strong>Información proporcionada:</strong><br>
    {$informacion_html}
</p>

<p style="margin:0;">
    <strong>Fotografías adjuntas:</strong> {$imagenes_html}
</p>

</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
<tr>
<td align="center" style="padding:15px 0 5px;">

<a
    href="{$url_revision_html}"
    style="display:inline-block; padding:13px 24px; background:#f9423a; color:#ffffff; text-decoration:none; border-radius:6px; font-size:15px; font-weight:bold;"
>
    Revisar oferta
</a>

</td>
</tr>
</table>

<p style="margin:25px 0 0; color:#777777; font-size:13px; line-height:1.5;">
    Si el botón no funciona, accede directamente a:
    <br>
    <a href="{$url_revision_html}" style="color:#12284c;">
        {$url_revision_html}
    </a>
</p>

</td>
</tr>

<tr>
<td align="center" style="padding:18px 25px; background:#12284c; color:#ffffff; font-size:12px; line-height:1.5;">
    Notificación automática de InmoSeeker<br>
    No respondas directamente a este mensaje.
</td>
</tr>

</table>

</td>
</tr>
</table>

</body>
</html>
HTML;

        $headers = [
            'Content-Type: text/html; charset=UTF-8'
        ];

        $resultado =
            wp_mail(
                $destinatario,
                $asunto,
                $mensaje,
                $headers
            );

        error_log(
            '[InmoSeeker] Oferta #'
            . $oferta_id
            . ' | Notificación admin: '
            . (
                $resultado
                    ? 'ENVIADO'
                    : 'FALLO'
            )
            . ' | Destinatario: '
            . $destinatario
        );

        return $resultado;
    }
}

/*
|--------------------------------------------------------------------------
| Resumen global de ofertas
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_get_resumen_ofertas')) {

    function inmoseeker_service_get_resumen_ofertas() {

        $resumen = [
            'total'         => 0,
            'pendientes'    => 0,
            'contactadas'   => 0,
            'seleccionadas' => 0,
            'descartadas'   => 0,
        ];

        $datos =
            inmoseeker_repo_get_resumen_ofertas();

        if (!is_array($datos)) {
            return $resumen;
        }

        foreach ($resumen as $clave => $valor) {

            $resumen[$clave] =
                isset($datos[$clave])
                    ? (int) $datos[$clave]
                    : 0;
        }

        return $resumen;
    }
}


/*
|--------------------------------------------------------------------------
| Notificar oferta seleccionada al solicitante
|--------------------------------------------------------------------------
*/

if (!function_exists(
    'inmoseeker_service_notificar_oferta_seleccionada'
)) {

    function inmoseeker_service_notificar_oferta_seleccionada(
        $oferta_id,
        $opciones = []
    ) {

        $oferta_id = absint($oferta_id);

        if (!$oferta_id) {
            return false;
        }


        /*
         * Obtener oferta completa
         */

        $oferta =
            inmoseeker_get_oferta_completa(
                $oferta_id
            );


        if (
            !$oferta
            ||
            empty($oferta->solicitud)
        ) {
            return false;
        }


        /*
         * Usuario que creó la solicitud
         */

        $solicitante_id =
            !empty(
                $oferta
                    ->solicitud
                    ->user_id
            )
                ? absint(
                    $oferta
                        ->solicitud
                        ->user_id
                )
                : 0;


        if (!$solicitante_id) {
            return false;
        }


        $usuario =
            get_userdata(
                $solicitante_id
            );


        if (
            !$usuario
            ||
            empty($usuario->user_email)
        ) {
            return false;
        }


        $email =
            sanitize_email(
                $usuario->user_email
            );


        $nombre =
            !empty($usuario->display_name)
                ? $usuario->display_name
                : 'Usuario';


        /*
         * Asunto
         */

        $asunto =
            '[InmoSeeker] Tenemos una propuesta para tu solicitud #'
            . absint(
                $oferta->solicitud_id
            );


        /*
         * Contenido HTML
         */

        $mensaje = '
        <div style="
            font-family:Arial,sans-serif;
            max-width:650px;
            margin:auto;
            color:#333;
        ">

            <div style="
                text-align:center;
                margin-bottom:25px;
            ">

                <img
                    src="https://inmoseeker.com/wp-content/uploads/2026/09/logo_main_limpio-removebg-preview.png"
                    alt="InmoSeeker"
                    style="
                        max-width:210px;
                        height:auto;
                    "
                >

            </div>

            <h2 style="
                color:#12284c;
            ">
                Hola '
                . esc_html($nombre)
                . '
            </h2>

            <p>
                Hemos revisado una propuesta relacionada
                con tu solicitud inmobiliaria
                <strong>#'
                . absint(
                    $oferta->solicitud_id
                )
                . '</strong>.
            </p>

            <p>
                A continuación encontrarás la información
                seleccionada por nuestro equipo:
            </p>
        ';


        /*
         * Enlace
         */

        if (
            !empty($opciones['enlace'])
            &&
            !empty(
                $oferta->enlace_inmueble
            )
        ) {

            $mensaje .= '

                <div style="
                    margin:20px 0;
                    padding:15px;
                    background:#f4f6f8;
                    border-radius:6px;
                ">

                    <strong style="
                        color:#12284c;
                    ">
                        Enlace del inmueble
                    </strong>

                    <p style="
                        margin:8px 0 0;
                    ">

                        <a
                            href="'
                            . esc_url(
                                $oferta
                                    ->enlace_inmueble
                            )
                            . '"
                            style="
                                color:#f9423a;
                            "
                        >
                            Ver inmueble
                        </a>

                    </p>

                </div>
            ';
        }


        /*
         * Información textual
         */

        if (
            !empty(
                $opciones['informacion']
            )
            &&
            !empty(
                $oferta
                    ->informacion_inmueble
            )
        ) {

            $mensaje .= '

                <div style="
                    margin:20px 0;
                    padding:15px;
                    background:#f4f6f8;
                    border-radius:6px;
                ">

                    <strong style="
                        color:#12284c;
                    ">
                        Información del inmueble
                    </strong>

                    <p style="
                        margin:8px 0 0;
                        line-height:1.5;
                    ">
                        '
                        . nl2br(
                            esc_html(
                                $oferta
                                    ->informacion_inmueble
                            )
                        )
                        . '
                    </p>

                </div>
            ';
        }


        /*
         * Fotografías
         */

        if (
            !empty($opciones['fotos'])
            &&
            !empty(
                $oferta->imagenes
            )
        ) {

            $mensaje .= '

                <div style="
                    margin:20px 0;
                ">

                    <strong style="
                        color:#12284c;
                    ">
                        Fotografías
                    </strong>

                    <div style="
                        margin-top:10px;
                    ">
            ';


            foreach (
                $oferta->imagenes
                as $imagen
            ) {

                $url =
                    wp_get_attachment_url(
                        $imagen->attachment_id
                    );


                if (!$url) {
                    continue;
                }


                $mensaje .= '

                    <a
                        href="'
                        . esc_url($url)
                        . '"
                        target="_blank"
                        style="
                            display:inline-block;
                            margin:0 8px 8px 0;
                        "
                    >

                        <img
                            src="'
                            . esc_url($url)
                            . '"
                            alt="Inmueble"
                            style="
                                width:140px;
                                height:100px;
                                object-fit:cover;
                                border-radius:5px;
                            "
                        >

                    </a>
                ';
            }


            $mensaje .= '
                    </div>

                </div>
            ';
        }


        /*
         * Footer
         */

        $mensaje .= '

            <div style="
                margin-top:30px;
                padding-top:20px;
                border-top:1px solid #ddd;
                color:#666;
                font-size:13px;
            ">

                <p>
                    Esta información fue revisada
                    por el equipo de InmoSeeker antes
                    de ser compartida contigo.
                </p>

                <p>
                    InmoSeeker<br>
                    Encuentra más rápido
                </p>

            </div>

        </div>
        ';


        /*
         * Headers HTML
         */

        $headers = [
            'Content-Type: text/html; charset=UTF-8'
        ];


        return wp_mail(
            $email,
            $asunto,
            $mensaje,
            $headers
        );
    }
}



/*
|--------------------------------------------------------------------------
| Editar oferta desde administración
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_service_editar_oferta_admin')) {

    function inmoseeker_service_editar_oferta_admin(
        $oferta_id,
        $informacion_inmueble,
        $imagenes_conservar = []
    ) {

        $oferta_id =
            absint($oferta_id);


        if (!$oferta_id) {

            return new WP_Error(
                'oferta_invalida',
                'La oferta no es válida.'
            );
        }


        /*
         * Verificar que exista
         */

        $oferta =
            inmoseeker_get_oferta(
                $oferta_id
            );


        if (!$oferta) {

            return new WP_Error(
                'oferta_no_encontrada',
                'La oferta no existe.'
            );
        }


        /*
         * Solo permitimos editar ofertas
         * que todavía están en revisión.
         */

        if (
            !in_array(
                $oferta->estado,
                [
                    INMOSEEKER_ESTADO_PENDIENTE,
                    INMOSEEKER_ESTADO_CONTACTADO
                ],
                true
            )
        ) {

            return new WP_Error(
                'oferta_no_editable',
                'La oferta ya fue gestionada.'
            );
        }


        $informacion_inmueble =
            sanitize_textarea_field(
                $informacion_inmueble
            );


        /*
         * Actualizar descripción
         */

        $resultado_contenido =
            inmoseeker_repo_actualizar_contenido_oferta(
                $oferta_id,
                $informacion_inmueble
            );


        if ($resultado_contenido === false) {

            return new WP_Error(
                'error_contenido',
                'No fue posible actualizar la descripción.'
            );
        }


        /*
         * Sincronizar imágenes
         */

        $resultado_imagenes =
            inmoseeker_repo_sincronizar_imagenes_oferta(
                $oferta_id,
                $imagenes_conservar
            );


        if ($resultado_imagenes === false) {

            return new WP_Error(
                'error_imagenes',
                'No fue posible actualizar las fotografías.'
            );
        }


        return true;
    }
}
