<?php

/**
 * 04A - INMOSEEKER REPOSITORY OFERTAS
 */
/**
 * ==========================================================
 * INMOSEEKER
 * REPOSITORY - OFERTAS
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}


/*
|--------------------------------------------------------------------------
| Ofertas pendientes de gestión
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_get_ofertas_revision')) {

    function inmoseeker_repo_get_ofertas_revision() {

        global $wpdb;

        return $wpdb->get_results(
            "
            SELECT *
            FROM " . INMOSEEKER_TABLE_OFERTAS . "
            WHERE estado IN ('pendiente', 'contactado')
            ORDER BY
                CASE estado
                    WHEN 'pendiente' THEN 1
                    WHEN 'contactado' THEN 2
                    ELSE 3
                END,
                created_at DESC
            "
        );
    }
}


/*
|--------------------------------------------------------------------------
| Imágenes de una oferta
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_get_imagenes_oferta')) {

    function inmoseeker_repo_get_imagenes_oferta($oferta_id) {

        global $wpdb;

        return $wpdb->get_results(
            $wpdb->prepare(
                "
                SELECT attachment_id, orden
                FROM " . INMOSEEKER_TABLE_IMAGENES . "
                WHERE oferta_id = %d
                ORDER BY orden ASC
                LIMIT 5
                ",
                $oferta_id
            )
        );
    }
}


/*
|--------------------------------------------------------------------------
| Actualizar estado
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_update_estado_oferta')) {

    function inmoseeker_repo_update_estado_oferta(
        $oferta_id,
        $estado
    ) {

        global $wpdb;

        return $wpdb->update(
            INMOSEEKER_TABLE_OFERTAS,
            [
                'estado'     => $estado,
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
| Ofertas gestionadas
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_get_ofertas_gestionadas')) {

    function inmoseeker_repo_get_ofertas_gestionadas() {

        global $wpdb;

        return $wpdb->get_results(
            "
            SELECT *
            FROM " . INMOSEEKER_TABLE_OFERTAS . "
            WHERE estado IN ('seleccionada', 'descartada')
            ORDER BY
                CASE estado
                    WHEN 'seleccionada' THEN 1
                    WHEN 'descartada' THEN 2
                    ELSE 3
                END,
                updated_at DESC,
                created_at DESC
            "
        );
    }
}

/*
|--------------------------------------------------------------------------
| Crear oferta
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_crear_oferta')) {

    function inmoseeker_repo_crear_oferta($datos) {

        global $wpdb;

        $ahora = current_time('mysql');

        $insertado = $wpdb->insert(
            INMOSEEKER_TABLE_OFERTAS,
            [
                'solicitud_id'         => $datos['solicitud_id'],
                'usuario_id'           => $datos['usuario_id'],
                'email'                => $datos['email'],
                'enlace_inmueble'      => $datos['enlace_inmueble'],
                'informacion_inmueble' => $datos['informacion_inmueble'],
                'estado'               => INMOSEEKER_ESTADO_PENDIENTE,
                'created_at'           => $ahora,
                'updated_at'           => $ahora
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
            return false;
        }

        return (int) $wpdb->insert_id;
    }
}


/*
|--------------------------------------------------------------------------
| Relacionar imagen con oferta
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_guardar_imagen_oferta')) {

    function inmoseeker_repo_guardar_imagen_oferta(
        $oferta_id,
        $attachment_id,
        $orden
    ) {

        global $wpdb;

        return $wpdb->insert(
            INMOSEEKER_TABLE_IMAGENES,
            [
                'oferta_id'     => $oferta_id,
                'attachment_id' => $attachment_id,
                'orden'         => $orden,
                'created_at'    => current_time('mysql')
            ],
            [
                '%d',
                '%d',
                '%d',
                '%s'
            ]
        );
    }
}

/*
|--------------------------------------------------------------------------
| Resumen de ofertas por usuario
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_get_resumen_ofertas_usuario')) {

    function inmoseeker_repo_get_resumen_ofertas_usuario(
        $usuario_id
    ) {

        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "
                SELECT
                    COUNT(*) AS total,

                    SUM(
                        CASE
                            WHEN estado = 'pendiente'
                            THEN 1 ELSE 0
                        END
                    ) AS pendientes,

                    SUM(
                        CASE
                            WHEN estado = 'contactado'
                            THEN 1 ELSE 0
                        END
                    ) AS contactadas,

                    SUM(
                        CASE
                            WHEN estado = 'seleccionada'
                            THEN 1 ELSE 0
                        END
                    ) AS seleccionadas,

                    SUM(
                        CASE
                            WHEN estado = 'descartada'
                            THEN 1 ELSE 0
                        END
                    ) AS descartadas

                FROM " . INMOSEEKER_TABLE_OFERTAS . "

                WHERE usuario_id = %d
                ",
                $usuario_id
            ),
            ARRAY_A
        );
    }
}


/*
|--------------------------------------------------------------------------
| Resumen global de ofertas
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_get_resumen_ofertas')) {

    function inmoseeker_repo_get_resumen_ofertas() {

        global $wpdb;

        return $wpdb->get_row(
            "
            SELECT
                COUNT(*) AS total,

                SUM(
                    CASE
                        WHEN estado = 'pendiente'
                        THEN 1 ELSE 0
                    END
                ) AS pendientes,

                SUM(
                    CASE
                        WHEN estado = 'contactado'
                        THEN 1 ELSE 0
                    END
                ) AS contactadas,

                SUM(
                    CASE
                        WHEN estado = 'seleccionada'
                        THEN 1 ELSE 0
                    END
                ) AS seleccionadas,

                SUM(
                    CASE
                        WHEN estado = 'descartada'
                        THEN 1 ELSE 0
                    END
                ) AS descartadas

            FROM " . INMOSEEKER_TABLE_OFERTAS,
            ARRAY_A
        );
    }
}
