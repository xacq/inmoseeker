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
