<?php

/**
 * 17 - INMOSEEKER AJAX OFERTAS
 */
/**
 * ==========================================================
 * INMOSEEKER
 * AJAX - CREAR OFERTA
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}


add_action(
    'wp_ajax_inmoseeker_enviar_oferta',
    'inmoseeker_ajax_enviar_oferta'
);


if (!function_exists('inmoseeker_ajax_enviar_oferta')) {

    function inmoseeker_ajax_enviar_oferta() {

        /*
        |--------------------------------------------------------------------------
        | AUTENTICACIÓN
        |--------------------------------------------------------------------------
        */

        if (!is_user_logged_in()) {

            wp_send_json_error(
                [
                    'message' =>
                        'Debes iniciar sesión.'
                ]
            );
        }


        /*
        |--------------------------------------------------------------------------
        | NONCE
        |--------------------------------------------------------------------------
        */

        check_ajax_referer(
            'inmoseeker_enviar_oferta',
            'nonce'
        );


        /*
        |--------------------------------------------------------------------------
        | DATOS
        |--------------------------------------------------------------------------
        */

        $solicitud_id =
            isset($_POST['solicitud_id'])
                ? absint(
                    $_POST['solicitud_id']
                )
                : 0;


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
        |--------------------------------------------------------------------------
        | VALIDAR NÚMERO DE IMÁGENES
        |--------------------------------------------------------------------------
        */

        $numero_imagenes = 0;


        if (
            isset($_FILES['imagenes'])
            &&
            isset($_FILES['imagenes']['name'])
            &&
            is_array(
                $_FILES['imagenes']['name']
            )
        ) {

            $numero_imagenes =
                count(
                    array_filter(
                        $_FILES['imagenes']['name']
                    )
                );
        }


        if ($numero_imagenes > 5) {

            wp_send_json_error(
                [
                    'message' =>
                        'Puedes subir un máximo de 5 fotografías.'
                ]
            );
        }


        /*
        |--------------------------------------------------------------------------
        | CREAR OFERTA
        |--------------------------------------------------------------------------
        */

        $resultado =
            inmoseeker_service_crear_oferta(
                [
                    'solicitud_id' =>
                        $solicitud_id,

                    'enlace_inmueble' =>
                        $enlace_inmueble,

                    'informacion_inmueble' =>
                        $informacion_inmueble
                ]
            );


        if (is_wp_error($resultado)) {

            wp_send_json_error(
                [
                    'message' =>
                        $resultado->get_error_message()
                ]
            );
        }


        $oferta_id =
            (int) $resultado;


        /*
        |--------------------------------------------------------------------------
        | SUBIR IMÁGENES
        |--------------------------------------------------------------------------
        */

        $imagenes_guardadas = 0;


        if ($numero_imagenes > 0) {

            require_once ABSPATH
                . 'wp-admin/includes/file.php';

            require_once ABSPATH
                . 'wp-admin/includes/media.php';

            require_once ABSPATH
                . 'wp-admin/includes/image.php';


            $archivos =
                $_FILES['imagenes'];


            $tipos_permitidos = [
                'jpg',
                'jpeg',
                'png',
                'webp'
            ];


            for (
                $i = 0;
                $i < count($archivos['name']);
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
                 * Error de subida
                 */

                if (
                    !isset(
                        $archivos['error'][$i]
                    )
                    ||
                    (int) $archivos['error'][$i]
                    !== UPLOAD_ERR_OK
                ) {
                    continue;
                }


                /*
                 * Máximo 5 MB
                 */

                if (
                    (int) $archivos['size'][$i]
                    > 5 * 1024 * 1024
                ) {
                    continue;
                }


                /*
                 * Extensión
                 */

                $tipo =
                    wp_check_filetype(
                        $archivos['name'][$i]
                    );


                if (
                    empty($tipo['ext'])
                    ||
                    !in_array(
                        strtolower(
                            $tipo['ext']
                        ),
                        $tipos_permitidos,
                        true
                    )
                ) {
                    continue;
                }


                /*
                 * Archivo individual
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
                 * Media Library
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
                 * Relacionar imagen
                 */

                $guardada =
                    inmoseeker_repo_guardar_imagen_oferta(
                        $oferta_id,
                        $attachment_id,
                        $imagenes_guardadas + 1
                    );


                if ($guardada !== false) {

                    $imagenes_guardadas++;
                }
            }
        }


		/*
		|--------------------------------------------------------------------------
		| NOTIFICAR AL ADMINISTRADOR
		|--------------------------------------------------------------------------
		*/

		if (
			function_exists(
				'inmoseeker_service_notificar_nueva_oferta'
			)
		) {

			inmoseeker_service_notificar_nueva_oferta(
				$oferta_id,
				$solicitud_id,
				$enlace_inmueble,
				$informacion_inmueble,
				$imagenes_guardadas
			);
		}
		
		
        /*
        |--------------------------------------------------------------------------
        | RESPUESTA
        |--------------------------------------------------------------------------
        */

        wp_send_json_success(
            [
                'message' =>
                    'Tu inmueble fue enviado correctamente para revisión.',

                'oferta_id' =>
                    $oferta_id,

                'imagenes' =>
                    $imagenes_guardadas
            ]
        );
    }
}
