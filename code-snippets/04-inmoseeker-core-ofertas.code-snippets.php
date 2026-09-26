<?php

/**
 * 04 - INMOSEEKER CORE OFERTAS
 */
/**
 * ==========================================================
 * INMOSEEKER CORE
 * OFERTAS
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}

/*
|--------------------------------------------------------------------------
| Obtener oferta
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_get_oferta')) {

    function inmoseeker_get_oferta($id) {

        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "
                SELECT *
                FROM " . INMOSEEKER_TABLE_OFERTAS . "
                WHERE id=%d
                LIMIT 1
                ",
                $id
            )
        );

    }

}


/*
|--------------------------------------------------------------------------
| Obtener imágenes de una oferta
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_get_imagenes_oferta')) {

    function inmoseeker_get_imagenes_oferta($oferta_id) {

        global $wpdb;

        return $wpdb->get_results(
            $wpdb->prepare(
                "
                SELECT *
                FROM " . INMOSEEKER_TABLE_IMAGENES . "
                WHERE oferta_id=%d
                ORDER BY orden ASC
                ",
                $oferta_id
            )
        );

    }

}


/*
|--------------------------------------------------------------------------
| Cambiar estado oferta
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_actualizar_estado_oferta')) {

    function inmoseeker_actualizar_estado_oferta(
        $oferta_id,
        $estado
    ) {

        global $wpdb;

        return $wpdb->update(

            INMOSEEKER_TABLE_OFERTAS,

            [

                'estado' => $estado,

                'updated_at' => current_time('mysql')

            ],

            [

                'id' => $oferta_id

            ],

            [

                '%s',
                '%s'

            ],

            [

                '%d'

            ]

        );

    }

}


/*
|--------------------------------------------------------------------------
| Obtener ofertas por estado
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_get_ofertas_estado')) {

    function inmoseeker_get_ofertas_estado($estados = []) {

        global $wpdb;

        if (empty($estados)) {

            $estados = [

                INMOSEEKER_ESTADO_PENDIENTE

            ];

        }

        $placeholders = implode(
            ',',
            array_fill(
                0,
                count($estados),
                '%s'
            )
        );

        return $wpdb->get_results(

            $wpdb->prepare(

                "
                SELECT *
                FROM " . INMOSEEKER_TABLE_OFERTAS . "
                WHERE estado IN ($placeholders)
                ORDER BY created_at DESC
                ",

                ...$estados

            )

        );

    }

}


/*
|--------------------------------------------------------------------------
| Obtener oferta completa
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_get_oferta_completa')) {

    function inmoseeker_get_oferta_completa($id) {

        $oferta = inmoseeker_get_oferta($id);

        if (!$oferta) {
            return false;
        }

        $oferta->usuario =
            inmoseeker_get_usuario(
                $oferta->usuario_id
            );

        $oferta->solicitud =
            inmoseeker_get_solicitud(
                $oferta->solicitud_id
            );

        $oferta->imagenes =
            inmoseeker_get_imagenes_oferta(
                $oferta->id
            );

        return $oferta;

    }

}
