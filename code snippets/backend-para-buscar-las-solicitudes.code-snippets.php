<?php

/**
 * Backend para buscar las solicitudes
 */
/**
 * INMOSEEKER
 * AJAX - Registrar oferta de inmueble
 */

add_action(
    'wp_ajax_inmoseeker_enviar_oferta',
    'inmoseeker_ajax_enviar_oferta'
);

function inmoseeker_ajax_enviar_oferta() {

    /*
     * 1. Usuario autenticado
     */
    if (!is_user_logged_in()) {

        wp_send_json_error([
            'message' => 'Debes iniciar sesión.'
        ]);
    }

    /*
     * 2. Nonce
     */
    check_ajax_referer(
        'inmoseeker_enviar_oferta',
        'nonce'
    );

    global $wpdb;

    /*
     * MVP:
     * solicitud_id corresponde al ID
     * de fluentform_submissions.
     */
    $solicitud_id =
        isset($_POST['solicitud_id'])
            ? absint($_POST['solicitud_id'])
            : 0;

    if (!$solicitud_id) {

        wp_send_json_error([
            'message' => 'La solicitud no es válida.'
        ]);
    }


    /*
     * 3. Verificar solicitud
     */
    $tabla_fluent =
        $wpdb->prefix . 'fluentform_submissions';

    $solicitud =
        $wpdb->get_row(
            $wpdb->prepare(
                "
                SELECT id
                FROM {$tabla_fluent}
                WHERE id = %d
                AND form_id = %d
                AND status = 'read'
                LIMIT 1
                ",
                $solicitud_id,
                3
            )
        );

    if (!$solicitud) {

        wp_send_json_error([
            'message' =>
                'La solicitud ya no está disponible.'
        ]);
    }


    /*
     * 4. Usuario actual
     */
    $usuario =
        wp_get_current_user();

    $usuario_id =
        (int) $usuario->ID;

    $email =
        sanitize_email(
            $usuario->user_email
        );


    /*
     * 5. Información opcional
     */
    $enlace_inmueble =
        isset($_POST['enlace_inmueble'])
            ? esc_url_raw(
                wp_unslash(
                    $_POST['enlace_inmueble']
                )
            )
            : '';

    $informacion_inmueble =
        isset($_POST['informacion_inmueble'])
            ? sanitize_textarea_field(
                wp_unslash(
                    $_POST['informacion_inmueble']
                )
            )
            : '';


    /*
     * 6. Validación fotografías
     */
    $numero_imagenes = 0;

    if (
        isset($_FILES['imagenes']) &&
        isset($_FILES['imagenes']['name']) &&
        is_array($_FILES['imagenes']['name'])
    ) {

        $numero_imagenes =
            count(
                array_filter(
                    $_FILES['imagenes']['name']
                )
            );
    }

    if ($numero_imagenes > 5) {

        wp_send_json_error([
            'message' =>
                'Puedes subir un máximo de 5 fotografías.'
        ]);
    }


    /*
     * 7. Tabla ofertas
     */
    $tabla_ofertas =
        $wpdb->prefix . 'inmoseeker_ofertas';

    $ahora =
        current_time('mysql');


    /*
     * 8. Insertar oferta
     */
    $insertado =
        $wpdb->insert(
            $tabla_ofertas,
            [
                'solicitud_id' =>
                    $solicitud_id,

                'usuario_id' =>
                    $usuario_id,

                'email' =>
                    $email,

                'enlace_inmueble' =>
                    $enlace_inmueble,

                'informacion_inmueble' =>
                    $informacion_inmueble,

                'estado' =>
                    'pendiente',

                'created_at' =>
                    $ahora,

                'updated_at' =>
                    $ahora
            ],
            [
                '%d',
                '%d',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s',
                '%s'
            ]
        );

    if ($insertado === false) {

        wp_send_json_error([
            'message' =>
                'No se pudo registrar la oferta.'
        ]);
    }


    $oferta_id =
        (int) $wpdb->insert_id;


    /*
     * 9. Subir fotografías
     */
    $imagenes_guardadas = 0;

    if ($numero_imagenes > 0) {

        require_once ABSPATH
            . 'wp-admin/includes/file.php';

        require_once ABSPATH
            . 'wp-admin/includes/media.php';

        require_once ABSPATH
            . 'wp-admin/includes/image.php';


        $tabla_imagenes =
            $wpdb->prefix
            . 'inmoseeker_oferta_imagenes';


        $archivos =
            $_FILES['imagenes'];


        for (
            $i = 0;
            $i < $numero_imagenes;
            $i++
        ) {

            if (
                empty(
                    $archivos['name'][$i]
                )
            ) {
                continue;
            }


            /*
             * Máximo 5 MB por fotografía
             */
            if (
                (int) $archivos['size'][$i]
                > 5 * 1024 * 1024
            ) {
                continue;
            }


            /*
             * Tipos admitidos
             */
            $tipo =
                wp_check_filetype(
                    $archivos['name'][$i]
                );

            $tipos_permitidos = [
                'jpg',
                'jpeg',
                'png',
                'webp'
            ];

            if (
                empty($tipo['ext']) ||
                !in_array(
                    strtolower($tipo['ext']),
                    $tipos_permitidos,
                    true
                )
            ) {
                continue;
            }


            /*
             * Preparar archivo individual
             */
            $archivo = [
                'name' =>
                    sanitize_file_name(
                        $archivos['name'][$i]
                    ),

                'type' =>
                    $archivos['type'][$i],

                'tmp_name' =>
                    $archivos['tmp_name'][$i],

                'error' =>
                    $archivos['error'][$i],

                'size' =>
                    $archivos['size'][$i]
            ];


            /*
             * Subir a Media Library
             */
            $attachment_id =
                media_handle_sideload(
                    $archivo,
                    0,
                    'Inmoseeker - Oferta #'
                    . $oferta_id
                );


            if (
                is_wp_error(
                    $attachment_id
                )
            ) {
                continue;
            }


            /*
             * Relacionar imagen con oferta
             */
            $wpdb->insert(
                $tabla_imagenes,
                [
                    'oferta_id' =>
                        $oferta_id,

                    'attachment_id' =>
                        $attachment_id,

                    'orden' =>
                        $imagenes_guardadas + 1,

                    'created_at' =>
                        $ahora
                ],
                [
                    '%d',
                    '%d',
                    '%d',
                    '%s'
                ]
            );


            $imagenes_guardadas++;
        }
    }


    /*
     * 10. Respuesta
     */
    wp_send_json_success([
        'message' =>
            'Tu inmueble fue enviado correctamente para revisión.',

        'oferta_id' =>
            $oferta_id,

        'imagenes' =>
            $imagenes_guardadas
    ]);
}
