<?php

/**
 * 03A - Inmoseeker Repository Solicitudes
 */
/**
 * ==========================================================
 * INMOSEEKER
 * REPOSITORY - SOLICITUDES
 * ==========================================================
 */

if (!defined('ABSPATH')) {
    exit;
}

/*
|--------------------------------------------------------------------------
| Obtener una solicitud
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_get_solicitud')) {

    function inmoseeker_repo_get_solicitud($id) {

        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "
                SELECT *
                FROM " . INMOSEEKER_TABLE_SOLICITUDES . "
                WHERE id = %d
                LIMIT 1
                ",
                $id
            )
        );

    }

}

/*
|--------------------------------------------------------------------------
| Obtener solicitudes por usuario
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_get_solicitudes_usuario')) {

    function inmoseeker_repo_get_solicitudes_usuario($user_id) {

        global $wpdb;

        return $wpdb->get_results(
            $wpdb->prepare(
                "
                SELECT *
                FROM " . INMOSEEKER_TABLE_SOLICITUDES . "
                WHERE form_id = %d
                AND user_id = %d AND status = 'read'
                ORDER BY created_at DESC
                ",
                INMOSEEKER_FORM_SOLICITUD,
                $user_id
            )
        );

    }

}

/*
|--------------------------------------------------------------------------
| Contar solicitudes pendientes por usuario
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_count_pendientes_usuario')) {

    function inmoseeker_repo_count_pendientes_usuario($user_id) {

        global $wpdb;

        return (int) $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT COUNT(*)
                FROM " . INMOSEEKER_TABLE_SOLICITUDES . "
                WHERE form_id = %d
                AND user_id = %d
                AND status = 'unread'
                ",
                INMOSEEKER_FORM_SOLICITUD,
                $user_id
            )
        );
    }
}


/*
|--------------------------------------------------------------------------
| Obtener solicitudes públicas
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_get_solicitudes_publicas')) {

    function inmoseeker_repo_get_solicitudes_publicas() {

        global $wpdb;

        return $wpdb->get_results(
            $wpdb->prepare(
                "
                SELECT *
                FROM " . INMOSEEKER_TABLE_SOLICITUDES . "
                WHERE form_id = %d
                AND status = 'read'
                ORDER BY created_at DESC
                ",
                INMOSEEKER_FORM_SOLICITUD
            )
        );

    }

}

/*
|--------------------------------------------------------------------------
| Obtener solicitudes pendientes
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_get_solicitudes_pendientes')) {

    function inmoseeker_repo_get_solicitudes_pendientes() {

        global $wpdb;

        return $wpdb->get_results(
            $wpdb->prepare(
                "
                SELECT *
                FROM " . INMOSEEKER_TABLE_SOLICITUDES . "
                WHERE form_id = %d
                AND status = 'unread'
                ORDER BY created_at DESC
                ",
                INMOSEEKER_FORM_SOLICITUD
            )
        );
    }
}


/*
|--------------------------------------------------------------------------
| Aprobar solicitud
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_aprobar_solicitud')) {

    function inmoseeker_repo_aprobar_solicitud($id) {

        global $wpdb;

        return $wpdb->update(
            INMOSEEKER_TABLE_SOLICITUDES,
            [
                'status' => 'read'
            ],
            [
                'id'      => (int) $id,
                'form_id' => INMOSEEKER_FORM_SOLICITUD,
                'status'  => 'unread'
            ],
            [
                '%s'
            ],
            [
                '%d',
                '%d',
                '%s'
            ]
        );
    }
}

/*
|--------------------------------------------------------------------------
| Verificar solicitud pública
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_solicitud_publica_existe')) {

    function inmoseeker_repo_solicitud_publica_existe($id) {

        global $wpdb;

        return (bool) $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT id
                FROM " . INMOSEEKER_TABLE_SOLICITUDES . "
                WHERE id = %d
                AND form_id = %d
                AND status = 'read'
                LIMIT 1
                ",
                $id,
                INMOSEEKER_FORM_SOLICITUD
            )
        );
    }
}

/*
|--------------------------------------------------------------------------
| Resumen global de solicitudes
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_get_resumen_solicitudes')) {

    function inmoseeker_repo_get_resumen_solicitudes() {

        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "
                SELECT
                    COUNT(*) AS total,
                    SUM(
                        CASE
                            WHEN status = 'unread' THEN 1
                            ELSE 0
                        END
                    ) AS pendientes,
                    SUM(
                        CASE
                            WHEN status = 'read' THEN 1
                            ELSE 0
                        END
                    ) AS aprobadas
                FROM " . INMOSEEKER_TABLE_SOLICITUDES . "
                WHERE form_id = %d
                AND status NOT IN ('spam', 'trashed')
                ",
                INMOSEEKER_FORM_SOLICITUD
            ),
            ARRAY_A
        );
    }
}

/*
|--------------------------------------------------------------------------
| Rechazar solicitud y guardar motivo
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_rechazar_solicitud')) {

    function inmoseeker_repo_rechazar_solicitud(
        $solicitud_id,
        $motivo,
        $administrador_id
    ) {

        global $wpdb;

        $wpdb->query('START TRANSACTION');

        $actualizado = $wpdb->update(
            INMOSEEKER_TABLE_SOLICITUDES,
            [
                'status'     =>
                    INMOSEEKER_SOLICITUD_RECHAZADA,

                'updated_at' =>
                    current_time('mysql')
            ],
            [
                'id'      => $solicitud_id,
                'form_id' => INMOSEEKER_FORM_SOLICITUD,
                'status'  => INMOSEEKER_SOLICITUD_PENDIENTE
            ],
            [
                '%s',
                '%s'
            ],
            [
                '%d',
                '%d',
                '%s'
            ]
        );

        if ($actualizado !== 1) {

            $wpdb->query('ROLLBACK');

            return false;
        }

        $guardado = $wpdb->insert(
            INMOSEEKER_TABLE_SOLICITUD_META,
            [
                'response_id' => $solicitud_id,
                'form_id'     => INMOSEEKER_FORM_SOLICITUD,
                'meta_key'    =>
                    INMOSEEKER_META_MOTIVO_RECHAZO,
                'value'       => $motivo,
                'user_id'     => $administrador_id,
                'created_at'  => current_time('mysql'),
                'updated_at'  => current_time('mysql')
            ],
            [
                '%d',
                '%d',
                '%s',
                '%s',
                '%d',
                '%s',
                '%s'
            ]
        );

        if ($guardado === false) {

            $wpdb->query('ROLLBACK');

            return false;
        }

        $wpdb->query('COMMIT');

        return true;
    }
}


/*
|--------------------------------------------------------------------------
| Obtener motivo de rechazo
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_get_motivo_rechazo')) {

    function inmoseeker_repo_get_motivo_rechazo(
        $solicitud_id
    ) {

        global $wpdb;

        return $wpdb->get_var(
            $wpdb->prepare(
                "
                SELECT value
                FROM " . INMOSEEKER_TABLE_SOLICITUD_META . "
                WHERE response_id = %d
                AND form_id = %d
                AND meta_key = %s
                ORDER BY id DESC
                LIMIT 1
                ",
                $solicitud_id,
                INMOSEEKER_FORM_SOLICITUD,
                INMOSEEKER_META_MOTIVO_RECHAZO
            )
        );
    }
}

/*
|--------------------------------------------------------------------------
| Solicitudes rechazadas por usuario
|--------------------------------------------------------------------------
*/

if (!function_exists('inmoseeker_repo_get_rechazadas_usuario')) {

    function inmoseeker_repo_get_rechazadas_usuario(
        $user_id
    ) {

        global $wpdb;

        return $wpdb->get_results(
            $wpdb->prepare(
                "
                SELECT *
                FROM " . INMOSEEKER_TABLE_SOLICITUDES . "
                WHERE form_id = %d
                AND user_id = %d
                AND status = %s
                ORDER BY updated_at DESC, created_at DESC
                ",
                INMOSEEKER_FORM_SOLICITUD,
                $user_id,
                INMOSEEKER_SOLICITUD_RECHAZADA
            )
        );
    }
}
